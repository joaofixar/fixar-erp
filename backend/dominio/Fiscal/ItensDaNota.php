<?php

namespace Fx\Dominio\Fiscal;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Literal;

/**
 * O item da nota sem pedido: o que o incluirProduto (VEN003.php:10437) copia do cadastro, o imposto do
 * cálculo da empresa (atualizarAliquotasNF, VEN003.php:12436) e os totais, que são das rotinas do banco.
 * Devolve os comandos; quem chama os roda na transação da gravação.
 *
 * Ficam para a finalização o frete calculado da transportadora e as informações adicionais da nota.
 */
final class ItensDaNota
{
    public const FALHA = 'A base não respondeu. Tente de novo.';
    public const SEM_NOTA = 'Nota não encontrada.';
    public const SEM_SITUACAO = 'Este CFOP não tem situação tributária do ICMS. Complete o cadastro do CFOP ou escolha outro.';
    public const SEM_ICMS = 'O cálculo não achou alíquota de ICMS para este item. Confira o CFOP e o ICMS do estado do cliente.';

    /**
     * As rotinas atribuem uma coluna e a leem adiante no mesmo UPDATE com JOIN. O MariaDB 11.8 só mantém essa
     * ordem sem a eliminação de tabelas: com ela, a leitura traz o valor antigo e o ICMS, o PIS e a COFINS dão zero.
     */
    public const ROTINA = "SET STATEMENT optimizer_switch = 'table_elimination=off' FOR CALL ";

    /** As situações do ICMS (D059) que pedem alíquota (VEN003.php:11170). */
    private const PEDEM_ICMS = array('1', '2', '3', '10', '12', '14');

    /** @return array<string, mixed>|string o que a nota diz ao cálculo do item, ou por que não */
    public static function nota(Conexao $banco, string $nota): array|string
    {
        $linhas = $banco->consultar(
            'SELECT T007_Id, T007_C004_Id, T007_D024_Id, T007_Data_Emissao, T007_Flag_Finalidade_NFe, T007_Flag_Entrada_Saida, T007_T134_Id, T007A_Tipo_NF_Credito, T007A_Tipo_NF_Debito, D024_Codigo_Beneficio_Fiscal, C004_Flag_Tipo_Preenchimento_Reforma_Tributaria,'
            . " (SELECT C031_Valor FROM C031 WHERE C031_Campo = 'atualizarAliquotasDevolucao' AND C031_C004_Id = T007_C004_Id LIMIT 1) AS CalculaDevolucao"
            . ' FROM T007 LEFT JOIN T007A ON T007A_T007_Id = T007_Id LEFT JOIN D024 ON D024_Id = T007_D024_Id LEFT JOIN C004 ON C004_Id = T007_C004_Id WHERE T007_Id = ?',
            array($nota)
        );
        return $linhas === false ? self::FALHA : ($linhas[0] ?? self::SEM_NOTA);
    }

    /**
     * O imposto do produto com este CFOP nesta nota, sem gravar.
     *
     * @param array<string, mixed> $nota o que nota() devolve
     * @return array{item: array<string, int|string|null>, extra: array<string, string|null>}|string
     */
    public static function imposto(Conexao $banco, array $nota, string $produto, string $cfop): array|string
    {
        $linhas = $banco->consultar(
            'SELECT D006_Flag_Devolucao, D006_Percentual_Desconto_CFOP, D006_Codigo_CFOP, D006_Codigo_Beneficio_Fiscal, D006_Valor_Codigo_Beneficio_Fiscal FROM D006 WHERE D006_Id = ?',
            array($cfop)
        );
        if ($linhas === false) {
            return self::FALHA;
        }
        if (!isset($linhas[0])) {
            return 'Escolha o CFOP.';
        }
        $d006 = $linhas[0];
        $recusa = self::recusaDoCfop($nota, $d006);
        if ($recusa !== null) {
            return $recusa;
        }
        $conta = ImpostosDosItens::simular($banco, array('empresa' => (int) $nota['T007_C004_Id'], 'cliente' => (string) $nota['T007_D024_Id'], 'produto' => $produto,
            'cfop' => $cfop, 'acp' => '6', 'data' => (string) $nota['T007_Data_Emissao'], 'faixa' => (string) ($nota['T007_T134_Id'] ?? '')));
        if (is_string($conta)) {
            return $conta;
        }
        $r = $conta['impostos'];
        $situacao = (string) ($r['D059_Id'] ?? '');
        if ((int) $situacao <= 0) {
            return self::SEM_SITUACAO;
        }
        if (in_array($situacao, self::PEDEM_ICMS, true) && (float) $r['Aliquota_ICMS'] <= 0) {
            return self::SEM_ICMS;
        }
        $texto = static fn (mixed $valor, int $largura): string => mb_substr(trim((string) $valor), 0, $largura);
        $item = ImpostosDosItens::colunasDoItem($r, $conta['origem'], $conta['produto']);
        $extra = ImpostosDosItens::colunasDaExtra($r);
        // A T008 não guarda o ICMS da MVA; e o FCP, que nas outras fica na tabela estendida, é dela.
        unset($item['ICMS_Inter_Estadual_MVA'], $item['ST_ICMS_Interno_MVA']);
        $item += array(
            'Percentual_FCP' => $extra['Percentual_FCP'],
            'Percentual_Reducao_ICMS_Oculto' => number_format((float) $r['Percentual_Reducao_ICMS_Oculto'], 2, '.', ''),
            'Percentual_Trib_Transparencia' => number_format((float) $r['Percentual_Trib_Transparencia'], 2, '.', ''),
            'Codigo_CEST' => $texto($r['Codigo_CEST'], 10),
            'Codigo_Enq_Legal_IPI' => $texto($r['Codigo_Enq_Legal_IPI'], 3),
            'Codigo_Beneficio_Fiscal' => $texto(GeracaoDaNota::beneficioFiscal($d006 + $nota), 10),
        );
        unset($extra['Percentual_FCP']);
        if ((string) ($nota['C004_Flag_Tipo_Preenchimento_Reforma_Tributaria'] ?? '') !== '1') {
            $extra = array_intersect_key($extra, array('Percentual_Reducao_PIS' => 1, 'Percentual_Reducao_COFINS' => 1, 'Percentual_Reducao_Base_DIFAL' => 1));
        }
        return array('item' => $item, 'extra' => $extra);
    }

