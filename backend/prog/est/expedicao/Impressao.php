<?php

namespace Fx\Prog\Est\Expedicao;

use Fx\Framework\Contexto;
use Fx\Prog\Est\Expedicaoitens\Grade as Itens;

/**
 * Imprimir pedido: a folha de separação do est002 (imprimirPedido.php), em PDF pelo TCPDF.
 * Uma página (ou mais) por pedido: cliente, cidade, transportadora, vendedor, observação e os
 * itens na ordem do local, com quantidade e uma coluna em branco para quem separa marcar. Não
 * muda o status: imprimir deixou de ser etapa (docs/adr/0036).
 */
final class Impressao
{
    private const FONTE = 'dejavusanscondensed';
    public const SEM_PDF = 'A impressão do pedido não está disponível nesta base (falta o TCPDF).';

    /** @param list<string> $ids */
    public static function pedidos(Contexto $contexto, array $ids): array
    {
        if (!class_exists(\TCPDF::class)) {
            return array('ok' => false, 'geral' => self::SEM_PDF);
        }
        $banco = $contexto->banco;
        $pdf = new \TCPDF('P', 'mm', 'A4', true, 'UTF-8');
        $pdf->SetCreator('Fixar ERP');
        $pdf->SetTitle('Pedido ' . implode(', ', $ids));
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(10, 10, 10);
        $pdf->SetAutoPageBreak(true, 10);
        foreach ($ids as $id) {
            $cabecalho = $banco->consultar(
                'SELECT T005_Id, T005_Data_Emissao, T005_Ordem_Compra, T005_Observacao, T005_Nome_Status, T005_Flag_Status,'
                . ' D024_Nome_Empresa, D024_Nome_Fantasia, D020_Nome_Cidade, D018_UF, D022_Nome_Empresa,'
                . ' Vendedor.C007_Primeiro_Nome AS Vendedor'
                . ' FROM T005 LEFT JOIN D024 ON D024_Id = T005_D024_Id'
                . ' LEFT JOIN D020 ON D020_Id = D024_D020_Id LEFT JOIN D018 ON D018_Id = D024_D018_Id'
                . ' LEFT JOIN D022 ON D022_Id = T005_D022_Id'
                . ' LEFT JOIN C007 AS Vendedor ON Vendedor.C007_Id = T005_C007_Id_Vendedor_Interno'
                . ' WHERE T005_Id = ' . (int) $id . ' AND T005_C004_Id = ' . $contexto->empresa
            );
            // imprimirPedido.php:70-108: sem item filho, com quantidade, fora o item já faturado (status 3), pelo local.
            $itens = $banco->consultar(
                'SELECT T006_Item, T006_Codigo_Produto, T006_Descricao_Produto, D082_Marca, D037_Unidade, T006_Quantidade,'
                . ' ' . Itens::local() . ' AS Local'
                . ' FROM T006 LEFT JOIN D009 ON D009_Id = T006_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id'
                . ' LEFT JOIN D082 ON D082_Id = D049_D082_Id LEFT JOIN D037 ON D037_Id = T006_D037_Id'
                . ' WHERE T006_T005_Id = ' . (int) $id
                . " AND (T006_T006_Id IS NULL OR T006_T006_Id <= 0) AND T006_Quantidade > 0 AND T006_Flag_Status != 3"
                . ' ORDER BY Local, T006_Id'
            );
            if ($cabecalho === false || $itens === false || !isset($cabecalho[0])) {
                return array('ok' => false, 'geral' => Acoes::NAO_ACHADO);
            }
            self::pagina($pdf, $cabecalho[0], $itens);
        }
        $nome = count($ids) === 1 ? 'pedido-' . $ids[0] . '.pdf' : 'pedidos.pdf';
        return array('ok' => true, 'chave' => $ids[0], 'arquivo' => array(
            'nome' => $nome,
            'tipo' => 'application/pdf',
            'conteudo' => $pdf->Output($nome, 'S'),
        ));
    }

