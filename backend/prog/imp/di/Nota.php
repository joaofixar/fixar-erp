<?php

namespace Fx\Prog\Imp\Di;

use Fx\Dominio\Fiscal\Aliquotas;
use Fx\Dominio\Fiscal\CabecalhoDaNota;
use Fx\Dominio\Fiscal\ImpostosDosItens;
use Fx\Dominio\Fiscal\ItensDaNota;
use Fx\Dominio\Fiscal\ObservacaoDaNota;
use Fx\Dominio\Fiscal\Trilha;
use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Auditoria;
use Fx\Prog\Ven\Notas\Tela as Notas;

/**
 * A nota de entrada da D.I. (IMP003::gerarNotaFiscal, IMP003.php:159-1138), numa transação. Os valores são os que o
 * Calcular gravou nos itens; os cadastros, o número e os totais saem do mesmo código da nota sem pedido. Ela nasce
 * aberta e com número: estoque e transmissão vêm depois.
 *
 * Diferenças: confere tudo antes de gravar e diz a lista inteira do que falta (lá, a locação e a validade só depois do
 * cabeçalho); recusa também o item sem produto, o cálculo velho, a CFOP que não é de entrada e a D.I. sem número,
 * fornecedor ou tipo de D.I. do porto, que lá saíam em branco na nota; leva ao item as despesas acessórias dele; no
 * modelo 2, a nota segue calculada e o total é o da rotina (lá, T007_Flag_Calcular 'N' e o da função
 * T055_Valor_Total_Nota_Fiscal, que devolve sempre 0); as modalidades do ICMS ficam no padrão da tabela (lá, vazias);
 * e a CBS e o IBS seguem a regra da nota sem pedido, com o zerar da CFOP e as colunas do Simples.
 */
final class Nota
{
    public const FALHA = 'Não foi possível gerar a nota da D.I. Nada foi gravado.';

    private const PAGAMENTO = array('T007_D027_Id', 'T007_Pgto_Primeiro_Vcto_Tipo', 'T007_Pgto_Primeiro_Vcto_Valor', 'T007_Pgto_Dias_Vcto_Tipo', 'T007_Pgto_Dias_Vcto_Valor', 'T007_Pgto_Parcelas');

    /** A alíquota gravada na nota é a da D.I.; os gatilhos de frete, despesa aduaneira e FCP do Hardness devolvem zero (IMP003.php:2283-2325). */
    private const DO_ITEM = array(
        'T008_T055_Id' => 'T055_Id', 'T008_D009_Id' => 'T055_D009_Id', 'T008_D005_Id' => 'T055_D005_Id', 'T008_D037_Id' => 'T055_D037_Id', 'T008_Unidade' => 'D037_Unidade',
        'T008_Classificacao_Fiscal' => 'D005_Classificacao_Fiscal', 'T008_Codigo_Produto' => 'T055_Codigo_Produto', 'T008_Descricao_Produto' => 'T055_Descricao_Produto',
        'T008_Quantidade' => 'T055_Quantidade', 'T008_Peso_Unitario' => 'T055_Peso_Kg_Liquido_Unitario', 'T008_Valor_Custo_Unitario' => 'T055_Valor_Custo_Final_Unitario',
        'T008_Valor_Preco_Sem_Desconto_Unitario' => 'T055_Valor_Preco_Unitario_Nota_Fiscal', 'T008_Valor_Preco_Original' => 'T055_Valor_Preco_Unitario_Nota_Fiscal',
        'T008_Valor_Total_Preco' => 'T055_Valor_Total_Preco_Nota_Fiscal', 'T008_Valor_Total_Despesas_Acessorias' => 'T055_Valor_Total_Despesas_Acessorias_Nota_Fiscal',
        'T008_Aliquota_IPI' => 'T055_Aliquota_IPI', 'T008_Valor_Base_IPI' => 'T055_Valor_Base_IPI', 'T008_Valor_IPI' => 'T055_Valor_IPI',
        'T008_Aliquota_PIS' => 'T055_Aliquota_PIS', 'T008_Valor_Base_PIS' => 'T055_Valor_Base_PIS', 'T008_Valor_PIS' => 'T055_Valor_PIS',
        'T008_Aliquota_COFINS' => 'T055_Aliquota_COFINS', 'T008_Valor_Base_COFINS' => 'T055_Valor_Base_COFINS', 'T008_Valor_COFINS' => 'T055_Valor_COFINS',
        'T008_Valor_Total_Base_Imposto_Importacao' => 'T055_Valor_Base_Imposto_Importacao', 'T008_Valor_Total_Imposto_Importacao' => 'T055_Valor_Imposto_Importacao',
        'T008_Numero_Adicao' => 'T055_Valor_Adicao', 'T008_T066_Id' => 'T055_T066_Id', 'T008_D004_Id' => 'T066_D004_Id',
    );

