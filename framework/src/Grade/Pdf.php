<?php

namespace Fx\Framework\Grade;

/**
 * A lista inteira em PDF, como o "Gerar PDF" da grade do legado, que passava o HTML da grade pelo
 * wkhtmltopdf (src/hardness3/prog/sistema/funcoes/gerar.php:11-46). Aqui é o TCPDF: A4 deitado, o
 * título e a data no alto, o cabeçalho das colunas repetido em cada página e as células como a lista
 * mostra (Celula::texto).
 */
final class Pdf
{
    private const FONTE = 'dejavusanscondensed';
    private const ALTURA = 5;
    private const MARGEM = 8;

    /** @param list<array> $colunas as visíveis (Sql::visiveis) */
    public static function montar(string $titulo, array $colunas, array $linhas): string
    {
        $pdf = new \TCPDF('L', 'mm', 'A4', true, 'UTF-8');
        $pdf->SetCreator('Fixar ERP');
        $pdf->SetTitle($titulo);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(self::MARGEM, self::MARGEM, self::MARGEM);
        $pdf->SetAutoPageBreak(false);
        $colunas = array_values(array_filter($colunas, 'is_array'));
        $titulos = array_map(static fn (array $coluna): string => trim(strip_tags((string) ($coluna['colunaTitulo'] ?? ''))), $colunas);
        $celulas = array_map(static fn (array $linha): array => array_map(static fn (array $coluna): string => Celula::texto($coluna, $linha), $colunas), array_values(array_filter($linhas, 'is_array')));
        $larguras = self::larguras($titulos, $celulas, $pdf->getPageWidth() - 2 * self::MARGEM);
        $direita = array_map(static fn (array $coluna): bool => isset($coluna['colunaCasasDecimais']) || strtolower((string) ($coluna['colunaAlinhar'] ?? '')) === 'right', $colunas);

        $cabecalho = static function () use ($pdf, $titulo, $titulos, $larguras, $celulas): void {
            $pdf->AddPage();
            $pdf->SetFont(self::FONTE, 'B', 11);
            $pdf->Cell(0, 7, $titulo, 0, 0, 'L');
            $pdf->SetFont(self::FONTE, '', 7);
            $pdf->Cell(0, 7, date('d/m/Y H:i') . ' · ' . count($celulas) . ' registro(s) · página ' . $pdf->getAliasNumPage() . '/' . $pdf->getAliasNbPages(), 0, 1, 'R');
            $pdf->SetFont(self::FONTE, 'B', 7);
            $pdf->SetFillColor(230, 230, 230);
            foreach ($titulos as $indice => $texto) {
                $pdf->Cell($larguras[$indice], self::ALTURA + 1, $texto, 1, 0, 'L', true, '', 1);
            }
            $pdf->Ln();
            $pdf->SetFont(self::FONTE, '', 7);
        };

        $cabecalho();
        $fundo = $pdf->getPageHeight() - self::MARGEM;
        $pdf->SetFillColor(245, 245, 245);
        foreach ($celulas as $numero => $linha) {
            if ($pdf->GetY() + self::ALTURA > $fundo) {
                $cabecalho();
                $pdf->SetFillColor(245, 245, 245);
            }
            foreach ($linha as $indice => $texto) {
                // Stretch 1: o texto maior que a célula é comprimido, não vaza para a vizinha.
                $pdf->Cell($larguras[$indice], self::ALTURA, $texto, 'B', 0, $direita[$indice] ? 'R' : 'L', $numero % 2 === 1, '', 1);
            }
            $pdf->Ln();
        }
        if ($celulas === array()) {
            $pdf->Cell(0, self::ALTURA, 'Nenhum registro.', 0, 1);
        }
        return $pdf->Output('', 'S');
    }

    /**
     * A largura de cada coluna pelo texto mais comprido dela (título ou célula, contando até 40
     * caracteres), repartindo a largura da página.
     *
     * @return list<float>
     */
    private static function larguras(array $titulos, array $celulas, float $total): array
    {
        $pesos = array();
        foreach ($titulos as $indice => $texto) {
            $maior = mb_strlen($texto);
            foreach ($celulas as $linha) {
                $maior = max($maior, mb_strlen($linha[$indice]));
            }
            $pesos[] = max(3, min(40, $maior));
        }
        $soma = array_sum($pesos);
        return array_map(static fn (int $peso): float => $soma > 0 ? $total * $peso / $soma : 0.0, $pesos);
    }
}
