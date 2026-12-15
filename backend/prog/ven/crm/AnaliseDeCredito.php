<?php

namespace Fx\Prog\Ven\Crm;

use Fx\Dominio\Vendas\AlcadaDoDocumento;
use Fx\Framework\Contexto;

/**
 * Se o pedido liberado para a expedição passa pela análise de crédito: o VEN002::verificaCreditoLiberado
 * (VEN002.php:6964) e a "segunda liberação" do faturarPedido (2660-2700).
 *
 * Vai à análise quando o crédito tem restrição (duplicata atrasada, crédito bloqueado, limite
 * insuficiente, pré-cadastro, portador que exige análise, primeira venda ou última venda antiga)
 * e o pedido não é o que o financeiro já liberou (desconto, prazo médio, total dos produtos,
 * cliente e portador iguais aos liberados, e emitido há menos de prazoSolicitarAnaliseFaturar
 * dias). Cupom (ACP 4) nunca vai. Só lê; quem grava é a Liberacao.
 */
final class AnaliseDeCredito
{
    /**
     * @param array<string, mixed> $pedido a linha que a Liberacao leu
     * @return array{analise: bool, motivo: ?string, motivos: list<string>}|string
     *   motivo: o que vai para T005_Motivo_Pedido_Liberacao (com <br>, como o legado); null não muda.
     */
    public static function avaliar(Contexto $contexto, string $chave, array $pedido): array|string
    {
        $credito = self::restricoes($contexto, $chave, $pedido);
        if (is_string($credito)) {
            return $credito;
        }
        if ($credito === array()) {
            return array('analise' => false, 'motivo' => null, 'motivos' => array());
        }
        $segunda = self::pedeSegundaLiberacao($contexto, $chave, $pedido);
        if (is_string($segunda)) {
            return $segunda;
        }
        $motivo = implode('<br>', array_map(static fn (string $m): string => '- ' . $m, $credito));
        $analise = (string) ($pedido['T005_Flag_ACP'] ?? '') !== '4' && $segunda;
        return array('analise' => $analise, 'motivo' => $analise ? $motivo : null, 'motivos' => array_map(
            static fn (string $m): string => mb_strtolower(mb_substr($m, 0, 1)) . rtrim(mb_substr($m, 1), '.'),
            $credito
        ));
    }