    /** @return array{ok: bool, geral?: string, confirmar?: string, chave?: string, mensagem?: string, abrir?: array{chave: string, titulo: string, rota: string}} */
    public static function gerar(Contexto $contexto, string $di, bool $confirmado): array
    {
        $banco = $contexto->banco;
        if ($banco === null || !(new Regras())->pertence($contexto, $di)) {
            return array('ok' => false, 'geral' => Regras::SEM_DI);
        }
        if (!$confirmado) {
            $lido = self::conferir($contexto, $banco, $di);
            return is_string($lido) ? array('ok' => false, 'geral' => $lido)
                : array('ok' => false, 'confirmar' => 'Gerar a nota de entrada da D.I. ' . $lido['di']['T075_Numero_DI'] . ' com ' . count($lido['itens']) . (count($lido['itens']) === 1 ? ' item?' : ' itens?'));
        }
        if (!$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        // Travas antes de qualquer leitura comum, que fixaria a foto do banco: a empresa dá o próximo número, e a D.I.
        // põe dois cliques em fila (o segundo já acha a nota do primeiro).
        $trava = $banco->consultar('SELECT C004_Id FROM C004 WHERE C004_Id = ? FOR UPDATE', array($contexto->empresa));
        $lido = $trava === false ? self::FALHA : self::conferir($contexto, $banco, $di, ' FOR UPDATE');
        $nota = is_string($lido) ? $lido : self::gravar($contexto, $banco, $lido);
        if (is_string($nota) || !$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => is_string($nota) ? $nota : self::FALHA);
        }
        $auditoria = Auditoria::sql('I', 'T007', $nota['id'], array(), 'gerar a nota da D.I. ' . $di, $contexto->usuario, $contexto->ip);
        if ($auditoria !== '') {
            $banco->executar($auditoria);
        }
        return array('ok' => true, 'chave' => $di, 'mensagem' => 'Nota ' . $nota['numero'] . ' gerada. Falta finalizar, ainda no sistema antigo.')
            + ($contexto->pode(Notas::PERMISSAO) ? array('abrir' => array('chave' => $nota['id'], 'titulo' => 'Nota Fiscal', 'rota' => '/fx/ven/notas/')) : array());
    }

    /** Por que a D.I. não gera outra nota, ou null. A cancelada e a inutilizada não contam. */
    public static function jaTem(Conexao $banco, string $di): ?string
    {
        $notas = $banco->consultar(
            "SELECT 'fx_di_nota_existente' AS fx_origem, T007_Id, T007_Numero_Nota_Fiscal, T007_Data_Emissao FROM T007 WHERE T007_T075_Id = ?"
            . " AND IFNULL(T007_Flag_Cancelada, '') != 'S' AND IFNULL(T007_Flag_Inutilizado, '') != 'S'",
            array($di)
        );
        return match (true) {
            $notas === false => self::FALHA,
            $notas === array() => null,
            default => 'A D.I. já tem a nota ' . $notas[0]['T007_Numero_Nota_Fiscal'] . ' de ' . date('d/m/Y', (int) strtotime((string) $notas[0]['T007_Data_Emissao'])) . '.',
        };
    }

