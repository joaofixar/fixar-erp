<?php

namespace Fx\Dominio\Fiscal;

use Fx\Framework\Banco\Conexao;

/**
 * Recalcula e grava os impostos dos itens de um orçamento (T004/T004A) ou de um pedido (T006/T006A)
 * e refaz os totais pelas rotinas do banco. É o Atualizar Alíquotas do legado (VEN001::atualizarAliquotas,
 * VEN001.php:3688, e VEN002::atualizarAliquotas, VEN002.php:2106) junto com o que os gatilhos PHP
 * da T004/T006 faziam depois do UPDATE (configuracoes/T004.php e T006.php, updateAfter):
 *  - a totalização do item e do documento (T004/T006_Gravar_Totalizacao_4 e T003/T005_..._4);
 *  - a CFOP do cabeçalho segue a do primeiro item;
 *  - o frete calculado pela tabela da transportadora (VEN001::calcularFrete);
 *  - o preço bruto (C031 precopadraoVendaProduto = bruto) volta a ser líquido de IPI e ST;
 *  - o volume do pedido (C031 calcularVolumePedido);
 *  - a data da última alteração do orçamento (T003A).
 * Ficam de fora a comissão (o legado sempre calcula zero), o desconto por CFOP
 * (D006_Percentual_Desconto_CFOP), a tabela de preço do cliente, as notificações e o demonstrativo
 * HTML da NCM (T004_D005_Id_Info, só tela do legado).
 *
 * Diferenças de propósito em relação ao legado: a origem do item é a do produto (ou da cotação) já
 * na conta, e não a gravada antes; a NCM vai para T004_Classificacao_Fiscal (o legado gravava
 * vazio por engano de chave) e o IBPT municipal vai para o pedido (T006_Percentual_Trib_Municipal,
 * mesmo engano).
 */
final class ImpostosDosItens
{
    public const SEM_DOCUMENTO = 'O documento não foi encontrado.';
    public const FALHA = 'Não foi possível recalcular os impostos.';

    /**
     * @param 'orcamento'|'pedido' $tipo
     * @param array<string, string> $config chaves da C031: precopadraoVendaProduto, calcularVolumePedido,
     *   atualizarAliquotaUnidadeProduto, ratearFreteVendaNoCusto
     * @return string|null null quando gravou; a mensagem quando não
     */
    public static function recalcular(Conexao $banco, string $tipo, string $documento, array $config = array()): ?string
    {
        if (!ctype_digit($documento)) {
            return self::SEM_DOCUMENTO;
        }
        $t = Tabelas::de($tipo);
        $calculo = self::calcular($banco, $tipo, $documento);
        if (is_string($calculo)) {
            return $calculo;
        }
        if ($calculo === null) {
            return null;
        }
        $passos = array(
            // O item novo ganha a linha estendida, como o insertAfter do legado (configuracoes/T004.php:94).
            array('INSERT INTO ' . $t->extra . ' (' . $t->extra . '_' . $t->item . '_Id) SELECT ' . $t->item . '_Id FROM ' . $t->item
                . ' LEFT JOIN ' . $t->extra . ' ON ' . $t->extra . '_' . $t->item . '_Id = ' . $t->item . '_Id'
                . ' WHERE ' . $t->item . '_' . $t->doc . '_Id = ? AND ' . $t->extra . '_Id IS NULL', array($documento)),
            // O cabeçalho estendido recebe os totais da reforma; o orçamento criado antes dele não tinha a linha.
            array('INSERT INTO ' . $t->doc . 'A (' . $t->doc . 'A_' . $t->doc . '_Id, ' . $t->doc . 'A_Flag_Ratear_Frete_Custo) SELECT ' . $t->doc . '_Id, ? FROM ' . $t->doc
                . ' LEFT JOIN ' . $t->doc . 'A ON ' . $t->doc . 'A_' . $t->doc . '_Id = ' . $t->doc . '_Id'
                . ' WHERE ' . $t->doc . '_Id = ? AND ' . $t->doc . 'A_Id IS NULL', array(($config['ratearFreteVendaNoCusto'] ?? '') === 'S' ? 'S' : 'N', $documento)),
        );
        $itens = array();
        $ultimo = null;
        foreach ($calculo as $linha) {
            foreach (self::gravacao($t, (string) $linha['item']['id'], $linha['impostos'], $linha['origem'], $linha['produto'], $config) as $passo) {
                $passos[] = $passo;
            }
            $itens[] = $linha['item'];
            $ultimo = $linha['impostos'];
        }
        foreach (self::totalizacao($t, $documento, $itens, $config) as $passo) {
            $passos[] = $passo;
        }
        if ($t->pedido && $ultimo !== null) {
            // O cabeçalho do pedido leva o ICMS do último item (VEN002.php:2176).
            $passos[] = array('UPDATE T005 SET T005_Aliquota_ICMS = ?, T005_Percentual_Reducao_ICMS = ? WHERE T005_Id = ?',
                array(self::num($ultimo['Aliquota_ICMS']), self::num($ultimo['Percentual_Reducao_ICMS']), $documento));
        }

        $banco->iniciar();
        foreach ($passos as [$sql, $valores]) {
            if ($banco->executar($sql, $valores) === false) {
                $banco->desfazer();
                return self::FALHA;
            }
        }
        // O frete calculado depende dos totais que as rotinas acabaram de gravar.
        $frete = self::freteCalculado($banco, $t, $documento);
        if ($frete !== null && $banco->executar('UPDATE ' . $t->doc . ' SET ' . $t->doc . '_Valor_Frete_Calculado = ? WHERE ' . $t->doc . '_Id = ?', array(self::num($frete), $documento)) === false) {
            $banco->desfazer();
            return self::FALHA;
        }
        $banco->confirmar();
        return null;
    }

