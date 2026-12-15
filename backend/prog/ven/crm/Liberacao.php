<?php

namespace Fx\Prog\Ven\Crm;

use Fx\Framework\Contexto;

/**
 * Liberar para Expedição, nativo: o caminho do botão Faturar do ven002 (content.php:606-750) sem a
 * ponte. Confere os dados do pedido (VEN002::verificaDadosPedido, 7910), a forma de pagamento e a
 * alçada (AlcadaDaSessao), pergunta, e então faz o VEN002::faturarPedido (2256): as validações, a
 * análise de crédito (verificaCreditoLiberado, 6964) e o status. Liberado, o pedido vai direto à
 * Separação (Separacao, sem a etapa Imprimir); com restrição de crédito, ao Financeiro (6).
 *
 * Respostas do comando `liberar`:
 *  - ok: liberado (ou enviado à análise de crédito; `status` diz qual);
 *  - erros.alcada: fora da alçada, com o motivo: quem chama oferece Pedir aprovação (`pedirAnalise`);
 *  - confirmar: tudo certo; quem chama pergunta e manda de novo com confirmado=S;
 *  - geral: o que impede.
 *
 * Fica de fora (recusado com aviso): item com estoque de outra empresa (pedido de transporte e
 * pedido para a matriz). O modelo de expedição 2 só pesa na análise de crédito (sempre pede a
 * segunda análise); a Fixar usa o 1. O validador de NF-e do legado (validarNFEFaturarPedido) só
 * avisava e não roda.
 */
final class Liberacao
{
    public const NAO_LIBERAVEL = 'Este pedido já foi liberado para a expedição ou está cancelado.';
    public const EM_ANALISE = 'Este pedido aguarda a análise comercial.';
    public const OUTRA_EMPRESA = 'Este pedido tem item com estoque de outra empresa. Libere pelo pedido no sistema antigo.';
    public const ANALISE_PEDIDA = 'Pedido enviado para a análise comercial.';
    public const CREDITO = 'O cliente tem restrições de crédito: o pedido foi enviado para a análise de crédito.';
    /** Status em que o pedido ainda não foi liberado (VEN002.php:2296). */
    public const LIBERAVEIS = array('', '0', '9', '14', '15', '22', '26');

    public static function liberar(Contexto $contexto, array $dados): array
    {
        $banco = $contexto->banco;
        if ($banco === null || $contexto->empresa <= 0 || $contexto->usuario <= 0) {
            return Apoio::geral(Apoio::FALHA);
        }
        // A C029 299 tira o Liberar de quem a tem (Documentos::liberar).
        if ($contexto->pode(299)) {
            return Apoio::geral(Documentos::SEM_PERMISSAO_LIBERAR);
        }
        $chave = Apoio::id($dados['chave'] ?? '');
        $pedido = $chave === '' ? null : self::pedido($contexto, $chave);
        if ($pedido === null) {
            return Apoio::geral(Apoio::NAO_ACHADO);
        }
        if (is_string($pedido)) {
            return Apoio::geral($pedido);
        }
        $situacao = trim((string) ($pedido['T005_Flag_Status'] ?? ''));
        if ($situacao === '13') {
            return Apoio::geral(self::EM_ANALISE);
        }
        if (!in_array($situacao, self::LIBERAVEIS, true)) {
            return Apoio::geral(self::NAO_LIBERAVEL);
        }

        $falha = self::conferirDados($contexto, $chave, $pedido);
        if ($falha !== null) {
            return Apoio::geral($falha);
        }
        $alcada = AlcadaDaSessao::conferir($contexto, 'pedido', $chave);
        if (is_string($alcada)) {
            return Apoio::geral($alcada);
        }
        if ($alcada['fora']) {
            $motivo = implode("\n", $alcada['motivos']);
            return Apoio::erros(array('alcada' => 'A liberação deste pedido exige maior alçada.' . ($motivo === '' ? '' : "\n\n" . $motivo)));
        }
        $falha = self::conferirFaturamento($contexto, $chave, $pedido);
        if ($falha !== null) {
            return Apoio::geral($falha);
        }
        if (($dados['confirmado'] ?? '') !== 'S') {
            return array('ok' => false, 'confirmar' => 'Liberar o pedido ' . $chave . ' para a expedição?');
        }
        return self::efetivar($contexto, $chave, $pedido);
    }