    /** @return array{di: array<string, mixed>, cadastros: array<string, mixed>, itens: non-empty-list<array<string, mixed>>}|string o que vai à nota, ou tudo o que falta */
    private static function conferir(Contexto $contexto, Conexao $banco, string $di, string $trava = ''): array|string
    {
        $linhas = $banco->consultar("SELECT 'fx_di_nota_di' AS fx_origem, T075.* FROM T075 WHERE T075_Id = ? AND T075_C004_Id = ?" . $trava, array($di, $contexto->empresa));
        // Editar um item não trava a D.I.: os itens entram na trava também.
        $travados = $trava === '' || $banco->consultar('SELECT T055_Id FROM T055 WHERE T055_T075_Id = ?' . $trava, array($di)) !== false;
        $jaTem = self::jaTem($banco, $di);
        $cadastros = $banco->consultar(
            "SELECT 'fx_di_nota_cadastros' AS fx_origem, D006.*, D118.*, D018.*, C004_Flag_Tipo_Preenchimento_Reforma_Tributaria, C004_Regime_Apuracao_IBS_CBS"
            . ' FROM T075 LEFT JOIN C004 ON C004_Id = T075_C004_Id LEFT JOIN D006 ON D006_Id = T075_D006_Id LEFT JOIN D118 ON D118_Id = T075_D118_Id LEFT JOIN D018 ON D018_UF = D118_Estado WHERE T075_Id = ?',
            array($di)
        );
        $itens = $banco->consultar(
            "SELECT 'fx_di_nota_itens' AS fx_origem, T055.*, T055A_Data_Validade, D009_C004_Id, D001A_Flag_Validade, D037_Unidade, D005.*, T066_D004_Id, T066_Quantidade_Estoque, T066A_Data_Validade"
            . ' FROM T055 LEFT JOIN T055A ON T055A_T055_Id = T055_Id LEFT JOIN D009 ON D009_Id = T055_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id'
            . ' LEFT JOIN D001A ON D001A_D001_Id = D049_D001_Id LEFT JOIN D037 ON D037_Id = T055_D037_Id LEFT JOIN D005 ON D005_Id = T055_D005_Id'
            . ' LEFT JOIN T066 ON T066_Id = T055_T066_Id LEFT JOIN T066A ON T066A_T066_Id = T066_Id WHERE T055_T075_Id = ? GROUP BY T055_Id ORDER BY T055_Id',
            array($di)
        );
        if (!$travados || !is_array($linhas) || !isset($linhas[0]) || !is_array($cadastros) || !isset($cadastros[0]) || !is_array($itens)) {
            return self::FALHA;
        }
        if ($jaTem !== null) {
            return $jaTem;
        }
        if ($itens === array()) {
            return 'A D.I. não tem itens.';
        }
        $credita = (string) $cadastros[0]['D006_Flag_Estoque'] === 'C';
        $falta = array_merge(self::faltaNaDi($linhas[0], $cadastros[0]), ...array_map(static fn (array $item): array => self::faltaNoItem($item, $contexto->empresa, $credita), $itens));
        // A locação guarda uma validade só.
        $validades = array();
        foreach ($credita ? $itens : array() as $item) {
            if ((int) $item['T055_T066_Id'] > 0 && !self::semData($item['T055A_Data_Validade'])) {
                $validades[$item['T055_T066_Id']][(string) $item['T055A_Data_Validade']] = $item['T055_Codigo_Produto'];
            }
        }
        foreach ($validades as $porData) {
            if (count($porData) > 1) {
                $falta[] = 'Itens ' . implode(' e ', $porData) . ': a mesma locação com validades diferentes.';
            }
        }
        if (!Calculo::emDia($contexto, $di)) {
            $falta[] = 'O cálculo está pendente: use Calcular.';
        }
        return $falta === array() ? array('di' => $linhas[0], 'cadastros' => $cadastros[0], 'itens' => $itens) : "A nota não pode ser gerada:\n- " . implode("\n- ", $falta);
    }