    /**
     * Completa e totaliza o item recém-gravado.
     *
     * @return list<string>|string
     */
    public static function completar(Conexao $banco, string $item, bool $novo): array|string
    {
        $linhas = $banco->consultar('SELECT T008_Id, T008_D009_Id, T008_D006_Id, T008_T007_Id FROM T008 WHERE T008_Id = ?', array($item));
        if ($linhas === false || !isset($linhas[0])) {
            return self::FALHA;
        }
        $i = $linhas[0];
        $nota = self::nota($banco, (string) $i['T008_T007_Id']);
        $imposto = is_string($nota) ? $nota : self::imposto($banco, $nota, (string) $i['T008_D009_Id'], (string) $i['T008_D006_Id']);
        $totais = self::totalizar($banco, (string) $i['T008_T007_Id']);
        if (is_string($imposto) || is_string($totais)) {
            return is_string($imposto) ? $imposto : self::FALHA;
        }
        // O CFOP da nota é o do primeiro item, mesmo que ela já tenha tido outros; editar o item o leva junto (configuracoes/T008.php).
        $cfop = 'UPDATE T007 SET T007_D006_Id = ' . Literal::texto((string) $i['T008_D006_Id']) . ' WHERE T007_Id = ' . Literal::texto((string) $i['T008_T007_Id'])
            . ($novo ? ' AND (IFNULL(T007_D006_Id, 0) <= 0 OR NOT EXISTS (SELECT 1 FROM T008 WHERE T008_T007_Id = T007_Id AND T008_Id <> ' . Literal::texto($item) . '))' : '');
        return array_merge(self::gravacao($item, $imposto, true), array($cfop), $totais);
    }

    /**
     * O "Atualizar alíquotas": o imposto de todos os itens refeito com o cabeçalho de agora. O item de
     * cálculo manual (a nota de devolução) fica como está.
     *
     * @return list<string>|string
     */
    public static function recalcular(Conexao $banco, string $nota): array|string
    {
        $cabecalho = self::nota($banco, $nota);
        if (is_string($cabecalho)) {
            return $cabecalho;
        }
        $itens = self::itens($banco, $nota);
        $totais = self::totalizar($banco, $nota);
        if ($itens === false || is_string($totais)) {
            return self::FALHA;
        }
        $passos = array();
        foreach ($itens as $i) {
            if ((string) $i['T008_Flag_Calculo_Manual'] === 'S') {
                continue;
            }
            $imposto = self::imposto($banco, $cabecalho, (string) $i['T008_D009_Id'], (string) $i['T008_D006_Id']);
            if (is_string($imposto)) {
                return 'Item ' . $i['T008_Codigo_Produto'] . ': ' . $imposto;
            }
            array_push($passos, ...self::gravacao((string) $i['T008_Id'], $imposto, false));
        }
        return array_merge($passos, $totais);
    }

