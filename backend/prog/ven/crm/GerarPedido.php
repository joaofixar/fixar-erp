<?php

namespace Fx\Prog\Ven\Crm;

use Fx\Framework\Contexto;

/**
 * Gera o pedido a partir do orçamento (VEN001.php gerarPedido, 1896). Uma transação:
 * cabeçalho, itens de produto confirmados, parcelas, anexos, histórico e o fechamento
 * do orçamento. Qualquer falha desfaz. Serviço, troca, agregado, engenharia, cotação
 * e requisição ficam de fora.
 */
final class GerarPedido
{
    public const SEM_ITEM = 'Nenhum item confirmado para gerar o pedido. Marque os itens na grade e clique em Confirmar.';
    public const PARCELAS = 'O valor total das parcelas não confere com o total do orçamento, verifique a forma de pagamento.';
    public const CLIENTE_PRE = 'O Cliente esta em PRÉ-CADASTRO verificar.';
    public const EXIGE_APROVACAO = 'Este orçamento está fora da alçada. Peça aprovação antes de gerar o pedido.';
    public const SAIU_DA_ALCADA = 'O orçamento mudou depois da aprovação e saiu da alçada. Peça aprovação de novo.';
    public const AGUARDANDO ='Este orçamento aguarda a análise comercial. Gere o pedido depois da aprovação.';

    public static function gerar(Contexto $contexto, array $dados): array
    {
        $banco = $contexto->banco;
        if ($banco === null || $contexto->empresa <= 0 || $contexto->usuario <= 0) {
            return Apoio::geral(Apoio::FALHA);
        }
        $chave = Apoio::id($dados['chave'] ?? '');
        if ($chave === '') {
            return Apoio::geral(Apoio::NAO_ACHADO);
        }

        $cabecalho = self::cabecalho($contexto, $chave);
        if (is_string($cabecalho)) {
            return Apoio::geral($cabecalho);
        }
        // Como o Gerar Pedido do ven001 (form_func-ajax.php:1870): a alçada é conferida de novo,
        // contra o que foi aprovado. Na análise (1) fica como está.
        $liberacao = trim((string) ($cabecalho['T003_Flag_Status_Liberacao'] ?? ''));
        if ($liberacao !== '1') {
            $alcada = AlcadaDaSessao::conferir($contexto, 'orcamento', $chave);
            if (is_string($alcada)) {
                return Apoio::geral($alcada);
            }
            if ($alcada['fora']) {
                $motivo = implode("\n", $alcada['motivos']);
                return Apoio::geral(($liberacao === '2' ? self::SAIU_DA_ALCADA : self::EXIGE_APROVACAO) . ($motivo === '' ? '' : "\n\n" . $motivo));
            }
            if ($alcada['status'] !== null) {
                $cabecalho['T003_Flag_Status_Liberacao'] = $alcada['status'];
            }
        }
        $itens = self::itens($contexto, $chave);
        if (is_string($itens)) {
            return Apoio::geral($itens);
        }
        $parcelas = self::parcelas($contexto, $chave);
        if (is_string($parcelas)) {
            return Apoio::geral($parcelas);
        }
        $anexos = self::anexos($contexto, $chave);
        if (is_string($anexos)) {
            return Apoio::geral($anexos);
        }

        $elegiveis = array();
        foreach ($itens as $item) {
            if ((float) ($item['T004_Quantidade_Confirmada'] ?? 0) <= 0) {
                continue;
            }
            $pedidoItem = (string) ($item['T006_Id'] ?? '');
            // Pedido cancelado (status 8) não segura a linha. T004.php:258.
            if ($pedidoItem !== '' && $pedidoItem !== '0' && (string) ($item['T005_Flag_Status'] ?? '') !== '8') {
                continue;
            }
            $elegiveis[] = $item;
        }
        // VEN001.php:1941. Serviço e troca não entram nesta leva.
        if ($elegiveis === array()) {
            return Apoio::geral(self::SEM_ITEM);
        }

        $recusa = self::conferir($contexto, $cabecalho, $itens, $elegiveis, $parcelas, $chave);
        if ($recusa !== null) {
            return Apoio::geral($recusa);
        }

        $copiar = array();
        $pulados = array();
        foreach ($elegiveis as $item) {
            // VEN001.php:2766. A chave ausente não pula o pré-cadastro.
            if ($contexto->configuracao('permitePedidoProdutoPreCadastro') === 'N'
                && (string) ($item['D001_Flag_Pre_Cadastro'] ?? '') === 'S') {
                $pulados[] = (string) ($item['T004_Codigo_Produto'] ?? '');
                continue;
            }
            $copiar[] = $item;
        }

        $banco->iniciar();
        $idPedido = $banco->executar(self::insertPedido($contexto, $cabecalho, $chave));
        if ($idPedido === false) {
            $banco->desfazer();
            return Apoio::geral(Apoio::FALHA);
        }
        if ($copiar === array()) {
            // VEN001.php:3330. Pedido sem item de produto é desfeito.
            $banco->desfazer();
            $texto = '';
            foreach ($pulados as $codigo) {
                $texto .= 'O produto ' . $codigo . ' é pré-cadastro. ';
            }
            return Apoio::geral(trim($texto) . ' Por favor conclua o cadastro dos itens acima.');
        }

        $passos = array(self::insertCabecalhoA($idPedido, $chave));
        $numero = 1;
        foreach ($copiar as $item) {
            $passos = array_merge($passos, self::insertItem($item, $idPedido, $numero, $contexto->empresa));
            $numero++;
        }
        $passos = array_merge($passos, self::insertParcelas($contexto, $cabecalho, $parcelas, $idPedido));
        foreach ($anexos as $anexo) {
            $passos[] = self::insertAnexo($anexo, $idPedido);
        }
        // VEN001.php:2385 e 2387. O status F segue o gatilho da T003 (T003.php:121-134).
        $passos[] = 'INSERT INTO T178 (T178_T005_Id, T178_C007_Id, T178_Data, T178_Descricao, T178_Observacao)'
            . ' VALUES (' . $idPedido . ', ' . $contexto->usuario . ", CURRENT_TIMESTAMP(), 'Gerou Pedido', '')";
        $status = (string) ($cabecalho['T003_Flag_Status_Orcamento'] ?? '');
        $fecha = "T003_Flag_Perdido = 'F'";
        if ($status !== 'N' && $status !== 'L') {
            $fecha .= ", T003_Flag_Status_Orcamento = 'F'";
        }
        $passos[] = 'UPDATE T003 SET ' . $fecha . ' WHERE T003_Id = ' . $chave;

        foreach ($passos as $sql) {
            if ($banco->executar($sql) === false) {
                $banco->desfazer();
                return Apoio::geral(Apoio::FALHA);
            }
        }
        $banco->confirmar();
        return Apoio::ok($idPedido);
    }