    /** validaDadosNFe (IMP003.php:3524) e o que mais deixaria a nota incompleta. @return list<string> */
    private static function faltaNaDi(array $di, array $cadastros): array
    {
        $porto = (int) $di['T075_D118_Id'] > 0;
        $cfop = (int) $di['T075_D006_Id'] > 0;
        $campos = array_keys(array_filter(array(
            'número da D.I.' => trim((string) $di['T075_Numero_DI']) === '',
            'data de emissão' => self::semData($di['T075_Data_Emissao_DI']),
            'fornecedor' => (int) $di['T075_D024_Id'] <= 0,
            'forma de transporte' => trim((string) $di['T075_Flag_Transporte_DI']) === '',
            'forma de importação' => trim((string) $di['T075_Flag_Tipo_Intermedio_DI']) === '',
            'UF do importador' => trim((string) $di['T075_UF_Importador']) === '',
            'porto de destino' => !$porto,
            // Sem ele não se sabe que ICMS vai à nota (retornaICMS, IMP003.php:2223).
            'tipo de D.I. do porto (normal ou simplificada)' => $porto && !in_array((string) $cadastros['D118_Flag_Tipo'], array('N', 'S'), true),
            'UF do porto' => $porto && trim((string) $cadastros['D018_UF']) === '',
            'CFOP' => !$cfop,
        )));
        $sentido = $cfop ? ItensDaNota::sentidoErrado('E', (string) $cadastros['D006_Codigo_CFOP']) : null;
        return array(...($campos === array() ? array() : array('Preencha: ' . implode(', ', $campos) . '.')), ...($sentido === null ? array() : array($sentido)));
    }

    /** O item sem produto, e a locação e a validade de quem credita o estoque (IMP003.php:606-660). @return list<string> */
    private static function faltaNoItem(array $item, int $empresa, bool $credita): array
    {
        $qual = 'Item ' . (trim((string) $item['T055_Codigo_Produto']) ?: $item['T055_Descricao_Produto']) . ': ';
        $semProduto = (int) $item['T055_D009_Id'] <= 0 || (int) $item['D009_C004_Id'] <= 0;
        $semValidade = self::semData($item['T055A_Data_Validade']);
        $falta = array_keys(array_filter(array(
            'sem produto associado.' => $semProduto,
            'sem NCM.' => (int) $item['T055_D005_Id'] <= 0,
            'sem unidade.' => (int) $item['T055_D037_Id'] <= 0,
            'o produto é de outra empresa.' => !$semProduto && (int) $item['D009_C004_Id'] !== $empresa,
            'sem locação, e a CFOP credita o estoque.' => $credita && ((int) $item['T055_T066_Id'] <= 0 || (int) $item['T066_D004_Id'] <= 0),
            'sem a data de validade, que o produto controla.' => $semValidade && (string) $item['D001A_Flag_Validade'] === 'S',
            'a locação tem estoque com outra validade. Escolha ou cadastre outra.' => $credita && !$semValidade && (int) $item['T055_T066_Id'] > 0 && (float) $item['T066_Quantidade_Estoque'] > 0
                && (string) $item['T066A_Data_Validade'] !== (string) $item['T055A_Data_Validade'],
        )));
        return array_map(static fn (string $texto): string => $qual . $texto, $falta);
    }