    /**
     * Os totais da nota: o frete e as despesas se repartem entre os itens, então todos se refazem.
     * $menos é o item que sai na mesma transação.
     *
     * @return list<string>|string
     */
    public static function totalizar(Conexao $banco, string $nota, string $menos = ''): array|string
    {
        $itens = self::itens($banco, $nota);
        if ($itens === false) {
            return self::FALHA;
        }
        $id = Literal::texto($nota);
        // Um valor vazio (NULL) anula a soma de frete, seguro e despesas na rotina, e o frete sai da base do ICMS.
        $passos = array('UPDATE T007 SET T007_Valor_Frete = IFNULL(T007_Valor_Frete, 0), T007_Valor_Seguro = IFNULL(T007_Valor_Seguro, 0),'
            . ' T007_Valor_Despesas_Acessorias = IFNULL(T007_Valor_Despesas_Acessorias, 0) WHERE T007_Id = ' . $id);
        foreach ($itens as $i) {
            if ((string) $i['T008_Id'] !== $menos) {
                $passos[] = self::ROTINA . 'T008_Gravar_Totalizacao_4(' . Literal::texto((string) $i['T008_Id']) . ')';
            }
        }
        $passos[] = self::ROTINA . 'T007_Gravar_Totalizacao_4(' . $id . ')';
        return $passos;
    }

    /** @return list<array<string, mixed>>|false */
    private static function itens(Conexao $banco, string $nota): array|false
    {
        return $banco->consultar('SELECT T008_Id, T008_D009_Id, T008_D006_Id, T008_Codigo_Produto, T008_Flag_Calculo_Manual FROM T008 WHERE T008_T007_Id = ? ORDER BY T008_Id', array($nota));
    }

    public static function sentidoErrado(string $sentido, string $codigo): ?string
    {
        return $sentido === '' || $sentido === (in_array($codigo[0] ?? '', array('1', '2', '3'), true) ? 'E' : 'S') ? null
            : 'O CFOP ' . $codigo . ' não é de ' . ($sentido === 'E' ? 'entrada' : 'saída') . ', a operação desta nota.';
    }

    private static function recusaDoCfop(array $nota, array $cfop): ?string
    {
        $codigo = (string) $cfop['D006_Codigo_CFOP'];
        $sentido = self::sentidoErrado((string) ($nota['T007_Flag_Entrada_Saida'] ?? ''), $codigo);
        if ($sentido !== null) {
            return $sentido;
        }
        // A T008_Gravar_Totalizacao_4 não calcula a devolução nem o CFOP sem a resposta: o item sairia sem imposto e sem aviso.
        if ((string) ($cfop['D006_Flag_Devolucao'] ?? '') !== 'N' && (string) ($nota['CalculaDevolucao'] ?? '') !== 'S'
            && !in_array((string) $nota['T007_Flag_Finalidade_NFe'], array('5', '6'), true)) {
            return (string) ($cfop['D006_Flag_Devolucao'] ?? '') === 'S'
                ? 'O CFOP ' . $codigo . ' é de devolução. Gere a nota de devolução pela nota recebida.'
                : 'O CFOP ' . $codigo . ' não diz se é de devolução. Complete o cadastro do CFOP.';
        }
        // shortcut: o preço com desconto do CFOP (T008A_Percentual_Desconto_CFOP) não entra aqui; portar quando uma empresa usar em nota sem pedido.
        return (float) ($cfop['D006_Percentual_Desconto_CFOP'] ?? 0) > 0 ? 'O CFOP ' . $codigo . ' dá desconto no preço, e esta tela ainda não o aplica.' : null;
    }