    /**
     * Só a conta, sem gravar: os impostos de cada item como ficariam. Serve à gravação e à
     * conferência com o que o legado gravou (ferramentas/conferir-impostos.php).
     *
     * @param 'orcamento'|'pedido' $tipo
     * @return list<array{item: array<string, mixed>, produto: array<string, mixed>, origem: string, impostos: array<string, mixed>}>|string|null
     *   null quando o documento não recalcula (pedido de devolução); a string é a falha
     */
    public static function calcular(Conexao $banco, string $tipo, string $documento): array|string|null
    {
        if (!ctype_digit($documento)) {
            return self::SEM_DOCUMENTO;
        }
        $t = Tabelas::de($tipo);
        $cab = self::cabecalho($banco, $t, $documento);
        if (is_string($cab)) {
            return $cab;
        }
        // Pedido de devolução não recalcula (VEN002.php:2020).
        if ($t->pedido && (string) ($cab['T005_Flag_Devolucao'] ?? '') === 'S') {
            return null;
        }
        $itens = self::itens($banco, $t, $documento);
        if ($itens === false) {
            return self::FALHA;
        }
        $cfops = array();
        $saida = array();
        foreach ($itens as $item) {
            $cfopId = (string) ($item['cfop'] ?? '');
            if (!ctype_digit($cfopId) || (int) $cfopId <= 0) {
                return 'O item ' . (string) ($item['numero'] ?? '') . ' está sem CFOP.';
            }
            if (!isset($cfops[$cfopId])) {
                $linha = self::cfop($banco, $cfopId);
                if ($linha === null) {
                    return self::FALHA;
                }
                $cfops[$cfopId] = $linha;
            }
            $produto = self::produto($banco, $cab, (string) ($item['produto'] ?? ''), $cfopId);
            if ($produto === null) {
                return self::FALHA;
            }
            $origem = self::origem($item, $produto);
            $ibpt = self::ibpt($banco, (string) ($cab['D018_UF'] ?? ''), (string) ($produto['D005_Classificacao_Fiscal'] ?? ''));
            $saida[] = array('item' => $item, 'produto' => $produto, 'origem' => $origem,
                'impostos' => Aliquotas::calcular($cab, $cfops[$cfopId], $produto, $origem, $ibpt));
        }
        return $saida;
    }

    /** O que a conta lê do cliente (D024, D020, D018), da tabela de ICMS da UF dele (D053), da empresa e da faixa do Simples. */
    private const COLUNAS_CABECALHO = ' D024_D018_Id, D024_Flag_Revenda_Consumidor, D024_Codigo_Regime_Tributario, D024_Flag_Contribuinte,'
        . ' D024_Inscricao_Estadual, D024_Flag_Pessoa_Fisica_Juridica, D024_Flag_Isento_ICMS, D024_Flag_Isento_ICMS_Venda,'
        . ' D024_Percentual_Reducao_ICMS, D024_Aliquota_ICMS, D020_Flag_ICMS, D018.D018_UF,'
        . ' D053.D053_ST_ICMS_Inter_Estadual, D053.D053_ST_ICMS_Interno, D053.D053_Percentual_FCP, D053.D053_Aliquota_ICMS_1, D053.D053_Aliquota_ICMS_2,'
        . ' D053.D053_Percentual_Reducao_ICMS_1, D053.D053_Percentual_Reducao_ICMS_2, D053.D053_Aliquota_ICMS_Importado,'
        . ' D053.D053_Aliquota_ICMS_Importado_2, D053.D053_Flag_Ajusta_MVA,'
        . ' C004_D018_Id, C004_Flag_Isento_ICMS, C004_Percentual_PIS, C004_Percentual_COFINS, C004_Percentual_IRPJ,'
        . ' C004_Percentual_CSLL, C004_IPV_Padrao_Sem_Lucro, T134_ICMS,'
        . ' T134_Aliquota_IBS_SN, T134_Aliquota_CBS_SN, C004_Regime_Apuracao_IBS_CBS';