    private static function pagina(\TCPDF $pdf, array $pedido, array $itens): void
    {
        $pdf->AddPage();
        $pdf->SetFont(self::FONTE, 'B', 14);
        $pdf->Cell(120, 8, 'Pedido ' . $pedido['T005_Id'], 0, 0, 'L');
        $pdf->SetFont(self::FONTE, '', 8);
        $pdf->Cell(0, 8, 'Impresso em ' . date('d/m/Y H:i') . ' · ' . Acoes::nomeDaEtapa((string) $pedido['T005_Flag_Status'], (string) $pedido['T005_Nome_Status']), 0, 1, 'R');
        $emissao = (string) ($pedido['T005_Data_Emissao'] ?? '');
        $linhas = array(
            'Cliente' => trim((string) $pedido['D024_Nome_Empresa']) . (trim((string) $pedido['D024_Nome_Fantasia']) !== '' ? ' (' . trim((string) $pedido['D024_Nome_Fantasia']) . ')' : ''),
            'Cidade' => trim((string) $pedido['D020_Nome_Cidade'] . ' / ' . (string) $pedido['D018_UF'], ' /'),
            'Transportadora' => trim((string) $pedido['D022_Nome_Empresa']),
            'Emissão' => preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $emissao, $m) === 1 ? $m[3] . '/' . $m[2] . '/' . $m[1] : '',
            'Ordem de compra' => trim((string) $pedido['T005_Ordem_Compra']),
            'Vendedor' => trim((string) $pedido['Vendedor']),
        );
        $pdf->SetFont(self::FONTE, '', 9);
        foreach ($linhas as $rotulo => $valor) {
            $pdf->SetFont(self::FONTE, 'B', 9);
            $pdf->Cell(32, 5, $rotulo, 0, 0, 'L');
            $pdf->SetFont(self::FONTE, '', 9);
            $pdf->Cell(0, 5, $valor, 0, 1, 'L', false, '', 1);
        }
        $observacao = trim((string) $pedido['T005_Observacao']);
        if ($observacao !== '') {
            $pdf->SetFont(self::FONTE, 'B', 9);
            $pdf->Cell(32, 5, 'Observação', 0, 0, 'L');
            $pdf->SetFont(self::FONTE, '', 9);
            $pdf->MultiCell(0, 5, $observacao, 0, 'L');
        }
        $pdf->Ln(3);

        $colunas = array(
            array('Local', 26, 'L'), array('It', 8, 'R'), array('Código', 26, 'L'), array('Produto', 70, 'L'),
            array('Marca', 20, 'L'), array('Un', 10, 'L'), array('Qtde', 16, 'R'), array('Separado', 14, 'C'),
        );
        $titulos = static function () use ($pdf, $colunas): void {
            $pdf->SetFont(self::FONTE, 'B', 8);
            $pdf->SetFillColor(230, 230, 230);
            foreach ($colunas as [$titulo, $largura, $alinhar]) {
                $pdf->Cell($largura, 6, $titulo, 1, 0, $alinhar, true);
            }
            $pdf->Ln();
            $pdf->SetFont(self::FONTE, '', 8);
        };
        $titulos();
        foreach ($itens as $item) {
            if ($pdf->GetY() + 7 > $pdf->getPageHeight() - 10) {
                $pdf->AddPage();
                $titulos();
            }
            $valores = array(
                (string) ($item['Local'] ?? ''),
                (string) ($item['T006_Item'] ?? ''),
                (string) ($item['T006_Codigo_Produto'] ?? ''),
                (string) ($item['T006_Descricao_Produto'] ?? ''),
                (string) ($item['D082_Marca'] ?? ''),
                (string) ($item['D037_Unidade'] ?? ''),
                number_format((float) ($item['T006_Quantidade'] ?? 0), 2, ',', '.'),
                '',
            );
            foreach ($colunas as $indice => [, $largura, $alinhar]) {
                $pdf->Cell($largura, 7, $valores[$indice], 1, 0, $alinhar, false, '', 1);
            }
            $pdf->Ln();
        }
        $pdf->Ln(6);
        $pdf->SetFont(self::FONTE, '', 9);
        $pdf->Cell(95, 6, 'Separado por: ______________________________', 0, 0, 'L');
        $pdf->Cell(0, 6, 'Conferido por: ______________________________', 0, 1, 'L');
    }
}