    /** @return array{id: string, numero: string}|string a nota, ou o motivo (quem chama desfaz) */
    private static function gravar(Contexto $contexto, Conexao $banco, array $lido): array|string
    {
        ['di' => $di, 'cadastros' => $cadastros, 'itens' => $itens] = $lido;
        $numeracao = CabecalhoDaNota::numeracao($banco, $contexto->empresa);
        if (is_string($numeracao)) {
            return $numeracao;
        }
        $somas = self::somas($itens, (float) $di['T075_Cotacao_ME']);
        $hoje = date('Y-m-d');
        $nota = self::inserir($banco, 'T007', array(
            'T007_T075_Id' => $di['T075_Id'], 'T007_D006_Id' => $di['T075_D006_Id'], 'T007_D024_Id' => $di['T075_D024_Id'], 'T007_C007_Id_Vendedor_Interno' => '0',
            'T007_Flag_Cancelada' => 'N', 'T007_Flag_Entrada_Saida' => 'E', 'T007_Flag_Finalidade_NFe' => '1', 'T007_Flag_Venda_Compra_Outros' => $cadastros['D006_Flag_Venda_Compra_Outros'],
            'T007_Flag_Destino_Operacao' => '3', 'T007_Flag_Indicador_Presenca' => '1', 'T007_Flag_Expedicao' => '1', 'T007_Data_Emissao' => $hoje, 'T007_Data_Saida' => $hoje, 'T007_Hora_Emissao' => date('H:i:s'),
            'T007_Valor_Frete' => '0', 'T007_Valor_Seguro' => '0', 'T007_Valor_Despesas_Acessorias' => $somas['T055_Valor_Total_Despesas_Acessorias_Nota_Fiscal'],
            'T007_Peso_Bruto' => $di['T075_Peso_Bruto'], 'T007_Peso_Liquido' => $di['T075_Peso_Liquido'],
            // O mesmo nome na D.I. e no item: vale o da D.I., como no Hardness (IMP003.php:306-315).
            'T007_Observacao_Nota_Fiscal_1' => ObservacaoDaNota::trocar((string) $cadastros['D006_Observacao'], $somas + array_filter($itens[0], static fn (string $coluna): bool => str_starts_with($coluna, 'T055_'), ARRAY_FILTER_USE_KEY) + $cadastros + $di),
        ));
        $completa = $nota === false ? false : CabecalhoDaNota::completar($banco, $nota, $contexto, true);
        $automatica = (string) $cadastros['C004_Flag_Tipo_Preenchimento_Reforma_Tributaria'] === '1';
        if ($nota === false || $completa === false || !self::rodar($banco, array(...$completa,
            // A UF é a do cadastro do exportador (IMP003.php:210), que pode não ter cidade; e a nota sai sem pagamento, sem o do cadastro.
            array('UPDATE T007 JOIN D024 ON D024_Id = T007_D024_Id LEFT JOIN D018 ON D018_Id = D024_D018_Id SET T007_Casas_Decimais_Preco = 7, T007_Cliente_Estado = IFNULL(D018_UF, T007_Cliente_Estado), '
                . implode(', ', array_map(static fn (string $coluna): string => $coluna . ' = DEFAULT(' . $coluna . ')', self::PAGAMENTO)) . ' WHERE T007_Id = ?', array($nota)),
            array('UPDATE T007A SET T007A_Flag_Calcular_Reforma_Tributaria_Nota_Devolucao = ? WHERE T007A_T007_Id = ?', array($automatica ? 'S' : 'N', $nota))))) {
            return self::FALHA;
        }
        foreach ($itens as $item) {
            $linha = self::inserir($banco, 'T008', array('T008_T007_Id' => $nota, 'T008_C004_Id' => (string) $contexto->empresa) + self::item($di, $cadastros, $item));
            if ($linha === false || ($automatica && self::inserir($banco, 'T008A', array('T008A_T008_Id' => $linha) + self::reforma($cadastros, $item, $hoje)) === false)) {
                return self::FALHA;
            }
            if ((string) $cadastros['D006_Flag_Estoque'] === 'C' && !self::semData($item['T055A_Data_Validade']) && !self::rodar($banco, array(
                array('INSERT INTO T066A (T066A_T066_Id) SELECT T066_Id FROM T066 WHERE T066_Id = ? AND NOT EXISTS (SELECT 1 FROM T066A WHERE T066A_T066_Id = T066_Id)', array($item['T055_T066_Id'])),
                array('UPDATE T066A SET T066A_Data_Validade = ? WHERE T066A_T066_Id = ?', array($item['T055A_Data_Validade'], $item['T055_T066_Id'])),
            ))) {
                return self::FALHA;
            }
        }
        $totais = ItensDaNota::totalizar($banco, $nota);
        return is_string($totais) || !self::rodar($banco, array(...$totais,
            // O fornecedor de cada produto (CAD002.php:6422).
            array('INSERT INTO T241 (T241_D001_Id, T241_D024_Id, T241_Data) SELECT DISTINCT D049_D001_Id, T007_D024_Id, ? FROM T008 JOIN T007 ON T007_Id = T008_T007_Id JOIN D009 ON D009_Id = T008_D009_Id'
                . ' JOIN D049 ON D049_Id = D009_D049_Id WHERE T007_Id = ? AND NOT EXISTS (SELECT 1 FROM T241 AS ja WHERE ja.T241_D001_Id = D049_D001_Id AND ja.T241_D024_Id = T007_D024_Id)', array($hoje, $nota)),
            // 90: sem pagamento.
            array("INSERT INTO T118 (T118_T007_Id, T118_D027_Id, T118_Valor_Parcela, T118_Data_Vencimento, T118_Prazos_Dias, T118_Numero_Parcela)"
                . " SELECT T007_Id, IFNULL((SELECT MIN(D027_Id) FROM D027 WHERE D027_Tipo_Forma_Pagamento_NFCE = '90'), 0), 0, ?, 0, 1 FROM T007 WHERE T007_Id = ?", array($hoje, $nota)),
        )) ? self::FALHA : array('id' => $nota, 'numero' => $numeracao['numero']);
    }