    /**
     * Um item fora de documento, para o simulador fiscal: a mesma conta do recalcular, com a trilha
     * de cada imposto. O CFOP já vem escolhido (a regra de CFOP mora na tela de vendas).
     *
     * @param array{empresa: int, cliente: string, produto: string, cfop: string, acp: string, data: string, faixa?: string, origem?: string} $cenario
     * @return array{cabecalho: array<string, mixed>, cfop: array<string, mixed>, produto: array<string, mixed>, origem: string, impostos: array<string, mixed>, trilha: array<string, list<string>>}|string
     */
    public static function simular(Conexao $banco, array $cenario): array|string
    {
        foreach (array('cliente', 'produto', 'cfop') as $chave) {
            if (!ctype_digit((string) ($cenario[$chave] ?? ''))) {
                return 'Escolha ' . match ($chave) { 'cliente' => 'o cliente', 'produto' => 'o produto', default => 'o CFOP' } . '.';
            }
        }
        $faixa = ctype_digit((string) ($cenario['faixa'] ?? '')) ? (string) $cenario['faixa'] : '0';
        $linhas = $banco->consultar(
            'SELECT C004_Id AS empresa, D024_Id AS cliente, ? AS acp, ? AS data,' . self::COLUNAS_CABECALHO . ', ? AS faixaSimples'
            . ' FROM C004'
            . ' INNER JOIN D024 ON D024_Id = ?'
            . ' LEFT JOIN D020 ON D020_Id = D024_D020_Id'
            . ' LEFT JOIN D018 ON D018_Id = D024_D018_Id'
            . ' LEFT JOIN D053 ON D053_D018_Id = D024_D018_Id AND D053_C004_Id = C004_Id'
            . ' LEFT JOIN T134 ON T134_Id = ?'
            . ' WHERE C004_Id = ?',
            array((string) $cenario['acp'], (string) $cenario['data'], $faixa, (string) $cenario['cliente'], $faixa, (string) $cenario['empresa'])
        );
        if ($linhas === false) {
            return self::FALHA;
        }
        if (!isset($linhas[0])) {
            return 'Cliente ou empresa não encontrados.';
        }
        $cab = $linhas[0];
        $cfop = self::cfop($banco, (string) $cenario['cfop']);
        $produto = self::produto($banco, $cab, (string) $cenario['produto'], (string) $cenario['cfop']);
        if ($cfop === null || $produto === null) {
            return self::FALHA;
        }
        if ($produto === array()) {
            return 'Produto não encontrado.';
        }
        $origem = preg_match('/^[0-8]$/', (string) ($cenario['origem'] ?? '')) === 1 ? (string) $cenario['origem'] : self::origem(array(), $produto);
        $ibpt = self::ibpt($banco, (string) ($cab['D018_UF'] ?? ''), (string) ($produto['D005_Classificacao_Fiscal'] ?? ''));
        $trilha = new Trilha();
        $impostos = Aliquotas::calcular($cab, $cfop, $produto, $origem, $ibpt, $trilha);
        return array('cabecalho' => $cab, 'cfop' => $cfop, 'produto' => $produto, 'origem' => $origem, 'impostos' => $impostos, 'trilha' => $trilha->passos());
    }

    /** @return array<string, mixed>|string */
    private static function cabecalho(Conexao $banco, Tabelas $t, string $id): array|string
    {
        $d = $t->doc;
        $linhas = $banco->consultar(
            'SELECT ' . $d . '_Id, ' . $d . '_C004_Id AS empresa, ' . $d . '_D024_Id AS cliente, ' . ($t->pedido ? 'T005_Flag_ACP' : 'T003_Flag_Acp') . ' AS acp,'
            . ($t->pedido ? ' T005_Flag_Devolucao,' : '')
            . self::COLUNAS_CABECALHO . ', ' . $d . '_T134_Id AS faixaSimples,'
            . ' EntregaUF.D018_UF AS entrega_UF, EntregaICMS.D053_ST_ICMS_Interno AS entrega_ICMS_Interno'
            . ' FROM ' . $d
            . ' LEFT JOIN D024 ON D024_Id = ' . $d . '_D024_Id'
            . ' LEFT JOIN D020 ON D020_Id = D024_D020_Id'
            . ' LEFT JOIN D018 ON D018_Id = D024_D018_Id'
            . ' LEFT JOIN D053 ON D053_D018_Id = D024_D018_Id AND D053_C004_Id = ' . $d . '_C004_Id'
            . ' LEFT JOIN C004 ON C004_Id = ' . $d . '_C004_Id'
            . ' LEFT JOIN T134 ON T134_Id = ' . $d . '_T134_Id'
            . ' LEFT JOIN D148 ON D148_Id = ' . $d . '_D148_Id_Entrega'
            . ' LEFT JOIN D018 AS EntregaUF ON EntregaUF.D018_Id = D148_D018_Id'
            . ' LEFT JOIN D053 AS EntregaICMS ON EntregaICMS.D053_D018_Id = D148_D018_Id AND EntregaICMS.D053_C004_Id = ' . $d . '_C004_Id'
            . ' WHERE ' . $d . '_Id = ?',
            array($id)
        );
        if ($linhas === false) {
            return self::FALHA;
        }
        if (!isset($linhas[0])) {
            return self::SEM_DOCUMENTO;
        }
        $cab = $linhas[0];
        if (($cab['entrega_UF'] ?? null) === null) {
            unset($cab['entrega_UF'], $cab['entrega_ICMS_Interno']);
        }
        return $cab;
    }