    /** @return list<string>|string as restrições de crédito; vazia = liberado. */
    private static function restricoes(Contexto $contexto, string $chave, array $pedido): array|string
    {
        if ($contexto->configuracao('usarControleCredito') !== 'S') {
            return array();
        }
        $banco = $contexto->banco;
        $parcelas = $banco->consultar(
            'SELECT T090_D027_Id, T090_Prazos_Dias, D027_Portador FROM T090 LEFT JOIN D027 ON D027_Id = T090_D027_Id WHERE T090_T005_Id = ?',
            array($chave)
        );
        if ($parcelas === false) {
            return Apoio::FALHA;
        }
        $aVista = self::lista($contexto->configuracao('portadoresLiberadosAVista'));
        if ($aVista !== array() && count($parcelas) === 1
            && in_array((string) $parcelas[0]['T090_D027_Id'], $aVista, true) && (int) $parcelas[0]['T090_Prazos_Dias'] === 0) {
            return array();
        }
        $restricoes = array();
        $liberados = self::lista($contexto->configuracao('portadoresLiberados'));
        if ($liberados !== array()) {
            $fora = array_values(array_filter($parcelas, static fn (array $p): bool => !in_array((string) $p['T090_D027_Id'], $liberados, true)));
            if ($fora === array()) {
                return array();
            }
            // VEN002.php:6996: portador fora da lista dos liberados sempre pede análise.
            $restricoes[] = 'Obrigatório análise de crédito para o portador ' . trim((string) $fora[0]['D027_Portador']) . '.';
        }

        $cliente = (string) ($pedido['T005_D024_Id'] ?? '');
        $dados = $banco->consultar(
            'SELECT D024_Flag_Liberado, D024_Flag_Pre_Cadastro, D024_Cnpj_Matriz, IFNULL(D024_Valor_Limite, 0) AS Limite FROM D024 WHERE D024_Id = ?',
            array($cliente)
        );
        if ($dados === false || !isset($dados[0])) {
            return Apoio::FALHA;
        }
        $d = $dados[0];
        $aberto = "(T002_Data_Recebimento = '0000-00-00' OR T002_Data_Recebimento IS NULL) AND (T002_T002_Id_Agrupado <= 0 OR T002_T002_Id_Agrupado IS NULL)";
        $atrasadas = $banco->consultar(
            'SELECT COUNT(*) AS n FROM T002 LEFT JOIN T117 ON T117_Id = T002_T117_Id WHERE T002_D024_Id = ? AND ' . $aberto
            . ' AND IF(IFNULL(T117_Id, 0) > 0, T117_Data_Vencimento, T002_Data_Vencimento) < CURDATE()',
            array($cliente)
        );
        if ($atrasadas === false) {
            return Apoio::FALHA;
        }
        if ((int) ($atrasadas[0]['n'] ?? 0) > 0) {
            $restricoes[] = 'Cliente possui duplicatas atrasadas.';
        }
        if (($d['D024_Flag_Liberado'] ?? '') === 'N') {
            $restricoes[] = "Cliente possui o campo 'Crédito Liberado' definido como NÃO.";
        }

        // O saldo: limite − (títulos em aberto + pedidos sem nota), pelo cliente ou pelo CNPJ da matriz.
        $matriz = trim((string) ($d['D024_Cnpj_Matriz'] ?? ''));
        $porMatriz = $contexto->configuracao('somarLimiteCnpjMatriz') === 'S' && $matriz !== '';
        $filtro = $porMatriz ? 'D024_Cnpj_Matriz = ?' : 'D024_Id = ?';
        $chaveFiltro = $porMatriz ? $matriz : $cliente;
        $limite = (float) $d['Limite'];
        if ($porMatriz) {
            $soma = $banco->consultar('SELECT IFNULL(SUM(D024_Valor_Limite), 0) AS Limite FROM D024 WHERE D024_Cnpj_Matriz = ?', array($matriz));
            if ($soma === false) {
                return Apoio::FALHA;
            }
            $limite = (float) ($soma[0]['Limite'] ?? 0);
        }
        $titulos = $banco->consultar('SELECT IFNULL(SUM(T002_Valor_Total), 0) AS total FROM T002 LEFT JOIN D024 ON D024_Id = T002_D024_Id WHERE ' . $filtro . ' AND ' . $aberto, array($chaveFiltro));
        $pedidos = $banco->consultar(
            'SELECT IFNULL(SUM(T005_Valor_Total), 0) AS total FROM T005 LEFT JOIN T007 ON T007_T005_Id = T005_Id LEFT JOIN D024 ON D024_Id = T005_D024_Id'
            . " WHERE " . $filtro . " AND T005_Flag_Status != '8' AND (T005_T005_Id_Agrupado <= 0 OR T005_T005_Id_Agrupado IS NULL) AND T007_Id IS NULL",
            array($chaveFiltro)
        );
        if ($titulos === false || $pedidos === false) {
            return Apoio::FALHA;
        }
        $saldo = $limite - ((float) $titulos[0]['total'] + (float) $pedidos[0]['total']);
        if ($saldo < 0) {
            $restricoes[] = 'Cliente possui limite de crédito insuficiente. Valor pedido R$ ' . number_format((float) $pedido['T005_Valor_Total'], 2, ',', '.')
                . ' Saldo R$ ' . number_format($saldo, 2, ',', '.') . '.';
        }
        if (($d['D024_Flag_Pre_Cadastro'] ?? '') === 'S') {
            $restricoes[] = 'O cliente está em pré-cadastro.';
        }
        $naoLiberados = self::lista($contexto->configuracao('portadoresNaoLiberado'));
        foreach ($parcelas as $parcela) {
            if (in_array((string) $parcela['T090_D027_Id'], $naoLiberados, true)) {
                $restricoes[] = 'Obrigatório análise de crédito para ' . trim((string) $parcela['D027_Portador']) . '.';
                break;
            }
        }

        $venda = $banco->consultar(
            "SELECT D006_Flag_Venda_Compra_Outros FROM T005 LEFT JOIN D006 ON D006_Id = T005_D006_Id WHERE T005_Id = ?",
            array($chave)
        );
        if ($venda === false) {
            return Apoio::FALHA;
        }
        if (($venda[0]['D006_Flag_Venda_Compra_Outros'] ?? '') === 'V') {
            $ultima = $banco->consultar(
                "SELECT DATEDIFF(CURDATE(), T007_Data_Emissao) AS dias FROM T007 LEFT JOIN D006 ON D006_Id = T007_D006_Id"
                . " WHERE T007_D024_Id = ? AND T007_Flag_Cancelada != 'S' AND D006_Flag_Venda_Compra_Outros = 'V' AND D006_Flag_Devolucao != 'S'"
                . ' ORDER BY T007_Id DESC LIMIT 1',
                array($cliente)
            );
            if ($ultima === false) {
                return Apoio::FALHA;
            }
            $limiteDias = (int) $contexto->configuracao('diasUltimaVendaPedirAnaliseCredito');
            if (!isset($ultima[0])) {
                $restricoes[] = 'Primeira venda para este cliente.';
            } elseif ($limiteDias > 0 && (int) $ultima[0]['dias'] >= $limiteDias) {
                $restricoes[] = 'Última venda há mais de ' . $limiteDias . ' dias (' . (int) $ultima[0]['dias'] . ' dias).';
            }
        }
        return $restricoes;
    }