    /**
     * Fora da alçada (4) ou aguardando a análise (1): o pedido só sai depois de aprovado (2).
     *
     * @return array{permitido: bool, motivo?: string}
     */
    public static function liberacao(string $flag): array
    {
        $flag = trim($flag);
        if ($flag === '4') {
            return array('permitido' => false, 'motivo' => self::EXIGE_APROVACAO);
        }
        if ($flag === '1') {
            return array('permitido' => false, 'motivo' => self::AGUARDANDO);
        }
        return array('permitido' => true);
    }

    /** @return array<string, mixed>|string */
    private static function cabecalho(Contexto $contexto, string $id): array|string
    {
        $linhas = $contexto->banco->consultar(
            'SELECT T003_Id, T003_C004_Id, T003_D024_Id, T003_D006_Id, T003_C007_Id, T003_C007_Id_Vendedor_Interno,'
            . ' T003_Ordem_Compra, T003_Observacao, T003_Flag_Acp, T003_Flag_Status_Orcamento, T003_Flag_Status_Liberacao,'
            . ' T003_Flag_Lista_Preco, T003_Valor_Frete, T003_Valor_Total, T003_Valor_Total_Produtos,'
            . ' T003_Valor_Desconto, T003_Valor_Total_Produtos_Sem_Desconto, T003_Flag_Frete,'
            . ' T003_D022_Id, T003_Nome_Transportadora, T003_D036_Id, T003_D027_Id,'
            . ' T003_Validade_Proposta, T003_Prazo_Entrega, T003_Data_Emissao,'
            . ' D024_Flag_Pre_Cadastro, D024_Flag_Transporta_Diferentes_UF, D024_Flag_Revenda_Consumidor, D020_D022_Id'
            . ' FROM T003 LEFT JOIN D024 ON D024_Id = T003_D024_Id LEFT JOIN D020 ON D020_Id = D024_D020_Id'
            . ' WHERE T003_Id = ' . $id . ' AND T003_C004_Id = ' . $contexto->empresa
        );
        if ($linhas === false) {
            return Apoio::FALHA;
        }
        if (!isset($linhas[0]) || (string) ($linhas[0]['T003_C004_Id'] ?? '') !== (string) $contexto->empresa) {
            return Apoio::NAO_ACHADO;
        }
        return $linhas[0];
    }

    /** @return list<array<string, mixed>>|string */
    private static function itens(Contexto $contexto, string $id): array|string
    {
        // VEN001.php:1929. A linha que já tem T006 não entra de novo.
        $linhas = $contexto->banco->consultar(
            'SELECT T004_Id, T004_Item, T004_Codigo_Produto, T004_Descricao_Produto, T004_Quantidade,'
            . ' T004_Quantidade_Confirmada, T004_Valor_Preco_Unitario, T004_Valor_Preco_Tabela,'
            . ' T004_Valor_Total_Preco, T004_Percentual_Desconto, T004_Valor_Desconto_Unitario,'
            . ' T004_Valor_Preco_Original, T004_D009_Id, T004_D006_Id, T004_D005_Id, T004_Flag_Origem_Produto,'
            . ' T004_D037_Id, T004_T219_Id, T004_Valor_Custo_Unitario, T006_Id, T005_Flag_Status,'
            . ' T004_Valor_Preco_Original_Bruto, T004_Percentual_Desconto_Bruto, T004_Valor_Preco_Bruto,'
            . ' D009_Quantidade_Estoque_Liquido, D009_Quantidade_OC_3(D009_Id, 0) AS D009_Quantidade_OC,'
            . ' D006_Flag_Estoque, D001_Flag_Pre_Cadastro'
            . ' FROM T004'
            . ' LEFT JOIN T006 ON T006_T004_Id = T004_Id'
            . ' LEFT JOIN T005 ON T005_Id = T006_T005_Id'
            . ' LEFT JOIN D009 ON D009_Id = T004_D009_Id'
            . ' LEFT JOIN D049 ON D049_Id = D009_D049_Id'
            . ' LEFT JOIN D001 ON D001_Id = D049_D001_Id'
            . ' LEFT JOIN D006 ON D006_Id = T004_D006_Id'
            . ' WHERE T004_T003_Id = ' . $id
            . " AND T004_Quantidade_Confirmada > 0 AND (T006_T004_Id IS NULL OR T005_Flag_Status = '8')"
        );
        if ($linhas === false) {
            return Apoio::FALHA;
        }
        return $linhas;
    }

    /** @return list<array<string, mixed>>|string */
    private static function parcelas(Contexto $contexto, string $id): array|string
    {
        $linhas = $contexto->banco->consultar(
            'SELECT T089_Numero_Parcela, T089_Prazos_Dias, T089_Data_Vencimento, T089_Valor_Parcela, T089_D027_Id,'
            . ' IFNULL(D027_D007_Id, 0) AS D027_D007_Id, IFNULL(D007_Flag_Ativo, 0) AS D007_Flag_Ativo, D027_Portador'
            . ' FROM T089'
            . ' LEFT JOIN D027 ON D027_Id = T089_D027_Id'
            . ' LEFT JOIN D007 ON D007_Id = D027_D007_Id'
            . ' WHERE T089_T003_Id = ' . $id
            . ' ORDER BY T089_Numero_Parcela'
        );
        return $linhas === false ? Apoio::FALHA : $linhas;
    }

    /** @return list<array<string, mixed>>|string */
    private static function anexos(Contexto $contexto, string $id): array|string
    {
        $linhas = $contexto->banco->consultar(
            'SELECT T188_C007_Id, T188_Nome_Arquivo, T188_Descricao, T188_Data_Hora_Upload'
            . ' FROM T188 WHERE T188_T003_Id = ' . $id
        );
        return $linhas === false ? Apoio::FALHA : $linhas;
    }