    /** @return list<array<string, mixed>>|false */
    private static function itens(Conexao $banco, Tabelas $t, string $id): array|false
    {
        $i = $t->item;
        $sql = 'SELECT ' . $i . '_Id AS id, ' . $i . '_Item AS numero, ' . $i . '_D009_Id AS produto, ' . $i . '_D006_Id AS cfop,'
            . ' ' . $i . '_Flag_Origem_Produto AS origemGravada, T219_Flag_Origem_Produto AS origemCotacao,'
            . ($t->pedido ? ' T225_Flag_Origem_Produto AS origemCompra' : ' NULL AS origemCompra')
            . ' FROM ' . $i
            . ' LEFT JOIN T219 ON T219_Id = ' . $i . '_T219_Id AND ' . $i . '_T219_Id > 0'
            . ($t->pedido ? ' LEFT JOIN T225 ON T225_Id = T006_T225_Id AND T006_T225_Id > 0' : '')
            // O item do orçamento que já virou pedido não muda mais (form_func-ajax.php:540).
            . ($t->pedido ? '' : ' LEFT JOIN T006 ON T006_T004_Id = T004_Id')
            . ' WHERE ' . $i . '_' . $t->doc . '_Id = ?'
            . ($t->pedido ? '' : ' AND T006_Id IS NULL')
            . ' GROUP BY ' . $i . '_Id ORDER BY ' . $i . '_Item, ' . $i . '_Id';
        return $banco->consultar($sql, array($id));
    }

    /** @return array<string, mixed>|null */
    private static function cfop(Conexao $banco, string $id): ?array
    {
        $linhas = $banco->consultar(
            'SELECT D006_Id, D006_Codigo_CFOP, D006_Descricao, D006_Flag_Somar_IPI_Base_ICMS, D006_D088_Id, D006_Codigo_Enq_Legal_IPI, D006_D059_Id, D006_D088_Id_Sem_Aliquota, D006_Flag_Ajustar_MVA,'
            . ' D006_Flag_Isento_COFINS, D006_Flag_Isento_CSLL, D006_Flag_Isento_ICMS, D006_Flag_Isento_IRPJ, D006_Flag_Isento_PIS,'
            . ' D006_Flag_ST_VA, D006_Flag_Substituicao_Tributaria, D006_Flag_Venda_Compra_Outros, D006_Motivo_Desoneracao_ICMS,'
            . ' D006_Percentual_Base_Operacao_Propria, D006_Percentual_Partilha_ICMS_Destino, D006_Percentual_Partilha_ICMS_Origem,'
            . ' D006_Reducao_MVA, D006_Situacao_Tributaria_COFINS, D006_Situacao_Tributaria_PIS, D006_Somar_FCP_ICMS_Interno,'
            . ' D006_ST_ICMS_Inter_Estadual, D006_ST_ICMS_Inter_Estadual_MVA, D006_ST_ICMS_Interno, D006_ST_ICMS_Interno_MVA,'
            . ' D006_ST_ICMS_Interno_Reducao, D006_ST_MVA, D006_UF_ICMS_Substituicao_Devido, D059_Codigo_ST, D059_Id,'
            . ' D088_Com_Aliquota.D088_Codigo_ST AS D088_Codigo_ST, D088_Sem_Aliquota.D088_Codigo_ST AS D088_Codigo_ST_Sem_Aliquota,'
            . ' D006_Modalidade_ICMS_Substituicao, D006_Modalidade_ICMS, D006_Flag_Calcula_FCP, D006_Flag_Calcula_FCP_ST,'
            . ' D006_Flag_Calcula_FCP_Retido, D006_Reducao_Aliquota_IPI, D006_Percentual_Reducao_PIS, D006_Percentual_Reducao_COFINS,'
            . ' D006_Percentual_Reducao_Base_DIFAL, D006_Percentual_FCP, D006_Flag_Isento_ICMS_Credito, D006_Aliquota_PIS,'
            . ' D006_Aliquota_COFINS, D006_Flag_Endereco_Aliquota_Icms_Interno_Difal, D006_Aliquota_ICMS, D006_Percentual_Reducao_ICMS,'
            . ' D006_Percentual_Trib_Transparencia, D006_Situacao_Tributaria_CBS_IBS, D006_Classificacao_Tributaria_CBS_IBS,'
            . ' D006_Situacao_Tributaria_CBS_IBS_Regular, D006_Classificacao_Tributaria_CBS_IBS_Regular,'
            . ' D006_Codigo_Atividade_SN, D006_Flag_Zerar_Aliquota_IBS, D006_Flag_Zerar_Aliquota_CBS'
            . ' FROM D006'
            . ' LEFT JOIN D059 ON D059_Id = D006_D059_Id'
            . ' LEFT JOIN D088 AS D088_Com_Aliquota ON D088_Com_Aliquota.D088_Id = D006_D088_Id'
            . ' LEFT JOIN D088 AS D088_Sem_Aliquota ON D088_Sem_Aliquota.D088_Id = D006_D088_Id_Sem_Aliquota'
            . ' WHERE D006_Id = ?',
            array($id)
        );
        return is_array($linhas) && isset($linhas[0]) ? $linhas[0] : null;
    }