    /** Fora da alçada: o pedido vai para a Análise de Pedido (VEN002::enviarParaAnalise). */
    public static function pedirAnalise(Contexto $contexto, array $dados): array
    {
        $banco = $contexto->banco;
        if ($banco === null || $contexto->empresa <= 0 || $contexto->usuario <= 0) {
            return Apoio::geral(Apoio::FALHA);
        }
        $chave = Apoio::id($dados['chave'] ?? '');
        $linhas = $chave === '' ? array() : $banco->consultar(
            'SELECT T005_Flag_Status, T005_Flag_Status_Liberacao, T005_Motivo_Pedido_Liberacao FROM T005 WHERE T005_Id = ? AND T005_C004_Id = ?',
            array($chave, $contexto->empresa)
        );
        if ($linhas === false) {
            return Apoio::geral(Apoio::FALHA);
        }
        if (!isset($linhas[0])) {
            return Apoio::geral(Apoio::NAO_ACHADO);
        }
        if (!in_array(trim((string) $linhas[0]['T005_Flag_Status']), self::LIBERAVEIS, true) || trim((string) $linhas[0]['T005_Flag_Status_Liberacao']) !== '4') {
            return Apoio::geral('Este pedido não está fora da alçada. Atualize a tela.');
        }
        $motivo = Documentos::motivo((string) ($linhas[0]['T005_Motivo_Pedido_Liberacao'] ?? ''));
        $motivo = trim(preg_replace('/^Motivo caiu[^\n]*\n?/u', '', $motivo) ?? $motivo);
        $passos = array(
            array("UPDATE T005 SET T005_Flag_Status_Liberacao = '1', T005_Flag_Status = '13', T005_Nome_Status = T005_Status_Pedido('13', 1) WHERE T005_Id = ?", array($chave)),
            array("INSERT INTO T178 (T178_T005_Id, T178_C007_Id, T178_Data, T178_Descricao, T178_Observacao) VALUES (?, ?, CURRENT_TIMESTAMP(), ?, '')",
                array($chave, $contexto->usuario, Apoio::cabido('Pediu aprovação' . ($motivo === '' ? '' : ': ' . str_replace("\n", ' ', $motivo)), 1000))),
        );
        if (!self::gravar($contexto, $passos)) {
            return Apoio::geral(Apoio::FALHA);
        }
        return array('ok' => true, 'chave' => $chave, 'status' => '13');
    }

