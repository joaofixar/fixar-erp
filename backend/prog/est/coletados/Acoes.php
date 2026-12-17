<?php

namespace Fx\Prog\Est\Coletados;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;

/**
 * A minuta (imprimirMinutaDeDespacho.php) e a devolução do coletado para aguardando coleta
 * (VEN012::retornarPedidoColetado, que grava o status 4 e o histórico).
 */
final class Acoes
{
    public const SEM_PDF = 'A minuta não está disponível nesta base (falta o TCPDF).';
    public const NAO_COLETADO = 'O pedido não está em Coletados.';
    public const TRANSPORTE = 'Existem itens faturados por outra empresa, para retornar o pedido é necessário cancelar o pedido gerado na outra empresa.';
    public const FALHA = 'Não foi possível gravar na base local.';

    /** A nota coletada da empresa. null = não é desta aba. */
    public static function nota(Contexto $contexto, string $id): ?array
    {
        if (!ctype_digit($id) || $contexto->banco === null || $contexto->empresa <= 0) {
            return null;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT T007_Id, T007_Numero_Nota_Fiscal, T005_Id, T005_Flag_Status, D024_Nome_Empresa, D022_Nome_Empresa'
            . ' FROM T007 LEFT JOIN T005 ON T005_Id = T007_T005_Id'
            . ' LEFT JOIN D024 ON D024_Id = T005_D024_Id LEFT JOIN D022 ON D022_Id = T007_D022_Id'
            . " WHERE T007_Id = ? AND T005_C004_Id = ? AND T005_Flag_Status = '5'"
            . " AND T007_Flag_Cancelada != 'S' /* fx_coletado */ LIMIT 1",
            array($id, $contexto->empresa),
        );
        return is_array($linhas) && isset($linhas[0]) ? $linhas[0] : null;
    }

    /** @param list<string> $ids notas */
    public static function minuta(Contexto $contexto, array $ids): array
    {
        if (!class_exists(\TCPDF::class)) {
            return array('ok' => false, 'geral' => self::SEM_PDF);
        }
        if ($contexto->banco === null) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $notas = array();
        foreach ($ids as $id) {
            $nota = self::nota($contexto, (string) $id);
            if ($nota === null) {
                return array('ok' => false, 'geral' => self::NAO_COLETADO);
            }
            $notas[] = $nota;
        }
        if ($notas === array()) {
            return array('ok' => false, 'geral' => self::NAO_COLETADO);
        }
        $pdf = new \TCPDF('P', 'mm', 'A4', true, 'UTF-8');
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(10, 10, 10);
        foreach ($notas as $nota) {
            $pdf->AddPage();
            $pdf->SetFont('dejavusanscondensed', 'B', 14);
            $pdf->Cell(0, 8, 'Minuta de despacho', 0, 1);
            $pdf->SetFont('dejavusanscondensed', '', 10);
            $pdf->Cell(0, 6, 'Pedido ' . $nota['T005_Id'] . ' · NF ' . trim((string) $nota['T007_Numero_Nota_Fiscal']), 0, 1);
            $pdf->Cell(0, 6, 'Cliente: ' . trim((string) $nota['D024_Nome_Empresa']), 0, 1);
            $pdf->Cell(0, 6, 'Transportadora: ' . trim((string) $nota['D022_Nome_Empresa']), 0, 1);
        }
        $nome = 'minuta-' . $notas[0]['T007_Id'] . '.pdf';
        return array('ok' => true, 'chave' => (string) $notas[0]['T007_Id'], 'arquivo' => array(
            'nome' => $nome,
            'tipo' => 'application/pdf',
            'conteudo' => $pdf->Output($nome, 'S'),
        ));
    }

    /**
     * Devolve o coletado para aguardando coleta (status 4). O pedido faturado por outra empresa
     * trava, como em VEN012::retornarPedidoColetado.
     *
     * @param list<string> $ids notas
     */
    public static function devolver(Contexto $contexto, array $ids): array
    {
        $banco = $contexto->banco;
        if ($banco === null || $contexto->empresa <= 0 || $contexto->usuario <= 0) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $pedidos = array();
        foreach ($ids as $id) {
            $nota = self::nota($contexto, (string) $id);
            if ($nota === null || (string) $nota['T005_Flag_Status'] !== '5') {
                return array('ok' => false, 'geral' => self::NAO_COLETADO);
            }
            $transporte = $banco->consultar(
                'SELECT T005_Id FROM T005 WHERE T005_T005_Id_Origem = ? AND T005_Flag_Status != \'8\' AND T005_T224_Id > 0'
                . ' /* fx_coletado_transporte */ LIMIT 1',
                array($nota['T005_Id']),
            );
            if (is_array($transporte) && $transporte !== array()) {
                return array('ok' => false, 'geral' => self::TRANSPORTE);
            }
            $pedidos[] = (string) $nota['T005_Id'];
        }
        if ($pedidos === array() || !$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        foreach ($pedidos as $pedido) {
            $gravou = $banco->executar(
                'UPDATE T005 SET T005_Flag_Almoxarifado = \'N\', T005_Flag_Travar_Pedido = 2, T005_Flag_Status = \'4\','
                . ' T005_Nome_Status = T005_Status_Pedido(T005_Flag_Status, 1), T005_Flag_Reenviado_Almoxarifado = \'S\','
                . ' T005_Flag_Reenviado_Almoxarifado_Lido = \'N\', T005_Flag_Separacao = \'N\', T005_Flag_Separacao_Liberar = \'N\''
                . ' WHERE T005_Id = ' . $pedido . ' AND T005_C004_Id = ' . $contexto->empresa . " AND T005_Flag_Status = '5'"
            );
            $historico = $banco->executar(
                'INSERT INTO T178 (T178_T005_Id, T178_C007_Id, T178_Data, T178_Descricao, T178_Observacao) VALUES ('
                . $pedido . ', ' . $contexto->usuario . ', CURRENT_TIMESTAMP(), '
                . Literal::texto('Retornou pedido para Aguardando Coleta') . ", '')"
            );
            if ($gravou === false || $historico === false) {
                $banco->desfazer();
                return array('ok' => false, 'geral' => self::FALHA);
            }
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::FALHA);
        }
        return array('ok' => true, 'chave' => $pedidos[0]);
    }
}