    /**
     * O produto, a NCM (do produto ou, sem ela, da família T025) com as regras da empresa (D149) e o
     * IPI pela função do banco D009_IPI_3.
     *
     * @param array<string, mixed> $cab
     * @return array<string, mixed>|null
     */
    private static function produto(Conexao $banco, array $cab, string $id, string $cfop): ?array
    {
        if (!ctype_digit($id)) {
            return array();
        }
        $empresa = (int) ($cab['empresa'] ?? 0);
        $cliente = (int) ($cab['cliente'] ?? 0);
        $acp = (int) ($cab['acp'] ?? 0);
        $linhas = $banco->consultar(
            'SELECT D009_Id, D001_Flag_Tipo, D001_Peso_Unitario_Kg, D001_Peso_Unitario_Bruto, D001_Cubagem_Unitaria, D001_D037_Id,'
            . ' D009_Preco_Pauta_ST, D009_Aliquota_ICMS_Venda, D009_Percentual_Reducao_ICMS_Venda, D009_Flag_Isento_ICMS_Venda,'
            . " IFNULL(D009_Origem_Mercadoria, '') AS D009_Origem_Mercadoria, D049_Origem_Mercadoria, D049_Flag_Nacional_Importado,"
            . ' D005_Id, D005_Classificacao_Fiscal, D005_Situacao_Tributaria_CBS_IBS, D005_Classificacao_Tributaria_CBS_IBS,'
            . ' D005_Situacao_Tributaria_CBS_IBS_Regular, D005_Classificacao_Tributaria_CBS_IBS_Regular,'
            . ' D149_Id, D149_Regras_MVA, D149_Flag_ST, D149_Valor_VA, D149_Aliquota_PIS, D149_Aliquota_COFINS, D149_Aliquota_IRPJ,'
            . ' D149_Aliquota_CSLL, D149_Codigo_CEST, D149_Percentual_Trib_Transparencia, D149_Flag_Isento_PIS,'
            . ' D149_Situacao_Tributaria_PIS, D149_Flag_Isento_COFINS, D149_Situacao_Tributaria_COFINS, D088_Id, D088_Codigo_ST,'
            . ' D009_IPI_3(?, D009_Id, ?, ?, 1, ?) AS Aliquota_IPI, D009_IPI_3(?, D009_Id, ?, ?, 2, ?) AS Percentual_Reducao_IPI'
            . ' FROM D009'
            . ' LEFT JOIN D049 ON D049_Id = D009_D049_Id'
            . ' LEFT JOIN D001 ON D001_Id = D049_D001_Id'
            . ' LEFT JOIN D005 ON D005_Id = IF(IFNULL(D001_D005_Id, 0) > 0, D001_D005_Id,'
            . ' (SELECT T025_D005_Id FROM T025 WHERE T025_D015_Id = D001_D015_Id AND T025_D002_Id = D001_D002_Id LIMIT 1))'
            . ' LEFT JOIN D149 ON D149_D005_Id = D005_Id AND D149_C004_Id = ?'
            . ' LEFT JOIN D088 ON D088_Id = D149_D088_Id'
            . ' WHERE D009_Id = ? LIMIT 1',
            array($empresa, $cliente, (int) $cfop, $acp, $empresa, $cliente, (int) $cfop, $acp, $empresa, $id)
        );
        if ($linhas === false) {
            return null;
        }
        return $linhas[0] ?? array();
    }

    /**
     * A origem da mercadoria do item: a da cotação (T219) ou da compra (T225) quando o item veio
     * dela, senão a do produto na empresa (D009) ou a do cadastro (D049), como o CAD002::retornaPrecoVenda
     * devolve (CAD002.php:8844 e 9070). Sem nenhuma válida, fica a gravada.
     *
     * @param array<string, mixed> $item
     * @param array<string, mixed> $produto
     */
    public static function origem(array $item, array $produto): string
    {
        foreach (array($item['origemCotacao'] ?? null, $item['origemCompra'] ?? null, $produto['D009_Origem_Mercadoria'] ?? null,
            $produto['D049_Origem_Mercadoria'] ?? null, $item['origemGravada'] ?? null) as $candidata) {
            $texto = trim((string) $candidata);
            if (preg_match('/^[0-8]$/', $texto) === 1) {
                return $texto;
            }
        }
        return '';
    }

    /** @return array<string, mixed>|null */
    private static function ibpt(Conexao $banco, string $uf, string $ncm): ?array
    {
        if ($uf === '' || $ncm === '') {
            return null;
        }
        $linhas = $banco->consultar(
            'SELECT D165_Percentual_Trib_Federal_Nacional, D165_Percentual_Trib_Federal_Importado, D165_Percentual_Trib_Estadual,'
            . ' D165_Percentual_Trib_Municipal FROM D165 WHERE D165_UF = ? AND D165_Classificacao_Fiscal = ? LIMIT 1',
            array($uf, $ncm)
        );
        return is_array($linhas) && isset($linhas[0]) ? $linhas[0] : null;
    }