    /**
     * @param array<string, mixed> $cabecalho
     * @param list<array<string, mixed>> $itens
     * @param list<array<string, mixed>> $elegiveis
     * @param list<array<string, mixed>> $parcelas
     */
    private static function conferir(Contexto $contexto, array $cabecalho, array $itens, array $elegiveis, array $parcelas, string $chave): ?string
    {
        $liberacao = self::liberacao((string) ($cabecalho['T003_Flag_Status_Liberacao'] ?? ''));
        if ($liberacao['permitido'] === false) {
            return $liberacao['motivo'];
        }

        $total = (float) ($cabecalho['T003_Valor_Total'] ?? 0);
        $soma = 0.0;
        foreach ($parcelas as $parcela) {
            $soma += (float) ($parcela['T089_Valor_Parcela'] ?? 0);
        }
        // A spec recusa a soma diferente sempre, salvo cupom (Flag_Acp 4). O Hardness ainda
        // exige a chave obrigatorioGerarParcelaOrcamento (VEN001.php:1954).
        $cupom = (string) ($cabecalho['T003_Flag_Acp'] ?? '') === '4';
        if (!$cupom && number_format($soma, 2, '.', '') !== number_format($total, 2, '.', '')) {
            return self::PARCELAS;
        }

        foreach ($parcelas as $parcela) {
            // VEN001.php:1967.
            if ((int) ($parcela['D027_D007_Id'] ?? 0) > 0 && (string) ($parcela['D007_Flag_Ativo'] ?? '') !== 'S') {
                return 'O portador "' . (string) ($parcela['D027_Portador'] ?? '') . '" está com a conta bancária inativa. Por favor verifique com o setor financeiro';
            }
        }

        $dados = self::dadosDosItens($itens);
        if ($dados !== null) {
            return $dados;
        }

        $estoque = self::estoque($contexto, $elegiveis);
        if ($estoque !== null) {
            return $estoque;
        }

        $pre = self::preCadastroProduto($contexto, $elegiveis);
        if ($pre !== null) {
            return $pre;
        }

        $desconto = self::desconto($contexto, $itens);
        if ($desconto !== null) {
            return $desconto;
        }

        // VEN001.php:2133. Chave ausente não bloqueia.
        if ((string) ($cabecalho['D024_Flag_Pre_Cadastro'] ?? '') === 'S'
            && $contexto->configuracao('permitePedidoClientePreCadastro') === 'N') {
            return self::CLIENTE_PRE;
        }

        return self::uf($contexto, $cabecalho, $chave);
    }

    /** @param list<array<string, mixed>> $itens */
    private static function dadosDosItens(array $itens): ?string
    {
        // VEN001.php verificaDadosOrcamento, 12875. Sem o HTML do botão.
        $origens = array('0', '1', '2', '3', '4', '5', '6', '7', '8');
        $texto = '';
        foreach ($itens as $item) {
            $codigo = (string) ($item['T004_Codigo_Produto'] ?? '');
            $parte = '';
            if ((int) ($item['T004_D006_Id'] ?? 0) <= 0) {
                $parte = $codigo . ' está com a CFOP em branco';
            }
            if ((int) ($item['T004_D005_Id'] ?? 0) <= 0) {
                $parte .= $parte === '' ? $codigo . ' está com a NCM em branco' : ', com a NCM em branco';
            }
            $origem = (string) ($item['T004_Flag_Origem_Produto'] ?? '');
            if (!in_array($origem, $origens, true)) {
                $parte .= $parte === ''
                    ? $codigo . ' a origem da mercadoria não é valida (origens válidas 0, 1, 2, 3, 4, 5, 6, 7, 8)'
                    : ', e a origem da mercadoria não é valida (origens válidas 0, 1, 2, 3, 4, 5, 6, 7, 8)';
            }
            if ($parte !== '') {
                $texto .= $parte . '. ';
            }
        }
        return $texto === '' ? null : 'Verifique os itens abaixo: ' . trim($texto);
    }

    /** @param list<array<string, mixed>> $elegiveis */
    private static function estoque(Contexto $contexto, array $elegiveis): ?string
    {
        // VEN001.php:1979. Chave vazia vale N.
        $permite = $contexto->configuracao('permitirVendaSemEstoque');
        if ($permite === '') {
            $permite = 'N';
        }
        if ($permite === 'S') {
            return null;
        }
        $faltam = 0;
        foreach ($elegiveis as $item) {
            if ((string) ($item['D006_Flag_Estoque'] ?? '') !== 'D') {
                continue;
            }
            if ((float) ($item['T004_Quantidade_Confirmada'] ?? 0) > (float) ($item['D009_Quantidade_Estoque_Liquido'] ?? 0)) {
                $faltam++;
            }
        }
        if ($faltam === 0) {
            return null;
        }
        return $faltam > 1
            ? 'Há itens sem estoque suficiente, favor verificar'
            : 'Existe item sem estoque suficiente, favor verificar';
    }

    /** @param list<array<string, mixed>> $elegiveis */
    private static function preCadastroProduto(Contexto $contexto, array $elegiveis): ?string
    {
        // VEN001.php:2014. Chave ausente não bloqueia.
        if ($contexto->configuracao('permitePedidoProdutoPreCadastro') !== 'N') {
            return null;
        }
        $faltam = 0;
        foreach ($elegiveis as $item) {
            if ((string) ($item['D001_Flag_Pre_Cadastro'] ?? '') !== 'S') {
                continue;
            }
            if ((int) ($item['T004_T219_Id'] ?? 0) > 0) {
                continue;
            }
            if ((float) ($item['T004_Valor_Custo_Unitario'] ?? 0) > 0) {
                continue;
            }
            $faltam++;
        }
        if ($faltam === 0) {
            return null;
        }
        return $faltam > 1
            ? 'Há itens PRÉ-CADASTRO que não possuem retorno de cotação de compra, favor verificar'
            : 'Existe item PRÉ-CADASTRO que não possui retorno de cotação de compra, favor verificar';
    }