    /**
     * @param array{item: array<string, int|string|null>, extra: array<string, string|null>} $imposto
     * @return list<string>
     */
    private static function gravacao(string $item, array $imposto, bool $cadastro): array
    {
        $id = Literal::texto($item);
        $sets = array();
        foreach ($imposto['item'] as $coluna => $valor) {
            $sets['T008_' . $coluna] = self::literal($valor);
        }
        $sets += array(
            'T008_Codigo_CFOP' => 'D006_Codigo_CFOP',
            'T008_Indicador_Escala' => 'D149_Indicador_Escala',
            'T008_D037_Id_Tributavel' => "IF(D006_Flag_Unidade_Tributavel = 'N' OR IFNULL(D005_D037_Id_Tributavel, 0) <= 0, D001_D037_Id, D005_D037_Id_Tributavel)",
        );
        if ($cadastro) {
            $sets += self::cadastro();
        }
        $extra = array();
        foreach ($imposto['extra'] as $coluna => $valor) {
            $extra['T008A_' . $coluna] = self::literal($valor);
        }
        $extra += array(
            'T008A_Codigo_Beneficio_Credito_Presumido' => 'D006_Codigo_Beneficio_Credito_Presumido',
            'T008A_Percentual_Beneficio_Credito_Presumido' => 'D006_Percentual_Beneficio_Credito_Presumido',
            'T008A_Codigo_Beneficio_Reducao_Base_ICMS' => 'D006_Codigo_Beneficio_Reducao_Base_ICMS',
        );
        if ($cadastro) {
            $conversao = "IF(T007A_Flag_Conversao_Unidade = 'S', ";
            $extra += array(
                'T008A_Quantidade_Comercial' => $conversao . 'T008_Quantidade, 0)',
                'T008A_Preco_Unitario_Comercial' => $conversao . 'T008_Valor_Preco_Sem_Desconto_Unitario, 0)',
                'T008A_Ficha_Conteudo_Importacao' => 'D009A_Ficha_Conteudo_Importacao',
            );
        }
        $atribuir = static fn (array $colunas): string => implode(', ', array_map(static fn (string $c, string $v): string => $c . ' = ' . $v, array_keys($colunas), $colunas));
        $ncm = (int) ($imposto['item']['D005_Id'] ?? 0);
        return array(
            'INSERT INTO T008A (T008A_T008_Id) SELECT T008_Id FROM T008 WHERE T008_Id = ' . $id . ' AND NOT EXISTS (SELECT 1 FROM T008A WHERE T008A_T008_Id = ' . $id . ')',
            'UPDATE T008 JOIN T007 ON T007_Id = T008_T007_Id JOIN D009 ON D009_Id = T008_D009_Id JOIN D049 ON D049_Id = D009_D049_Id JOIN D001 ON D001_Id = D049_D001_Id'
                . ' LEFT JOIN D006 ON D006_Id = T008_D006_Id LEFT JOIN D037 ON D037_Id = T008_D037_Id LEFT JOIN D005 ON D005_Id = ' . ($ncm > 0 ? $ncm : 'T008_D005_Id')
                . ' LEFT JOIN D149 ON D149_D005_Id = D005_Id AND D149_C004_Id = T007_C004_Id SET ' . $atribuir($sets) . ' WHERE T008_Id = ' . $id,
            'UPDATE T008A JOIN T008 ON T008_Id = T008A_T008_Id LEFT JOIN T007A ON T007A_T007_Id = T008_T007_Id LEFT JOIN D006 ON D006_Id = T008_D006_Id'
                . ' LEFT JOIN D009A ON D009A_D009_Id = T008_D009_Id SET ' . $atribuir($extra) . ' WHERE T008A_T008_Id = ' . $id,
        );
    }

    /**
     * O que o item copia do cadastro e a conta do preço (VEN003.php:11404-11660). O preço original é o de
     * tabela (VEN003.php:11372), ou o digitado quando é maior: o desconto nunca fica negativo.
     *
     * @return array<string, string>
     */
    private static function cadastro(): array
    {
        $barras = "IF(IFNULL(D049_Codigo_Barras, '') != '', D049_Codigo_Barras, D001_Codigo_Barras)";
        $preco = 'ROUND(T008_Valor_Preco_Sem_Desconto_Unitario, IFNULL(T007_Casas_Decimais_Preco, 2))';
        $original = 'GREATEST(IFNULL(D009_Preco_1, 0), ' . $preco . ')';
        return array(
            'T008_C004_Id' => 'T007_C004_Id',
            'T008_Codigo_Produto' => 'D001_Codigo_Produto',
            'T008_D003_Id' => 'D001_D003_Id',
            'T008_Unidade' => 'D037_Unidade',
            'T008_Flag_Nacional_Importado' => 'D049_Flag_Nacional_Importado',
            'T008_Codigo_Barras' => $barras,
            'T008_Codigo_Barras_Tributavel' => "IF(IFNULL(D001_Codigo_Barras_Tributavel, '') != '', D001_Codigo_Barras_Tributavel, " . $barras . ')',
            'T008_Informacoes_Adicionais' => 'D006_Observacao_Produto',
            // A locação que o item tem ou, quando o produto só tem uma, ela.
            'T008_T066_Id' => 'IFNULL(NULLIF(T008_T066_Id, 0), (SELECT IF(COUNT(*) = 1, MIN(T066_Id), NULL) FROM T066 WHERE T066_D009_Id = T008_D009_Id))',
            'T008_Valor_Custo_Compra_Unitario' => 'IFNULL(D009_Valor_Custo_Compra, 0)',
            'T008_Valor_Custo_Unitario' => 'IFNULL(D009_Custo_Unitario(D009_Id), 0)',
            'T008_Valor_Preco_Sem_Desconto_Unitario' => $preco,
            'T008_Valor_Preco_Original' => $original,
            'T008_Percentual_Desconto' => 'IF(' . $original . ' > 0, (' . $original . ' - ' . $preco . ') / ' . $original . ' * 100, 0)',
            // A rotina reparte o frete pelo total já gravado dos itens.
            'T008_Valor_Total_Preco' => 'ROUND(' . $preco . ' * T008_Quantidade, 2)',
        );
    }

    private static function literal(int|string|null $valor): string
    {
        return $valor === null ? 'NULL' : Literal::texto((string) $valor);
    }
}