    /** @return array<string, mixed>|string|null */
    private static function pedido(Contexto $contexto, string $chave): array|string|null
    {
        $linhas = $contexto->banco->consultar(
            'SELECT T005_Id, T005_Flag_Status, T005_Flag_Frete, T005_Valor_Frete, T005_Valor_Total, T005_Valor_Total_Produtos,'
            . ' T005_D024_Id, T005_D027_Id, T005_D022_Id, T005_Data_Entrega, T005_Data_Emissao, T005_Ordem_Compra, T005_Flag_ACP,'
            . ' T005_D148_Id_Entrega, T005_D148_Id_Cobranca, T005_Liberou_Credito_Valor_Total, T005_Liberou_Credito_Desconto,'
            . ' T005_Liberou_Credito_Prazo_Medio, T005_Liberou_D024_Id, T005A_Liberou_Credito_Portador,'
            . ' (T005_Valor_Total_IPI + T005_Valor_Total_ICMS + T005_Valor_ICMS_Substituicao_Retencao) AS Tributos,'
            . ' D006_Flag_Gera_Contas, D024_D030_Id, D024_Flag_Permite_ACP, Entrega.D148_D030_Id AS PaisEntrega, Cobranca.D148_D030_Id AS PaisCobranca,'
            . ' (SELECT ROUND(SUM(T006_Valor_Total_Frete), 2) FROM T006 WHERE T006_T005_Id = T005_Id) AS FreteProdutos'
            . ' FROM T005'
            . ' LEFT JOIN T005A ON T005A_T005_Id = T005_Id'
            . ' LEFT JOIN D006 ON D006_Id = T005_D006_Id'
            . ' LEFT JOIN D024 ON D024_Id = T005_D024_Id'
            . ' LEFT JOIN D148 AS Entrega ON Entrega.D148_Id = T005_D148_Id_Entrega'
            . ' LEFT JOIN D148 AS Cobranca ON Cobranca.D148_Id = T005_D148_Id_Cobranca'
            . ' WHERE T005_Id = ? AND T005_C004_Id = ?',
            array($chave, $contexto->empresa)
        );
        if ($linhas === false) {
            return Apoio::FALHA;
        }
        return $linhas[0] ?? null;
    }

    /**
     * O que o ven002 confere antes da alçada (form_func-ajax.php:1524-1580): CFOP, NCM e origem dos
     * itens, Num. OC e código do cliente quando obrigatórios, o frete rateado e a forma de pagamento.
     */
    private static function conferirDados(Contexto $contexto, string $chave, array $pedido): ?string
    {
        $banco = $contexto->banco;
        $itens = $banco->consultar(
            'SELECT T006_Codigo_Produto, IFNULL(T006_D006_Id, 0) AS Cfop, IFNULL(T006_D005_Id, 0) AS Ncm, T006_Flag_Origem_Produto,'
            . ' T006_Numero_Pedido_Compra, T006_Item_Pedido_Compra, T006_Codigo_Substituto, D006_Flag_Devolucao, D006_Flag_Venda_Compra_Outros'
            . ' FROM T006 LEFT JOIN D006 ON D006_Id = T006_D006_Id WHERE T006_T005_Id = ?',
            array($chave)
        );
        if ($itens === false) {
            return Apoio::FALHA;
        }
        $erros = array();
        $exigeOc = $contexto->configuracao('obrigatorioNumOCItemOC') === 'S';
        $exigeCodigo = $contexto->configuracao('obrigatorioCodSubstitutoFaturamento') === 'S';
        $semOc = false;
        $semCodigo = false;
        foreach ($itens as $item) {
            $codigo = (string) ($item['T006_Codigo_Produto'] ?? '');
            $faltas = array();
            if ((int) $item['Cfop'] <= 0) {
                $faltas[] = 'a CFOP em branco';
            }
            if ((int) $item['Ncm'] <= 0) {
                $faltas[] = 'a NCM em branco';
            }
            $origem = (string) ($item['T006_Flag_Origem_Produto'] ?? '');
            if (!preg_match('/^[0-8]$/', $origem)) {
                $faltas[] = 'a origem da mercadoria inválida (válidas: 0 a 8)';
            }
            if ($faltas !== array()) {
                $erros[] = $codigo . ' está com ' . implode(', ', $faltas) . '.';
            }
            $venda = ($item['D006_Flag_Devolucao'] ?? '') !== 'S' && ($item['D006_Flag_Venda_Compra_Outros'] ?? '') === 'V';
            if ($exigeOc && $venda && (trim((string) $item['T006_Numero_Pedido_Compra']) === '' || trim((string) $item['T006_Item_Pedido_Compra']) === '')) {
                $semOc = true;
            }
            if ($exigeCodigo && trim((string) ($item['T006_Codigo_Substituto'] ?? '')) === '') {
                $semCodigo = true;
            }
        }
        if ($semOc) {
            $erros[] = 'Existem itens com Num. OC/Item OC em branco; isso só é permitido para CFOP que não seja venda.';
        }
        if ($semCodigo) {
            $erros[] = 'Existem itens com o Código Cliente em branco.';
        }
        if ($erros !== array()) {
            return "Verifique os erros abaixo:\n\n" . implode("\n", $erros);
        }

        if ($contexto->configuracao('ratearFreteVendaNoCusto') === 'S' && (string) ($pedido['T005_Flag_Frete'] ?? '') === '0'
            && round((float) $pedido['T005_Valor_Frete'], 2) !== round((float) $pedido['FreteProdutos'], 2)) {
            return 'A soma do frete dos produtos é diferente do valor do frete no cabeçalho do pedido. Atualize o preço de tabela.';
        }
        return self::conferirFormaDePagamento($contexto, $chave, $pedido);
    }