    /** @param list<array<string, mixed>> $itens */
    private static function desconto(Contexto $contexto, array $itens): ?string
    {
        // VEN001.php validaDescontoAplicado, 15271.
        if ($contexto->configuracao('utilizaUnidadeConversaoVenda') === 'S') {
            return null;
        }
        foreach ($itens as $item) {
            $desconto = (float) ($item['T004_Valor_Desconto_Unitario'] ?? 0);
            if ($desconto < 0.05 && $desconto > -0.05) {
                continue;
            }
            if ((float) ($item['T004_Percentual_Desconto'] ?? 0) !== 0.0) {
                continue;
            }
            $calculado = round((float) ($item['T004_Valor_Preco_Unitario'] ?? 0) * (float) ($item['T004_Quantidade'] ?? 0), 2);
            if (abs($calculado - (float) ($item['T004_Valor_Total_Preco'] ?? 0)) < 0.01) {
                continue;
            }
            if ((float) ($item['T004_Valor_Preco_Original'] ?? 0) <= 0) {
                continue;
            }
            return 'Identificamos uma inconsistência nos valores. Os produtos abaixo possuem desconto/acréscimo mas não está sendo aplicado, fazendo com que o valor final do item não esteja fechando. Favor verificar e corrigir conforme necessário.';
        }
        return null;
    }

    /** @param array<string, mixed> $cabecalho */
    private static function uf(Contexto $contexto, array $cabecalho, string $chave): ?string
    {
        // VEN001.php:2138. Chave ausente não bloqueia.
        if ((string) ($cabecalho['T003_Flag_Frete'] ?? '') === '9') {
            return null;
        }
        if ($contexto->configuracao('permiteTransportarDiferentesUF') !== 'N') {
            return null;
        }
        if ((string) ($cabecalho['D024_Flag_Transporta_Diferentes_UF'] ?? '') !== 'N') {
            return null;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT UFFaturamento.D018_UF AS faturamento, UFEntrega.D018_UF AS entrega'
            . ' FROM T003'
            . ' LEFT JOIN D022 ON D022_Id = T003_D022_Id'
            . ' LEFT JOIN D018 AS UFFaturamento ON UFFaturamento.D018_Id = D022_D018_Id'
            . ' LEFT JOIN D148 ON D148_Id = T003_D148_Id_Entrega'
            . ' LEFT JOIN D018 AS UFEntrega ON UFEntrega.D018_Id = D148_D018_Id'
            . ' WHERE T003_Id = ' . $chave
        );
        if ($linhas === false) {
            return Apoio::FALHA;
        }
        $faturamento = (string) ($linhas[0]['faturamento'] ?? '');
        $entrega = (string) ($linhas[0]['entrega'] ?? '');
        if ($faturamento === '' || $faturamento === $entrega) {
            return null;
        }
        return 'UF ' . $faturamento . ' da transportadora é diferente da UF ' . $entrega . ' do cliente, favor verificar.';
    }

    /**
     * O cabeçalho que o legado copia do orçamento (VEN001.php:2185), T005 => expressão sobre
     * T003/T003A. NF-e, comissão e expedição leem estas colunas do pedido. O que vem do cliente
     * (D024/D020) vai como valor, lido antes: o gatilho da T005 grava na D024.
     */
    private const COPIA_CABECALHO = array(
        'T005_D013_Id' => 'T003_D013_Id',
        'T005_D024_Id' => 'T003_D024_Id',
        'T005_D021_Id' => 'T003_D021_Id',
        'T005_C004_Id' => 'T003_C004_Id',
        'T005_D006_Id' => 'T003_D006_Id',
        'T005_C007_Id' => 'T003_C007_Id',
        'T005_C007_Id_Vendedor_Interno' => 'T003_C007_Id_Vendedor_Interno',
        'T005_C007_Id_Vendedor_Externo' => 'T003_C007_Id_Vendedor_Externo',
        'T005_Ordem_Compra' => 'T003_Ordem_Compra',
        'T005_Observacao' => 'T003_Observacao',
        'T005_Observacao_Comercial' => 'T003_Observacao_Comercial',
        'T005_Observacao_Nota_Fiscal' => "''",
        // Orçamento sem tipo de documento (os da tela nova até o PR 40) vira NFe, o padrão do
        // ven001 (form.php:306): sem ele o retornaProximaNF do VEN012 para no PHP 8.
        'T005_Flag_ACP' => "IF(IFNULL(T003_Flag_Acp, '') IN ('', '0'), '6', T003_Flag_Acp)",
        'T005_Data_Emissao' => 'CURDATE()',
        'T005_Hora_Emissao' => 'CURTIME()',
        'T005_Flag_Situacao' => "'1'",
        'T005_D022_Id' => 'T003_D022_Id',
        'T005_Nome_Transportadora' => 'T003_Nome_Transportadora',
        'T005_Observacao_Pagamento' => 'T003_Observacao_Pagamento',
        'T005_Pgto_Parcelas' => 'T003_Pgto_Parcelas',
        'T005_Pgto_Primeiro_Vcto_Tipo' => 'T003_Pgto_Primeiro_Vcto_Tipo',
        'T005_Pgto_Primeiro_Vcto_Valor' => 'T003_Pgto_Primeiro_Vcto_Valor',
        'T005_Pgto_Dias_Vcto_Tipo' => 'T003_Pgto_Dias_Vcto_Tipo',
        'T005_Pgto_Dias_Vcto_Valor' => 'T003_Pgto_Dias_Vcto_Valor',
        'T005_Pgto_Portador' => 'T003_Pgto_Portador',
        'T005_Pgto_Data' => 'T003_Pgto_Data',
        'T005_Pgto_C007_Id' => 'T003_Pgto_C007_Id',
        'T005_D116_Id' => 'T003_D116_Id',
        'T005_Liberou_Alcada_C007_Id' => 'T003_Liberou_Alcada_C007_Id',
        'T005_Liberou_Alcada_Data' => 'T003_Liberou_Alcada_Data',
        'T005_Liberou_Alcada_IPV' => 'T003_Liberou_Alcada_IPV',
        'T005_Liberou_Alcada_Valor_Total' => 'T003_Liberou_Alcada_Valor_Total',
        'T005_Liberou_Alcada_Prazo_Medio' => 'T003_Liberou_Alcada_Prazo_Medio',
        'T005_Liberou_Alcada_Desconto' => 'T003_Liberou_Alcada_Desconto',
        'T005_ST_ICMS_Interno' => 'T003_ST_ICMS_Interno',
        'T005_ICMS_Inter_Estadual' => 'T003_ICMS_Inter_Estadual',
        'T005_Flag_Frete' => 'T003_Flag_Frete',
        'T005_Flag_Lista_Preco' => 'T003_Flag_Lista_Preco',
        'T005_Valor_Frete' => 'T003_Valor_Frete',
        'T005_Valor_Frete_Calculado' => 'T003_Valor_Frete_Calculado',
        'T005_Flag_Expedicao' => 'T003_Flag_Expedicao',
        'T005_Percentual_Comissao' => 'T003_Percentual_Comissao',
        'T005_Valor_Total_Comissao' => 'T003_Valor_Total_Comissao',
        'T005_Percentual_Comissao_Representante' => 'T003_Percentual_Comissao_Representante',
        'T005_Valor_Comissao_Representante' => 'T003_Valor_Comissao_Representante',
        'T005_Percentual_Comissao_Externo' => 'T003_Percentual_Comissao_Externo',
        'T005_Valor_Total_Comissao_Externo' => 'T003_Valor_Total_Comissao_Externo',
        'T005_Percentual_Comissao_Usuario' => 'T003_Percentual_Comissao_Usuario',
        'T005_Valor_Total_Comissao_Usuario' => 'T003_Valor_Total_Comissao_Usuario',
        'T005_Percentual_Comissao_Manual' => 'T003_Percentual_Comissao_Manual',
        'T005_Valor_Desconto' => 'T003_Valor_Desconto',
        'T005_Valor_Desconto_Manual' => 'T003_Valor_Desconto_Manual',
        'T005_Flag_Almoxarifado' => "'N'",
        'T005_Total_Cubagem' => 'T003_Total_Cubagem',
        'T005_Flag_Destino_Produto' => 'T003_Flag_Destino_Produto',
        'T005_D036_Id' => 'T003_D036_Id',
        'T005_D148_Id_Entrega' => 'T003_D148_Id_Entrega',
        'T005_D148_Id_Cobranca' => 'T003_D148_Id_Cobranca',
        // VEN001.php:2176: orçamento sem parcela gravada (T089) vale 1, porque a parcela do pedido passa por análise.
        'T005_Flag_Status_Liberacao' => "IF(EXISTS(SELECT 1 FROM T089 WHERE T089_T003_Id = T003_Id), T003_Flag_Status_Liberacao, '1')",
        'T005_Cliente_Area' => 'T003_Cliente_Area',
        'T005_Casas_Decimais_Preco' => 'T003_Casas_Decimais_Preco',
        'T005_Data_Entrega' => 'T003A_Data_Entrega',
        'T005_C004_Id_Estoque' => 'T003_C004_Id_Estoque',
        'T005_Valor_Despesas_Acessorias' => 'T003_Valor_Despesas_Acessorias',
        'T005_D027_Id' => 'T003_D027_Id',
        'T005_Flag_Frete_Primeira_Parcela' => 'T003_Flag_Frete_Primeira_Parcela',
        'T005_Flag_ST_Primeira_Parcela' => 'T003_Flag_ST_Primeira_Parcela',
        'T005_T134_Id' => 'T003_T134_Id',
        'T005_Flag_IPI_Primeira_Parcela' => 'T003_Flag_IPI_Primeira_Parcela',
        'T005_Pgto_Primeiro_Vcto_Valor_Data' => 'T003_Pgto_Primeiro_Vcto_Valor_Data',
        'T005_Validade_Proposta' => 'T003_Validade_Proposta',
        'T005_Valor_Total' => 'T003_Valor_Total',
        'T005_Valor_Total_Produtos' => 'T003_Valor_Total_Produtos',
        'T005_Valor_Total_Produtos_Sem_Desconto' => 'T003_Valor_Total_Produtos_Sem_Desconto',
    );