    /** @return array<string, mixed> as colunas da T008 (IMP003.php:735-1010) */
    private static function item(array $di, array $cadastros, array $item): array
    {
        $normal = (string) $cadastros['D118_Flag_Tipo'] === 'N';
        $isento = (string) $cadastros['D006_Flag_Isento_ICMS'] === 'S';
        // O item sem alíquota leva a do cabeçalho.
        $doItem = static fn (string $nome): mixed => (float) $item['T055_' . $nome] > 0 || (float) $di['T075_' . $nome] <= 0 ? $item['T055_' . $nome] : $di['T075_' . $nome];
        return array_map(static fn (string $origem): mixed => $item[$origem], self::DO_ITEM) + array(
            'T008_D006_Id' => $di['T075_D006_Id'], 'T008_D059_Id' => $cadastros['D006_D059_Id'], 'T008_Codigo_CFOP' => $cadastros['D006_Codigo_CFOP'],
            'T008_Flag_Calculo_Manual' => 'S', 'T008_Flag_Situacao_Tributaria' => '100', 'T008_Flag_ST' => 'N',
            'T008_Situacao_Tributaria_IPI' => (float) $item['T055_Aliquota_IPI'] > 0 ? '00' : '03',
            'T008_Flag_Isento_PIS' => (string) $cadastros['D006_Flag_Isento_PIS'] === 'S' ? 'S' : 'N', 'T008_Situacao_Tributaria_PIS' => $cadastros['D006_Situacao_Tributaria_PIS'],
            'T008_Flag_Isento_COFINS' => (string) $cadastros['D006_Flag_Isento_COFINS'] === 'S' ? 'S' : 'N', 'T008_Situacao_Tributaria_COFINS' => $cadastros['D006_Situacao_Tributaria_COFINS'],
            'T008_Aliquota_ICMS' => $doItem('Aliquota_ICMS'), 'T008_Percentual_Reducao_ICMS' => $doItem('Percentual_Reducao_ICMS'),
            'T008_Valor_Base_ICMS' => $isento ? '0' : $item['T055_Valor_Base_ICMS_Normal'],
            'T008_Valor_Base_ICMS_Impresso' => $isento ? '0' : $item[$normal ? 'T055_Valor_Base_ICMS_Sem_Reducao' : 'T055_Valor_Base_ICMS_Normal'],
            'T008_Valor_ICMS' => $item[$normal ? 'T055_Valor_ICMS' : 'T055_Valor_ICMS_Presumido'],
            'T008_Numero_Documento_Importacao' => $di['T075_Numero_DI'], 'T008_Data_Registro_Documento_Importacao' => $di['T075_Data_Emissao_DI'],
            'T008_Local_Desembaraco' => $cadastros['D118_Nome'], 'T008_UF_Desembaraco' => $cadastros['D018_UF'], 'T008_Data_Desembaraco' => $di['T075_Data_Emissao_DI'],
            'T008_Codigo_Exportador' => $di['T075_D024_Id'], 'T008_Codigo_Fabricante' => $di['T075_D024_Id'], 'T008_Numero_Sequencia_Adicao' => '1',
            'T008_Flag_Transporte_DI' => $di['T075_Flag_Transporte_DI'], 'T008_Flag_Tipo_Intermedio_DI' => $di['T075_Flag_Tipo_Intermedio_DI'],
            'T008_CNPJ_Importador' => $di['T075_CNPJ_Importador'], 'T008_UF_Importador' => $di['T075_UF_Importador'], 'T008_Numero_Drawback_Importacao' => $di['T075_Numero_Drawback_Importacao'],
            // O Hardness só troca o valor do FCP, que na nota da D.I. é zero.
            'T008_Informacoes_Adicionais' => trim((string) $cadastros['D006_Observacao_Produto']) === '' ? '' : ObservacaoDaNota::trocar($cadastros['D006_Observacao_Produto'] . ';', array('T008_Valor_FCP' => '0.00')),
        );
    }