    private static function conferirFormaDePagamento(Contexto $contexto, string $chave, array $pedido): ?string
    {
        if (($pedido['D006_Flag_Gera_Contas'] ?? '') !== 'R' || $contexto->configuracao('permissaoFaturarSemPreco') !== 'N') {
            return null;
        }
        $parcelas = $contexto->banco->consultar('SELECT COUNT(*) AS n, SUM(T090_Valor_Parcela) AS total FROM T090 WHERE T090_T005_Id = ?', array($chave));
        if ($parcelas === false) {
            return Apoio::FALHA;
        }
        if ((int) ($parcelas[0]['n'] ?? 0) === 0) {
            return 'É necessário preencher a forma de pagamento.';
        }
        if (round((float) $parcelas[0]['total'], 2) !== round((float) $pedido['T005_Valor_Total'], 2)) {
            return 'O valor total da forma de pagamento difere do valor total do pedido.';
        }
        return null;
    }

    /** As validações do VEN002::faturarPedido (2318-2655) que valem na Fixar. */
    private static function conferirFaturamento(Contexto $contexto, string $chave, array $pedido): ?string
    {
        $banco = $contexto->banco;
        $geraContas = $banco->consultar(
            'SELECT DISTINCT D006_Flag_Gera_Contas, D006_Codigo_CFOP FROM T006 LEFT JOIN D006 ON D006_Id = T006_D006_Id WHERE T006_T005_Id = ?',
            array($chave)
        );
        if ($geraContas === false) {
            return Apoio::FALHA;
        }
        $tipos = array_values(array_unique(array_map(static fn (array $l): string => (string) ($l['D006_Flag_Gera_Contas'] ?? ''), $geraContas)));
        if (count($tipos) > 1) {
            return "Os itens têm CFOPs com 'Gera contas' diferentes; deve ser igual para todas.\n\nCFOPs: "
                . implode('; ', array_unique(array_map(static fn (array $l): string => (string) ($l['D006_Codigo_CFOP'] ?? ''), $geraContas))) . '.';
        }
        $tipo = $tipos[0] ?? (string) ($pedido['D006_Flag_Gera_Contas'] ?? '');
        if (!in_array($tipo, array('N', 'P', 'R'), true)) {
            return "O campo 'Gera contas' da CFOP está inválido. Acesse Fiscal, CFOP, aba Financeiro, e escolha Não altera contas, Receber ou Pagar.";
        }

        $paises = array();
        if ((int) ($pedido['T005_D148_Id_Entrega'] ?? 0) > 0 && (int) ($pedido['PaisEntrega'] ?? 0) <= 0) {
            $paises[] = 'País do endereço de entrega do cliente não informado.';
        }
        if ((int) ($pedido['D024_D030_Id'] ?? 0) <= 0) {
            $paises[] = 'País do endereço padrão do cliente não informado.';
        }
        if ((int) ($pedido['T005_D148_Id_Cobranca'] ?? 0) > 0 && (int) ($pedido['PaisCobranca'] ?? 0) <= 0) {
            $paises[] = 'País do endereço de cobrança do cliente não informado.';
        }
        if ($paises !== array()) {
            return implode("\n", $paises);
        }

        $itens = $banco->consultar(
            'SELECT T006_Item, T006_Codigo_Produto, T006_Descricao_Produto, T006_Valor_Preco_Unitario, T006_Numero_Pedido_Compra,'
            . ' T006_Flag_Pre_Cadastro, IFNULL(T006_D009_Id, 0) AS D009, IFNULL(T006_C004_Id_Estoque, 0) AS Estoque, D009_C004_Id, D001_Flag_Pre_Cadastro'
            . ' FROM T006 LEFT JOIN D009 ON D009_Id = T006_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id'
            . ' WHERE T006_T005_Id = ? ORDER BY T006_Item',
            array($chave)
        );
        if ($itens === false) {
            return Apoio::FALHA;
        }
        $semCadastro = 0;
        $semPreco = array();
        $ocLonga = array();
        foreach ($itens as $item) {
            $estoque = (int) $item['Estoque'];
            if (($estoque > 0 && $estoque !== $contexto->empresa) || ((int) $item['D009'] > 0 && (int) ($item['D009_C004_Id'] ?? 0) !== $contexto->empresa)) {
                return self::OUTRA_EMPRESA;
            }
            if (($item['D001_Flag_Pre_Cadastro'] ?? '') === 'S') {
                return 'Existem itens em pré-cadastro, não foi possível liberar o pedido. Por favor, verifique.';
            }
            if (($item['T006_Flag_Pre_Cadastro'] ?? '') === 'S') {
                return 'Existem itens em pré-cadastro. Por favor conclua o cadastro dos itens.';
            }
            if ((int) $item['D009'] <= 0) {
                $semCadastro++;
            }
            if ((float) $item['T006_Valor_Preco_Unitario'] == 0.0) {
                $semPreco[] = $item['T006_Codigo_Produto'] . ' - ' . $item['T006_Descricao_Produto'];
            }
            if (mb_strlen(trim((string) ($item['T006_Numero_Pedido_Compra'] ?? ''))) > 15) {
                $ocLonga[] = 'Num. OC do item ' . $item['T006_Item'] . ' deve ter até 15 caracteres.';
            }
        }
        if ($semCadastro > 0) {
            return $semCadastro > 1 ? 'Há itens sem cadastro. Verifique!' : 'Existe item sem cadastro. Verifique!';
        }

        $acp = (string) ($pedido['T005_Flag_ACP'] ?? '');
        if ($acp === '3' && ($pedido['D024_Flag_Permite_ACP'] ?? '') === 'N') {
            return 'Não é permitido emitir ACP para este cliente.';
        }
        if ($acp === '3' && (float) ($pedido['Tributos'] ?? 0) > 0) {
            return 'Não é permitido TRIBUTOS para uma ACP, favor atualizar alíquotas.';
        }

        $parcelas = $banco->consultar(
            'SELECT IFNULL(D007_Flag_Ativo, 0) AS Ativo, IFNULL(D027_D007_Id, 0) AS Banco, D027_Portador, IFNULL(T090_D027_Id, 0) AS Portador'
            . ' FROM T090 LEFT JOIN D027 ON D027_Id = T090_D027_Id LEFT JOIN D007 ON D007_Id = D027_D007_Id WHERE T090_T005_Id = ?',
            array($chave)
        );
        if ($parcelas === false) {
            return Apoio::FALHA;
        }
        foreach ($parcelas as $parcela) {
            if ((int) $parcela['Banco'] > 0 && $parcela['Ativo'] !== 'S') {
                return 'O portador "' . $parcela['D027_Portador'] . '" está com a conta bancária inativa. Por favor verifique com o setor financeiro.';
            }
            if ((int) $parcela['Portador'] <= 0) {
                return 'Existem parcelas sem portador definido.';
            }
        }
        if ($semPreco !== array()) {
            return "Os itens abaixo estão sem preço:\n" . implode("\n", $semPreco);
        }
        if ($contexto->configuracao('usarTransportadoraPedido') === 'S' && (int) ($pedido['T005_D022_Id'] ?? 0) <= 0 && (string) ($pedido['T005_Flag_Frete'] ?? '') !== '9') {
            return 'Preencha a transportadora no cabeçalho do pedido.';
        }
        if ($contexto->configuracao('obrigatorioDataEntregaPedido') === 'S' && (string) ($pedido['T005_Data_Entrega'] ?? '') === '0000-00-00') {
            return 'Preencha a data de entrega no cabeçalho do pedido.';
        }
        if ($contexto->configuracao('usarOrdemCompra') === 'S' && trim((string) ($pedido['T005_Ordem_Compra'] ?? '')) === '') {
            return 'Preencha a ordem de compra no cabeçalho do pedido.';
        }
        if ($ocLonga !== array()) {
            return implode("\n", $ocLonga);
        }
        return null;
    }