    /** Os totais da reforma e o frete do cabeçalho estendido (VEN001.php:2345), T005A => T003A. */
    private const COPIA_CABECALHO_A = array(
        'Flag_Ratear_Frete_Custo' => "'N'", 'Liberou_Alcada_Frete' => '0', 'Flag_Conversao_Unidade' => "'N'",
        'D148_Id_Redespacho' => null, 'Valor_Total_Base_CBS_IBS' => '0', 'Valor_Total_CBS' => '0',
        'Valor_Total_IBS_Municipal' => '0', 'Valor_Total_IBS_UF' => '0', 'Valor_Total_IBS' => '0',
        'Valor_Total_Diferimento_CBS' => '0', 'Valor_Total_Diferimento_IBS_UF' => '0',
        'Valor_Total_Diferimento_IBS_Municipal' => '0', 'Valor_Total_Reforma' => '0',
        // O total RT como valor comercial e os totais do Simples (VEN001.php:2389).
        'Flag_Usar_Total_Reforma' => "'N'", 'Valor_Total_IBS_SN' => '0', 'Valor_Total_CBS_SN' => '0',
    );

    /**
     * O pedido nasce do orçamento no próprio banco (INSERT … SELECT): o modo estrito não vê texto
     * vazio em coluna numérica e o que o orçamento não tem fica no padrão da coluna.
     *
     * @param array<string, mixed> $cabecalho
     */
    private static function insertPedido(Contexto $contexto, array $cabecalho, string $orcamento): string
    {
        $colunas = array(
            'T005_T003_Id' => 'T003_Id',
            // VEN001.php:2274. Flag_Status 0 é Pendente; o nome gravado é o que a lista lê.
            'T005_Flag_Status' => "'0'",
            'T005_Nome_Status' => "'Pendente'",
            // T005_Prazo_Entrega é DATE e o do orçamento é texto livre: data válida passa, o resto vira NULL.
            'T005_Prazo_Entrega' => Cabecalho::dataDoPedido((string) ($cabecalho['T003_Prazo_Entrega'] ?? '')) ?? 'NULL',
            'T005_Flag_Totalizar_Peso' => $contexto->configuracao('totalizarPesoVenda') === 'S' ? "'S'" : "'N'",
            // NOT NULL sem padrão: o legado conta com o modo não estrito, que grava 0.
            'T005_C007_Id_Embalagem' => '0',
            'T005_Flag_Revenda_Consumidor' => Apoio::texto((string) ($cabecalho['D024_Flag_Revenda_Consumidor'] ?? '')),
            'T005_D022_Id_Default' => self::numero($cabecalho['D020_D022_Id'] ?? ''),
        ) + self::COPIA_CABECALHO;
        return 'INSERT INTO T005 (' . implode(', ', array_keys($colunas)) . ') SELECT ' . implode(', ', array_values($colunas))
            . ' FROM T003 LEFT JOIN T003A ON T003A_T003_Id = T003_Id'
            . ' WHERE T003_Id = ' . $orcamento . ' AND T003_C004_Id = ' . (int) $contexto->empresa;
    }