    /** CBS e IBS do item, da CFOP ou da NCM. @return array<string, string|null> */
    private static function reforma(array $cadastros, array $item, string $data): array
    {
        $extra = ImpostosDosItens::colunasDaExtra(Aliquotas::reforma($cadastros + array('data' => $data), $cadastros, $item, new Trilha())
            + array('Percentual_Reducao_PIS' => 0, 'Percentual_Reducao_COFINS' => 0, 'Percentual_Reducao_Base_DIFAL' => 0, 'Percentual_FCP' => 0));
        unset($extra['Percentual_FCP']);
        return array_combine(array_map(static fn (string $coluna): string => 'T008A_' . $coluna, array_keys($extra)), $extra);
    }

    /** Os totais da D.I. para os [CAMPO] da observação da CFOP (IMP003.php:225-252). @return array<string, string> */
    private static function somas(array $itens, float $cotacao): array
    {
        $soma = static fn (string $coluna): float => array_sum(array_map(static fn (array $item): float => (float) $item[$coluna], $itens));
        $somas = array('T055_Valor_Total_Custo_Reais' => $soma('T055_Valor_Total_Custo') * $cotacao);
        foreach (array_keys($itens[0]) as $coluna) {
            if (preg_match('/^T055_(Valor_(?!Adicao).*(?<!_Unitario)|Peso_Kg_Liquido_Unitario)$/', (string) $coluna) === 1) {
                $somas[$coluna] = $soma((string) $coluna);
            }
        }
        foreach (array('Despesas_Aduaneiras' => 'Despesas_Aduaneira', 'Frete' => 'Frete', 'Siscomex' => 'Siscomex', 'THC' => 'THC', 'AFRMM' => 'AFRMM') as $nome => $total) {
            $somas['T055_Valor_' . $nome] = $soma('T055_Valor_Total_' . $total);
        }
        return array_map(static fn (float $valor): string => number_format($valor, 2, '.', ''), $somas);
    }

    /** Sem o modo estrito, como o Hardness grava: o cadastro maior que a coluna da nota é cortado. O nulo fica fora, para valer o padrão da coluna. */
    private static function inserir(Conexao $banco, string $tabela, array $colunas): string|false
    {
        $colunas = array_filter($colunas, static fn (mixed $valor): bool => $valor !== null);
        return $banco->executar("SET STATEMENT sql_mode = 'NO_ENGINE_SUBSTITUTION' FOR INSERT INTO " . $tabela . ' (' . implode(', ', array_keys($colunas)) . ') VALUES ('
            . implode(', ', array_fill(0, count($colunas), '?')) . ')', array_values($colunas));
    }

    /** @param list<string|array{0: string, 1: list<mixed>}> $passos */
    private static function rodar(Conexao $banco, array $passos): bool
    {
        foreach ($passos as $passo) {
            [$sql, $valores] = is_string($passo) ? array($passo, array()) : $passo;
            if ($banco->executar($sql, $valores) === false) {
                return false;
            }
        }
        return true;
    }

    private static function semData(mixed $data): bool
    {
        return in_array(substr((string) $data, 0, 10), array('', '0000-00-00'), true);
    }
}