    /** Confirmado: estoque, crédito, status e histórico, numa transação. */
    private static function efetivar(Contexto $contexto, string $chave, array $pedido): array
    {
        $banco = $contexto->banco;
        $banco->iniciar();
        $falha = Separacao::reservarEConferir($contexto, $chave);
        if ($falha !== null) {
            $banco->desfazer();
            return Apoio::geral($falha);
        }
        $credito = AnaliseDeCredito::avaliar($contexto, $chave, $pedido);
        if (is_string($credito)) {
            $banco->desfazer();
            return Apoio::geral($credito);
        }
        $passos = array(
            array("INSERT INTO T178 (T178_T005_Id, T178_C007_Id, T178_Data, T178_Descricao, T178_Observacao) VALUES (?, ?, CURRENT_TIMESTAMP(), 'Liberou para expedição', '')",
                array($chave, $contexto->usuario)),
        );
        if ($credito['analise']) {
            // VEN002.php:2706-2712: Financeiro (6), com o motivo para a Análise de Crédito.
            $passos[] = array("UPDATE T005 SET T005_Flag_Marcado = 'N', T005_Flag_Status = '6', T005_Nome_Status = T005_Status_Pedido('6', 1),"
                . " T005_Flag_Separacao_Liberar = 'S', T005_Flag_Separacao = 'S', T005_Flag_Almoxarifado = 'N', T005_Flag_Notificacao_Financeiro = '',"
                . ' T005_Motivo_Pedido_Liberacao = ? WHERE T005_Id = ?', array($credito['motivo'], $chave));
            $passos[] = array("INSERT INTO T178 (T178_T005_Id, T178_C007_Id, T178_Data, T178_Descricao, T178_Observacao) VALUES (?, ?, CURRENT_TIMESTAMP(), ?, '')",
                array($chave, $contexto->usuario, Apoio::cabido('Enviado para análise de crédito: ' . implode('; ', $credito['motivos']) . '.', 1000)));
            $status = '6';
        } else {
            // VEN002.php:2735 e a impressão (Separacao): direto à Separação, à Conferência ou à NF.
            [$status, $frase] = Separacao::destino($contexto);
            $passos[] = array("UPDATE T005 SET T005_Flag_Marcado = 'N', T005_Flag_Status = ?, T005_Nome_Status = T005_Status_Pedido(?, 1),"
                . " T005_Flag_Separacao = 'S', T005_Flag_Separacao_Liberar = 'N', T005_Flag_Notificacao_Financeiro = '', T005_Data_Hora_Almoxarifado = NOW(),"
                . ' T005_Usuario_Pecas = ?, T005_Data_Separacao_Pecas = NOW(), T005_C007_Id_Separou = ?'
                . ($credito['motivo'] === null ? '' : ', T005_Motivo_Pedido_Liberacao = ?')
                . ' WHERE T005_Id = ?',
                array_merge(array($status, $status, $contexto->usuario, $contexto->usuario), $credito['motivo'] === null ? array() : array($credito['motivo']), array($chave)));
            $passos[] = array("INSERT INTO T178 (T178_T005_Id, T178_C007_Id, T178_Data, T178_Descricao, T178_Observacao) VALUES (?, ?, CURRENT_TIMESTAMP(), ?, '')",
                array($chave, $contexto->usuario, $frase));
            $distribuicao = self::distribuicao($contexto, $chave);
            if ($distribuicao === null) {
                $banco->desfazer();
                return Apoio::geral(Apoio::FALHA);
            }
            $passos = array_merge($passos, $distribuicao);
        }
        foreach ($passos as [$sql, $valores]) {
            if ($banco->executar($sql, $valores) === false) {
                $banco->desfazer();
                return Apoio::geral(Apoio::FALHA);
            }
        }
        $banco->confirmar();
        return array('ok' => true, 'chave' => $chave, 'status' => $status);
    }