    /**
     * Os UPDATE do item e da linha estendida (VEN001.php:3761 e 3836; VEN002.php:2153 e 2216).
     *
     * @param array<string, mixed> $r
     * @param array<string, mixed> $produto
     * @param array<string, string> $config
     * @return list<array{0: string, 1: list<mixed>}>
     */
    private static function gravacao(Tabelas $t, string $id, array $r, string $origem, array $produto, array $config): array
    {
        $i = $t->item;
        $colunas = self::colunasDoItem($r, $origem, $produto);
        if ($t->pedido) {
            $colunas['Percentual_Reducao_ICMS_Oculto'] = self::num($r['Percentual_Reducao_ICMS_Oculto']);
        }
        $sets = array();
        $valores = array();
        foreach ($colunas as $coluna => $valor) {
            $sets[] = $i . '_' . $coluna . ' = ?';
            $valores[] = $valor;
        }
        // O percentual de desconto sai do preço original (VEN001.php:3795; VEN002.php:2186).
        $base = $t->pedido ? 'T006_Valor_Preco_Sem_Desconto_Unitario' : 'T004_Valor_Preco_Unitario';
        $sets[] = $i . '_Percentual_Desconto = IF(IFNULL(' . $i . '_Valor_Preco_Original, 0) > 0, ((' . $i . '_Valor_Preco_Original - '
            . $base . ') / ' . $i . '_Valor_Preco_Original) * 100, ' . $i . '_Percentual_Desconto)';
        if (($config['atualizarAliquotaUnidadeProduto'] ?? '') === 'S' && (int) ($produto['D001_D037_Id'] ?? 0) > 0) {
            $sets[] = $i . '_D037_Id = ?';
            $valores[] = (int) $produto['D001_D037_Id'];
        }
        $valores[] = $id;
        $passos = array(array('UPDATE ' . $i . ' SET ' . implode(', ', $sets) . ' WHERE ' . $i . '_Id = ?', $valores));

        $e = $t->extra;
        $sets = array();
        $valores = array();
        foreach (self::colunasDaExtra($r) as $coluna => $valor) {
            $sets[] = $e . '_' . $coluna . ' = ?';
            $valores[] = $valor;
        }
        $valores[] = $id;
        $passos[] = array('UPDATE ' . $e . ' SET ' . implode(', ', $sets) . ' WHERE ' . $e . '_' . $i . '_Id = ?', $valores);
        return $passos;
    }

    /**
     * Os impostos como colunas do item, sem o prefixo da tabela: as que a T004, a T006 e a T008 têm.
     *
     * @param array<string, mixed> $r
     * @param array<string, mixed> $produto
     * @return array<string, int|string|null>
     */
    public static function colunasDoItem(array $r, string $origem, array $produto): array
    {
        // Produto sem NCM achada não apaga a que o item já tem.
        $colunas = ctype_digit((string) $r['D005_Id']) && (int) $r['D005_Id'] > 0
            ? array('D005_Id' => (int) $r['D005_Id'], 'Classificacao_Fiscal' => self::texto($r['Classificacao_Fiscal'], 12))
            : array();
        $colunas += array(
            'Aliquota_IPI' => self::num($r['Aliquota_IPI']),
            'Percentual_Reducao_IPI' => self::num($r['Percentual_Reducao_IPI']),
            'Aliquota_ICMS' => self::num($r['Aliquota_ICMS']),
            'Aliquota_ICMS_Oculto' => self::num($r['Aliquota_ICMS_Oculto']),
            'Percentual_Reducao_ICMS' => self::num($r['Percentual_Reducao_ICMS']),
            'Percentual_Reducao_ICMS_ST' => self::num($r['Percentual_Reducao_ICMS_ST']),
            'Flag_ST' => $r['Flag_ST'] === 'S' ? 'S' : 'N',
            'ST_VA' => self::num($r['ST_VA']),
            'ICMS_Inter_Estadual' => self::num($r['ICMS_Inter_Estadual']),
            'ST_ICMS_Interno' => self::num($r['ST_ICMS_Interno']),
            'D059_Id' => ctype_digit((string) $r['D059_Id']) ? (int) $r['D059_Id'] : null,
            'Flag_Situacao_Tributaria' => self::texto($r['Flag_Situacao_Tributaria'], 4),
            'ICMS_Inter_Estadual_MVA' => self::num($r['ST_ICMS_Inter_Estadual_MVA']),
            'ST_ICMS_Interno_MVA' => self::num($r['ST_ICMS_Interno_MVA']),
            'Flag_Isento_PIS' => self::sn($r['Flag_Isento_PIS']),
            'Aliquota_PIS' => self::num($r['Aliquota_PIS']),
            'Situacao_Tributaria_PIS' => self::texto($r['Situacao_Tributaria_PIS'], 2, '01'),
            'Flag_Isento_COFINS' => self::sn($r['Flag_Isento_COFINS']),
            'Aliquota_COFINS' => self::num($r['Aliquota_COFINS']),
            'Situacao_Tributaria_COFINS' => self::texto($r['Situacao_Tributaria_COFINS'], 2, '01'),
            'Situacao_Tributaria_IPI' => ctype_digit((string) $r['Situacao_Tributaria_IPI']) ? (int) $r['Situacao_Tributaria_IPI'] : null,
            'Peso_Unitario' => self::num($produto['D001_Peso_Unitario_Kg'] ?? 0, 3),
            'Cubagem_Unitaria' => self::num($produto['D001_Cubagem_Unitaria'] ?? 0, 6),
            'Peso_Bruto' => self::num($produto['D001_Peso_Unitario_Bruto'] ?? 0, 3),
            'Flag_Origem_Produto' => $origem === '' ? null : $origem,
            'Motivo_Desoneracao_ICMS' => self::texto($r['Motivo_Desoneracao_ICMS'], 10),
            'IPV_Sem_Lucro' => self::num($r['IPV_Sem_Lucro'], 4),
            'Aliquota_IRPJ' => self::num($r['Aliquota_IRPJ']),
            'Flag_Isento_IRPJ' => self::sn($r['Flag_Isento_IRPJ']),
            'Aliquota_CSLL' => self::num($r['Aliquota_CSLL']),
            'Flag_Isento_CSLL' => self::sn($r['Flag_Isento_CSLL']),
            'UF_ICMS_Substituicao_Devido' => trim((string) $r['UF_ICMS_Substituicao_Devido']) === '' ? null : self::texto($r['UF_ICMS_Substituicao_Devido'], 2),
            'Percentual_Base_Operacao_Propria' => self::num($r['Percentual_Base_Operacao_Propria']),
            'Percentual_Trib_Federal' => self::num($r['Percentual_Trib_Federal']),
            'Percentual_Trib_Estadual' => self::num($r['Percentual_Trib_Estadual']),
            'Percentual_Trib_Municipal' => self::num($r['Percentual_Trib_Municipal']),
            'Aliquota_ICMS_Credito' => self::num($r['Aliquota_ICMS_Credito']),
            'Preco_Pauta_ST' => self::num($produto['D009_Preco_Pauta_ST'] ?? 0, 10),
            'Percentual_Partilha_ICMS_Destino' => self::num($r['Percentual_Partilha_ICMS_Destino']),
            'Percentual_Partilha_ICMS_Origem' => self::num($r['Percentual_Partilha_ICMS_Origem']),
        );
        // Modalidade vazia na CFOP mantém a do item (o legado gravava zero).
        foreach (array('Modalidade_ICMS_Substituicao', 'Modalidade_ICMS') as $modalidade) {
            if (ctype_digit((string) $r[$modalidade])) {
                $colunas[$modalidade] = (int) $r[$modalidade];
            }
        }
        return $colunas;
    }