    private static function insertCabecalhoA(string $pedido, string $orcamento): string
    {
        $colunas = array('T005A_T005_Id');
        $valores = array($pedido);
        foreach (self::COPIA_CABECALHO_A as $sufixo => $vazio) {
            $colunas[] = 'T005A_' . $sufixo;
            $valores[] = $vazio === null ? 'T003A_' . $sufixo : 'IFNULL(T003A_' . $sufixo . ', ' . $vazio . ')';
        }
        return 'INSERT INTO T005A (' . implode(', ', $colunas) . ') SELECT ' . implode(', ', $valores)
            . ' FROM T003 LEFT JOIN T003A ON T003A_T003_Id = T003_Id WHERE T003_Id = ' . $orcamento;
    }

    /**
     * As colunas do item que o legado copia do orçamento (VEN001.php:2788), T006 => expressão
     * sobre T004/D005. O estoque e a OC do produto vão como valor, lidos antes: o gatilho da T006
     * grava na D009, que não pode estar no mesmo INSERT. Copiar coluna a coluna no próprio banco evita o texto vazio em coluna
     * numérica (modo estrito) e leva o que a alçada, as alíquotas e a NF-e leem do pedido.
     */
    private const COPIA_ITEM = array(
        'T006_Codigo_Substituto' => 'T004_Codigo_Substituto',
        'T006_D037_Id' => 'T004_D037_Id',
        'T006_D005_Id' => 'T004_D005_Id',
        'T006_D006_Id' => 'T004_D006_Id',
        'T006_Classificacao_Fiscal' => 'D005_Classificacao_Fiscal',
        'T006_D009_Id' => 'T004_D009_Id',
        'T006_Codigo_Produto' => 'T004_Codigo_Produto',
        'T006_Marca' => 'T004_Marca',
        'T006_Descricao_Produto' => 'T004_Descricao_Produto',
        'T006_Quantidade' => 'T004_Quantidade_Confirmada',
        'T006_Valor_Preco_Bruto' => 'T004_Valor_Preco_Bruto',
        'T006_Valor_Custo_Unitario' => 'T004_Valor_Custo_Unitario',
        'T006_Valor_Preco_Unitario' => 'T004_Valor_Preco_Unitario',
        'T006_Valor_Preco_Sem_Desconto_Unitario' => 'T004_Valor_Preco_Unitario',
        'T006_Valor_Preco_Original_Bruto' => 'T004_Valor_Preco_Original_Bruto',
        'T006_Percentual_Desconto_Bruto' => 'T004_Percentual_Desconto_Bruto',
        'T006_IPV' => 'T004_IPV',
        'T006_Numero_Pedido_Compra' => 'T004_Numero_Pedido_Compra',
        'T006_Item_Pedido_Compra' => 'T004_Item_Pedido_Compra',
        'T006_Aliquota_IPI' => 'T004_Aliquota_IPI',
        'T006_Aliquota_ICMS' => 'T004_Aliquota_ICMS',
        'T006_Percentual_Reducao_ICMS' => 'T004_Percentual_Reducao_ICMS',
        'T006_Percentual_Reducao_ICMS_ST' => 'T004_Percentual_Reducao_ICMS_ST',
        'T006_ST_VA' => 'T004_ST_VA',
        'T006_Flag_ST' => 'T004_Flag_ST',
        'T006_Flag_Situacao_Tributaria' => 'T004_Flag_Situacao_Tributaria',
        'T006_ICMS_Inter_Estadual' => 'T004_ICMS_Inter_Estadual',
        'T006_ST_ICMS_Interno' => 'T004_ST_ICMS_Interno',
        'T006_Flag_Isento_PIS' => 'T004_Flag_Isento_PIS',
        'T006_Aliquota_PIS' => 'T004_Aliquota_PIS',
        'T006_Situacao_Tributaria_PIS' => 'T004_Situacao_Tributaria_PIS',
        'T006_Flag_Isento_COFINS' => 'T004_Flag_Isento_COFINS',
        'T006_Aliquota_COFINS' => 'T004_Aliquota_COFINS',
        'T006_Flag_Preco_Especial' => 'T004_Flag_Preco_Especial',
        'T006_Situacao_Tributaria_COFINS' => 'T004_Situacao_Tributaria_COFINS',
        'T006_Situacao_Tributaria_IPI' => 'T004_Situacao_Tributaria_IPI',
        'T006_D059_Id' => 'T004_D059_Id',
        // VEN001.php:2786: sem preço original, vale o preço sem desconto.
        'T006_Valor_Preco_Original' => 'IF(T004_Valor_Preco_Original > 0, T004_Valor_Preco_Original, T004_Valor_Preco_Sem_Desconto_Unitario)',
        'T006_Percentual_Desconto' => 'T004_Percentual_Desconto',
        'T006_Liberou_Alcada_Saldo_Futuro' => 'T004_Liberou_Alcada_Saldo_Futuro',
        'T006_T075_Id' => 'T004_T075_Id',
        'T006_T206_Id' => 'T004_T206_Id',
        'T006_Cubagem_Unitaria' => 'T004_Cubagem_Unitaria',
        'T006_Total_Cubagem' => 'T004_Total_Cubagem',
        'T006_Flag_Pre_Cadastro' => 'T004_Flag_Pre_Cadastro',
        'T006_Demonstrativo_Preco' => 'T004_Demonstrativo_Preco',
        'T006_Demonstrativo_Preco_Tabela' => 'T004_Demonstrativo_Preco_Tabela',
        'T006_Demonstrativo_Preco_Transferencia' => 'T004_Demonstrativo_Preco_Transferencia',
        'T006_Demonstrativo_Preco_Cotacao' => 'T004_Demonstrativo_Preco_Cotacao',
        'T006_Valor_Preco_Compra' => 'T004_Valor_Preco_Compra',
        'T006_Valor_Preco_Tabela' => 'T004_Valor_Preco_Tabela',
        'T006_Valor_Preco_Transferencia' => 'T004_Valor_Preco_Transferencia',
        'T006_Valor_Custo_Transferencia' => 'T004_Valor_Custo_Transferencia',
        'T006_Flag_Origem_Produto_Transferencia' => 'T004_Flag_Origem_Produto_Transferencia',
        'T006_Valor_Preco_Cotacao' => 'T004_Valor_Preco_Cotacao',
        'T006_T001_Id' => 'T004_T001_Id',
        'T006_Flag_Destino_Produto' => 'T004_Flag_Destino_Produto',
        'T006_Flag_Origem_Produto' => 'T004_Flag_Origem_Produto',
        'T006_Observacao_Entrega' => 'T004_Observacao_Entrega',
        'T006_Observacao' => 'T004_Observacao',
        'T006_Observacao_Compra' => 'T004_Observacao_Compra',
        'T006_D006_Id_Info' => 'T004_D006_Id_Info',
        'T006_D005_Id_Info' => 'T004_D005_Id_Info',
        'T006_T219_Id' => 'T004_T219_Id',
        'T006_Valor_ICMS_Desonerado' => 'T004_Valor_ICMS_Desonerado',
        'T006_Motivo_Desoneracao_ICMS' => 'T004_Motivo_Desoneracao_ICMS',
        'T006_Demonstrativo_Custo_Tabela' => 'T004_Demonstrativo_Custo_Tabela',
        'T006_Demonstrativo_Preco_Venda' => 'T004_Demonstrativo_Preco_Venda',
        'T006_Aliquota_IRPJ' => 'T004_Aliquota_IRPJ',
        'T006_Aliquota_CSLL' => 'T004_Aliquota_CSLL',
        'T006_Flag_Isento_IRPJ' => 'T004_Flag_Isento_IRPJ',
        'T006_Flag_Isento_CSLL' => 'T004_Flag_Isento_CSLL',
        'T006_Flag_Transferencia' => 'T004_Flag_Transferencia',
        'T006_C004_Id_Transferencia' => 'T004_C004_Id_Transferencia',
        'T006_UF_ICMS_Substituicao_Devido' => 'T004_UF_ICMS_Substituicao_Devido',
        'T006_Percentual_Base_Operacao_Propria' => 'T004_Percentual_Base_Operacao_Propria',
        'T006_Percentual_Trib_Federal' => 'T004_Percentual_Trib_Federal',
        'T006_Percentual_Trib_Estadual' => 'T004_Percentual_Trib_Estadual',
        'T006_Percentual_Trib_Municipal' => 'T004_Percentual_Trib_Municipal',
        'T006_Aliquota_ICMS_Credito' => 'T004_Aliquota_ICMS_Credito',
        'T006_Valor_ICMS_Credito' => 'T004_Valor_ICMS_Credito',
        'T006_Preco_Pauta_ST' => 'T004_Preco_Pauta_ST',
        'T006_Modalidade_ICMS_Substituicao' => 'T004_Modalidade_ICMS_Substituicao',
        'T006_Modalidade_ICMS' => 'T004_Modalidade_ICMS',
        'T006_Codigo_Local' => 'T004_Codigo_Local',
        'T006_T066_Id' => 'T004A_T066_Id',
    );