    /**
     * De que locação sai cada item (prog/outros/distribuicaoItemPedidoEstoque.php, a T185): a
     * primeira locação com depósito tipado leva a quantidade toda; a antiga (sem depósito) entra
     * com o que sobrar. null quando a leitura falha.
     *
     * @return list<array{0: string, 1: list<mixed>}>|null
     */
    private static function distribuicao(Contexto $contexto, string $chave): ?array
    {
        $linhas = $contexto->banco->consultar(
            'SELECT T006_Id, T006_Quantidade, T066_Id, IFNULL(D004_Id, 0) AS D004_Id, IFNULL(D004_Flag_Tipo, \'\') AS D004_Flag_Tipo'
            . ' FROM T006 LEFT JOIN T066 ON T066_D009_Id = T006_D009_Id LEFT JOIN D004 ON D004_Id = T066_D004_Id'
            . ' WHERE T006_T005_Id = ? ORDER BY T006_Id, T066_Id',
            array($chave)
        );
        if ($linhas === false) {
            return null;
        }
        $porItem = array();
        foreach ($linhas as $linha) {
            $porItem[(string) $linha['T006_Id']][] = $linha;
        }
        $passos = array();
        foreach ($porItem as $item => $locacoes) {
            $passos[] = array('DELETE FROM T185 WHERE T185_T006_Id = ?', array($item));
            $quantidade = (float) $locacoes[0]['T006_Quantidade'];
            $antiga = null;
            $retiradas = array();
            foreach ($locacoes as $locacao) {
                if ($locacao['T066_Id'] === null) {
                    continue;
                }
                if ((int) $locacao['D004_Id'] <= 0 || $locacao['D004_Flag_Tipo'] === '') {
                    $antiga ??= (string) $locacao['T066_Id'];
                    continue;
                }
                if ($quantidade != 0.0) {
                    $retiradas[] = array((string) $locacao['T066_Id'], $quantidade);
                    $quantidade = 0.0;
                }
            }
            if ($antiga !== null) {
                $retiradas[] = array($antiga, max($quantidade, 0.0));
            }
            foreach ($retiradas as [$locacao, $qtd]) {
                $passos[] = array('INSERT INTO T185 (T185_T006_Id, T185_T066_Id, T185_Qtd_Para_Separar) VALUES (?, ?, ?)', array($item, $locacao, $qtd));
            }
        }
        return $passos;
    }

    /** @param list<array{0: string, 1: list<mixed>}> $passos */
    private static function gravar(Contexto $contexto, array $passos): bool
    {
        $banco = $contexto->banco;
        $banco->iniciar();
        foreach ($passos as [$sql, $valores]) {
            if ($banco->executar($sql, $valores) === false) {
                $banco->desfazer();
                return false;
            }
        }
        $banco->confirmar();
        return true;
    }
}