    /**
     * O que vai à linha estendida do item, sem o prefixo: as reduções e a reforma tributária.
     *
     * @param array<string, mixed> $r
     * @return array<string, string|null>
     */
    public static function colunasDaExtra(array $r): array
    {
        $extras = array(
            'Percentual_Reducao_PIS' => self::num($r['Percentual_Reducao_PIS']),
            'Percentual_Reducao_COFINS' => self::num($r['Percentual_Reducao_COFINS']),
            'Percentual_Reducao_Base_DIFAL' => self::num($r['Percentual_Reducao_Base_DIFAL']),
            'Percentual_FCP' => self::num($r['Percentual_FCP']),
            'Situacao_Tributaria_CBS_IBS' => self::texto($r['Situacao_Tributaria_CBS_IBS'], 3),
            'Classificacao_Tributaria_CBS_IBS' => self::texto($r['Classificacao_Tributaria_CBS_IBS'], 6),
            'Situacao_Tributaria_CBS_IBS_Regular' => self::texto($r['Situacao_Tributaria_CBS_IBS_Regular'], 3),
            'Classificacao_Tributaria_CBS_IBS_Regular' => self::texto($r['Classificacao_Tributaria_CBS_IBS_Regular'], 6),
        );
        foreach (array('Aliquota_CBS', 'Aliquota_IBS_UF', 'Aliquota_IBS_Municipal', 'Percentual_Reducao_CBS', 'Percentual_Reducao_IBS_UF',
            'Percentual_Reducao_IBS_Municipal', 'Percentual_Diferimento_CBS', 'Percentual_Diferimento_IBS_UF',
            'Percentual_Diferimento_IBS_Municipal', 'Aliquota_CBS_Regular', 'Aliquota_IBS_UF_Regular', 'Aliquota_IBS_Municipal_Regular',
            'Percentual_Reducao_CBS_Regular', 'Percentual_Reducao_IBS_UF_Regular', 'Percentual_Reducao_IBS_Municipal_Regular') as $coluna) {
            $extras[$coluna] = self::num($r[$coluna], 4);
        }
        // Simples Nacional (VEN001.php:3896, VEN002.php:2229): NULL fica NULL, distinto de zero.
        $extras['Codigo_Atividade_SN'] = $r['Codigo_Atividade_SN'] === null ? null : self::texto($r['Codigo_Atividade_SN'], 2);
        $extras['Aliquota_IBS_SN'] = $r['Aliquota_IBS_SN'] === null ? null : self::num($r['Aliquota_IBS_SN'], 4);
        $extras['Aliquota_CBS_SN'] = $r['Aliquota_CBS_SN'] === null ? null : self::num($r['Aliquota_CBS_SN'], 4);
        return $extras;
    }