    /** Os dados complementares do item (VEN001.php:3000), T006A => T004A. */
    private const COPIA_COMPLEMENTO = array(
        'Percentual_Reducao_PIS', 'Percentual_Reducao_COFINS', 'Quantidade_Conversao',
        'Preco_Unitario_Comercial', 'D184_Id', 'Percentual_FCP', 'Valor_Base_FCP', 'Valor_FCP',
        'Valor_Base_FCP_ST', 'Valor_FCP_ST', 'Valor_Base_FCP_Dest', 'Valor_FCP_Partilha',
        'Percentual_Desconto_CFOP', 'Situacao_Tributaria_CBS_IBS', 'Classificacao_Tributaria_CBS_IBS',
        'Situacao_Tributaria_CBS_IBS_Regular', 'Classificacao_Tributaria_CBS_IBS_Regular',
        'Aliquota_CBS', 'Percentual_Reducao_CBS', 'Aliquota_CBS_Efetiva', 'Valor_CBS',
        'Percentual_Diferimento_CBS', 'Valor_Diferimento_CBS', 'Aliquota_CBS_Regular',
        'Percentual_Reducao_CBS_Regular', 'Aliquota_CBS_Efetiva_Regular', 'Valor_CBS_Regular',
        'Aliquota_IBS_Municipal', 'Percentual_Reducao_IBS_Municipal', 'Aliquota_IBS_Municipal_Efetiva',
        'Valor_IBS_Municipal', 'Percentual_Diferimento_IBS_Municipal', 'Valor_Diferimento_IBS_Municipal',
        'Aliquota_IBS_Municipal_Regular', 'Percentual_Reducao_IBS_Municipal_Regular',
        'Aliquota_IBS_Municipal_Efetiva_Regular', 'Valor_IBS_Municipal_Regular', 'Aliquota_IBS_UF',
        'Percentual_Reducao_IBS_UF', 'Aliquota_IBS_UF_Efetiva', 'Valor_IBS_UF',
        'Percentual_Diferimento_IBS_UF', 'Valor_Diferimento_IBS_UF', 'Aliquota_IBS_UF_Regular',
        'Percentual_Reducao_IBS_UF_Regular', 'Aliquota_IBS_UF_Efetiva_Regular', 'Valor_IBS_UF_Regular',
        'Valor_Base_CBS_IBS', 'Valor_Total_Reforma', 'Valor_IBS',
        // Simples Nacional, NT 2026.005 (VEN001.php:3042).
        'Codigo_Atividade_SN', 'Aliquota_IBS_SN', 'Valor_IBS_SN', 'Aliquota_CBS_SN', 'Valor_CBS_SN',
    );