    /** O pedido difere do que o financeiro liberou, ou é antigo demais (VEN002.php:2660-2700). */
    private static function pedeSegundaLiberacao(Contexto $contexto, string $chave, array $pedido): bool|string
    {
        if ($contexto->configuracao('modeloExpedicao') === '2') {
            return true;
        }
        $dados = AlcadaDoDocumento::dados($contexto->banco, 'pedido', $chave, $contexto->configuracao('precopadraoVendaProduto'));
        if (is_string($dados)) {
            return $dados;
        }
        $igual = static fn (mixed $a, mixed $b): bool => round((float) $a, 2) === round((float) $b, 2);
        if (!$igual($dados['prazoMedio'], $pedido['T005_Liberou_Credito_Prazo_Medio'] ?? 0)
            || !$igual($dados['desconto'], $pedido['T005_Liberou_Credito_Desconto'] ?? 0)
            || !$igual($pedido['T005_Valor_Total_Produtos'] ?? 0, $pedido['T005_Liberou_Credito_Valor_Total'] ?? 0)
            || (string) ($pedido['T005_D024_Id'] ?? '') !== (string) ($pedido['T005_Liberou_D024_Id'] ?? '')
            || (string) ($pedido['T005_D027_Id'] ?? '') !== (string) ($pedido['T005A_Liberou_Credito_Portador'] ?? '')) {
            return true;
        }
        $prazo = (int) $contexto->configuracao('prazoSolicitarAnaliseFaturar');
        $emissao = strtotime((string) ($pedido['T005_Data_Emissao'] ?? ''));
        return $prazo > 0 && $emissao !== false && (time() - $emissao) / 86400 > $prazo;
    }

    /** @return list<string> */
    private static function lista(string $texto): array
    {
        return array_values(array_filter(explode(',', str_replace(' ', '', trim($texto, ','))), static fn (string $v): bool => $v !== ''));
    }
}