    /**
     * A totalização e o que os gatilhos do legado faziam no cabeçalho (configuracoes/T004.php:126-200,
     * T006.php:163-240).
     *
     * @param list<array<string, mixed>> $itens
     * @param array<string, string> $config
     * @return list<array{0: string, 1: list<mixed>}>
     */
    private static function totalizacao(Tabelas $t, string $documento, array $itens, array $config): array
    {
        $i = $t->item;
        $d = $t->doc;
        $bruto = ($config['precopadraoVendaProduto'] ?? '') === 'bruto';
        $passos = array();
        foreach ($itens as $item) {
            $id = (string) $item['id'];
            $passos[] = array('CALL ' . $i . '_Gravar_Totalizacao_4(?)', array($id));
            if ($bruto) {
                // O preço digitado é bruto: tira IPI e ST para achar o líquido (T004.php:178; T006.php:213).
                $preco = $t->pedido ? 'T006_Valor_Preco_Sem_Desconto_Unitario' : 'T004_Valor_Preco_Unitario';
                $st = $t->pedido ? 'T006_Valor_ICMS_Substituicao_Retencao' : 'T004_Valor_ST';
                $frete = $t->pedido ? ' + IFNULL(T006_Valor_Frete_Unitario, 0)' : '';
                $passos[] = array('UPDATE ' . $i . ' SET ' . $preco . ' = ' . $i . '_Valor_Preco_Bruto' . $frete
                    . ' + IFNULL(' . $i . '_Valor_Total_Agregados / NULLIF(' . $i . '_Quantidade, 0), 0)'
                    . ' WHERE ' . $i . '_Id = ?', array($id));
                $passos[] = array('CALL ' . $i . '_Gravar_Totalizacao_4(?)', array($id));
                $passos[] = array('UPDATE ' . $i . ' SET ' . $preco . ' = IF(' . $preco . ' > 0 AND ' . $i . '_Quantidade > 0, ROUND(' . $preco
                    . ' / ((' . $preco . ' + (' . $i . '_Valor_IPI / ' . $i . '_Quantidade) + (' . $st . ' / ' . $i . '_Quantidade)) / ' . $preco . '), 4), ' . $preco . '),'
                    . ' ' . $i . '_Percentual_Desconto = IF(' . $i . '_Valor_Preco_Original > 0, (1 - (' . $preco . ' / ' . $i . '_Valor_Preco_Original)) * 100, ' . $i . '_Percentual_Desconto),'
                    . ' ' . $i . '_Valor_Desconto_Unitario = ' . $i . '_Valor_Preco_Original * (IF(' . $i . '_Valor_Preco_Original > 0, (1 - (' . $preco . ' / ' . $i . '_Valor_Preco_Original)) * 100, 0) / 100)'
                    . ' WHERE ' . $i . '_Id = ?', array($id));
                $passos[] = array('CALL ' . $i . '_Gravar_Totalizacao_4(?)', array($id));
            } elseif ($t->pedido) {
                $passos[] = array("UPDATE T006 SET T006_Valor_Preco_Bruto = 0, T006_Valor_Preco_Original_Bruto = 0,"
                    . ' T006_Valor_Desconto_Unitario_Bruto = 0, T006_Percentual_Desconto_Bruto = 0 WHERE T006_Id = ?', array($id));
            }
        }
        // A rotina do item do orçamento já refaz o orçamento; a do pedido, não. Sem item, refaz igual.
        $passos[] = array('CALL ' . $d . '_Gravar_Totalizacao_4(?)', array($documento));
        if ($itens !== array()) {
            $passos[] = array('UPDATE ' . $d . ' SET ' . $d . '_D006_Id = ? WHERE ' . $d . '_Id = ?', array((int) $itens[0]['cfop'], $documento));
        }
        if ($t->pedido && ($config['calcularVolumePedido'] ?? '') === 'S') {
            $passos[] = array('UPDATE T005 SET T005_Quantidade_Volumes = IFNULL((SELECT ROUND(SUM(T006_Quantidade / NULLIF(D001_Qte_Embalagem, 0)))'
                . ' FROM T006 LEFT JOIN D009 ON D009_Id = T006_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id'
                . ' LEFT JOIN D001 ON D001_Id = D049_D001_Id WHERE T006_T005_Id = ?), 0) WHERE T005_Id = ?', array($documento, $documento));
        }
        if (!$t->pedido) {
            $passos[] = array('UPDATE T003A SET T003A_Data_Ultima_Alteracao = NOW() WHERE T003A_T003_Id = ?', array($documento));
        }
        return $passos;
    }

    /**
     * O frete pela tabela da transportadora do documento (VEN001::calcularFrete, VEN001.php:14109): o
     * maior entre o percentual do valor, o peso, a cubagem e o mínimo, mais pedágio, ICMS e GRIS.
     * Sem transportadora, zero.
     */
    private static function freteCalculado(Conexao $banco, Tabelas $t, string $documento): ?float
    {
        $d = $t->doc;
        $linhas = $banco->consultar(
            'SELECT ' . $d . '_Valor_Total AS total, ' . $d . '_Peso_Total AS peso, ' . $d . '_Total_Cubagem AS cubagem,'
            . ' D022_Taxa_Frete, D022_Valor_Frete_Peso, D022_Valor_Frete_Minimo, D022_Valor_Taxa_Pedagio, D022_Valor_Fracao_Pedagio,'
            . ' D022_Valor_Frete_Cubagem, D022_Taxa_ICMS_Dentro_Estado, D022_Taxa_ICMS_Fora_Estado, D022_Taxa_GRIS'
            . ' FROM ' . $d . ' LEFT JOIN D022 ON D022_Id = ' . $d . '_D022_Id WHERE ' . $d . '_Id = ?',
            array($documento)
        );
        if (!is_array($linhas) || !isset($linhas[0])) {
            return null;
        }
        return Frete::calcular($linhas[0]);
    }

    private static function num(mixed $valor, int $casas = 2): string
    {
        return number_format(is_numeric($valor) ? (float) $valor : 0.0, $casas, '.', '');
    }

    private static function sn(mixed $valor): string
    {
        return (string) $valor === 'S' ? 'S' : 'N';
    }

    private static function texto(mixed $valor, int $largura, string $vazio = ''): string
    {
        $texto = trim((string) $valor);
        return $texto === '' ? $vazio : mb_substr($texto, 0, $largura);
    }
}