    /**
     * O item do orçamento vira item do pedido como no VEN001::gerarPedido: T006 com as colunas da
     * COPIA_ITEM, T006A com as da T004A, a requisição e a cotação apontando para o item novo.
     *
     * @param array<string, mixed> $item
     * @return list<string>
     */
    private static function insertItem(array $item, string $pedido, int $numero, int $empresa): array
    {
        $t004 = self::numero($item['T004_Id'] ?? '');
        $colunas = array('T006_T005_Id', 'T006_T004_Id', 'T006_Item', 'T006_C004_Id', 'T006_Flag_Status');
        $valores = array($pedido, 'T004_Id', (string) $numero, (string) $empresa, "''");
        $colunas[] = 'T006_Quantidade_Estoque';
        $valores[] = self::numero($item['D009_Quantidade_Estoque_Liquido'] ?? '0');
        $colunas[] = 'T006_Quantidade_OC';
        $valores[] = self::numero($item['D009_Quantidade_OC'] ?? '0');
        foreach (self::COPIA_ITEM as $coluna => $expressao) {
            $colunas[] = $coluna;
            $valores[] = $expressao;
        }
        $complemento = array('T006A_T006_Id', 'T006A_Data_Hora_Insercao', 'T006A_Quantidade_Comercial');
        $deOnde = array('T006_Id', 'NOW()', 'IFNULL(T004A_Quantidade_Comercial_Confirmada, 0)');
        foreach (self::COPIA_COMPLEMENTO as $sufixo) {
            $complemento[] = 'T006A_' . $sufixo;
            // Sem T004A (item antigo) as colunas obrigatórias recebem o vazio do legado.
            $texto = str_starts_with($sufixo, 'Situacao') || str_starts_with($sufixo, 'Classificacao');
            $deOnde[] = 'IFNULL(T004A_' . $sufixo . ', ' . ($texto ? "''" : '0') . ')';
        }
        $doItem = ' WHERE T006_T005_Id = ' . $pedido . ' AND T006_T004_Id = ' . $t004;
        return array(
            'INSERT INTO T006 (' . implode(', ', $colunas) . ') SELECT ' . implode(', ', $valores)
                . ' FROM T004 LEFT JOIN T004A ON T004A_T004_Id = T004_Id'
                . ' LEFT JOIN D005 ON D005_Id = T004_D005_Id'
                . ' WHERE T004_Id = ' . $t004,
            'INSERT INTO T006A (' . implode(', ', $complemento) . ') SELECT ' . implode(', ', $deOnde)
                . ' FROM T006 LEFT JOIN T004A ON T004A_T004_Id = T006_T004_Id' . $doItem,
            'UPDATE T189 SET T189_T006_Id = (SELECT T006_Id FROM T006' . $doItem . "), T189_Flag_Status = 'N' WHERE T189_T004_Id = " . $t004,
            'UPDATE T219 SET T219_T006_Id = (SELECT T006_Id FROM T006' . $doItem . ') WHERE T219_T004_Id = ' . $t004,
            "UPDATE T004 SET T004_Flag_Comprar = 'N' WHERE T004_Id = " . $t004,
        );
    }

    /**
     * Com o total igual, portador, valor e prazo do orçamento voltam (o trecho comentado em
     * VEN001.php:2391). Com o total diferente — só o cupom chega aqui — a condição refaz os valores.
     *
     * @param array<string, mixed> $cabecalho
     * @param list<array<string, mixed>> $parcelas
     * @return list<string>
     */
    private static function insertParcelas(Contexto $contexto, array $cabecalho, array $parcelas, string $pedido): array
    {
        if ($parcelas === array()) {
            return array();
        }
        $soma = 0.0;
        foreach ($parcelas as $parcela) {
            $soma += (float) ($parcela['T089_Valor_Parcela'] ?? 0);
        }
        $total = (float) ($cabecalho['T003_Valor_Total'] ?? 0);
        $iguais = number_format($soma, 2, '.', '') === number_format($total, 2, '.', '');
        if ($iguais) {
            $sql = array();
            foreach ($parcelas as $parcela) {
                $portador = Apoio::id((string) ($parcela['T089_D027_Id'] ?? ''));
                $sql[] = 'INSERT INTO T090 (T090_T005_Id, T090_D027_Id, T090_Numero_Parcela, T090_Prazos_Dias, T090_Data_Vencimento, T090_Valor_Parcela) VALUES ('
                    . $pedido . ', ' . ($portador === '' ? 'NULL' : $portador) . ', '
                    . self::numero($parcela['T089_Numero_Parcela'] ?? '1') . ', '
                    . Apoio::texto((string) ($parcela['T089_Prazos_Dias'] ?? '')) . ', '
                    . Apoio::texto((string) ($parcela['T089_Data_Vencimento'] ?? '')) . ', '
                    . self::numero($parcela['T089_Valor_Parcela'] ?? '0') . ')';
            }
            return $sql;
        }
        $prazos = array();
        foreach ($parcelas as $parcela) {
            $prazo = trim((string) ($parcela['T089_Prazos_Dias'] ?? ''));
            if ($prazo !== '') {
                $prazos[] = $prazo;
            }
        }
        $emissao = substr((string) ($cabecalho['T003_Data_Emissao'] ?? ''), 0, 10);
        if ($emissao === '') {
            $emissao = date('Y-m-d');
        }
        $portador = Apoio::id((string) ($cabecalho['T003_D027_Id'] ?? ''));
        $geradas = Parcelas::aplicar($contexto, 'T090', 'T090_T005_Id', $pedido, implode('/', $prazos), $emissao, $total, $portador);
        if (is_string($geradas)) {
            return array();
        }
        return array_values(array_filter($geradas, static fn (string $sql): bool => !str_starts_with($sql, 'DELETE')));
    }

    /** @param array<string, mixed> $anexo */
    private static function insertAnexo(array $anexo, string $pedido): string
    {
        // VEN001.php:2420. O arquivo copiado é o nome gravado no orçamento.
        return 'INSERT INTO T167 (T167_T005_Id, T167_C007_Id, T167_Nome_Arquivo, T167_Descricao, T167_Data_Hora_Upload) VALUES ('
            . $pedido . ', ' . self::numero($anexo['T188_C007_Id'] ?? '0') . ', '
            . Apoio::texto((string) ($anexo['T188_Nome_Arquivo'] ?? '')) . ', '
            . Apoio::texto((string) ($anexo['T188_Descricao'] ?? '')) . ', '
            . Apoio::texto((string) ($anexo['T188_Data_Hora_Upload'] ?? '')) . ')';
    }

    /** Id vazio grava NULL. O zero numérico do cabeçalho não serve para transportadora, tipo e portador. */
    private static function idOuNulo(mixed $valor): string
    {
        $id = Apoio::id(trim((string) $valor));
        return $id === '' ? 'NULL' : $id;
    }

    private static function numero(mixed $valor): string
    {
        $texto = trim((string) $valor);
        if ($texto === '' || !is_numeric($texto)) {
            return '0';
        }
        return $texto;
    }
}
