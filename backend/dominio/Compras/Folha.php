<?php

declare(strict_types=1);

namespace Fx\Dominio\Compras;

/**
 * A folha em PDF da cotação e da ordem de compra: no Hardness as duas têm o mesmo desenho
 * (EST015::montarEmailPdf, EST015.php:340-880; EST016::montarEmailPdf, EST016.php:336-920), em TCPDF no
 * lugar do HTML no wkhtmltopdf. As colunas da T entram sem o prefixo (T218_Valor_Total e
 * T224_Valor_Total são Valor_Total).
 * Diferenças: folha deitada (as 14 colunas não cabem em pé sem o HTML encolher a letra); sem o logo e
 * sem a foto do produto (exibirFotoImpressaoCompra); sem a assinatura "Hardness Sistemas" no rodapé.
 */
final class Folha
{
    private const FONTE = 'dejavusanscondensed';
    /** form.php e EST015.php:808-826. */
    private const FRETE = array('' => '', '0' => 'Por conta do emitente', '1' => 'Por conta do destinatário', '2' => 'Terceiros', '9' => 'Sem frete');

    /**
     * @param array<string, mixed> $empresa a C004
     * @param array<string, mixed> $cab
     * @param list<array<string, mixed>> $itens
     * @param float $cambio divide os valores: a OC em moeda estrangeira sai na moeda (EST016.php:286-326)
     * @param list<string> $autorizacao
     */
    public static function pdf(string $titulo, string $nome, array $empresa, array $cab, array $itens, bool $marca, string $observacaoDaEmpresa, string $simbolo = 'R$', float $cambio = 1.0, array $autorizacao = array()): string
    {
        $cab = self::semPrefixo($cab);
        $pdf = new \TCPDF('L', 'mm', 'A4', true, 'UTF-8');
        $pdf->SetCreator('Fixar ERP');
        $pdf->SetTitle($titulo . ' ' . (string) ($cab['Id'] ?? ''));
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(8, 8, 8);
        $pdf->SetAutoPageBreak(true, 8);
        $pdf->AddPage();
        self::cabecalho($pdf, $titulo, $empresa, $cab);
        $fcp = self::itens($pdf, array_map(self::semPrefixo(...), $itens), $marca, $simbolo, $cambio);
        self::totais($pdf, $cab, $fcp, $observacaoDaEmpresa, $simbolo, $cambio, $autorizacao);
        return $pdf->Output($nome, 'S');
    }

    /** {documento}-{id}-{primeira palavra da empresa}-{primeira palavra do fornecedor}.pdf (est015/form_func-ajax.php:954, est016/form_func-ajax.php:1035). */
    public static function nome(string $documento, string $id, string $empresa, string $fornecedor): string
    {
        $palavra = static fn (string $nome): string => explode(' ', trim($nome))[0];
        return $documento . '-' . $id . '-' . $palavra($empresa) . '-' . $palavra($fornecedor) . '.pdf';
    }

    private static function semPrefixo(array $linha): array
    {
        return array_combine(array_map(static fn (string $coluna): string => (string) preg_replace('/^T\d+A?_/', '', $coluna), array_keys($linha)), $linha);
    }

    private static function cabecalho(\TCPDF $pdf, string $titulo, array $empresa, array $cab): void
    {
        $v = static fn (array $linha, string $campo): string => trim((string) ($linha[$campo] ?? ''));
        $y = $pdf->GetY();
        // EST015.php:483-520: a empresa à esquerda, o número e o comprador à direita.
        $pdf->SetFont(self::FONTE, 'B', 10);
        $pdf->Cell(190, 5, $v($empresa, 'C004_Nome_Empresa'), 0, 1);
        $pdf->SetFont(self::FONTE, '', 8);
        foreach (array(
            $v($empresa, 'C004_Logradouro') . ', ' . $v($empresa, 'C004_Numero') . ' - ' . $v($empresa, 'C004_Bairro'),
            'Telefone: ' . $v($empresa, 'C004_DDD_Telefone') . '-' . $v($empresa, 'C004_Telefone') . '  Fax: ' . $v($empresa, 'C004_DDD_Fax') . '-' . $v($empresa, 'C004_Fax'),
            'CEP: ' . $v($empresa, 'C004_Cep') . ' ' . $v($empresa, 'D020_Nome_Cidade') . ' - ' . $v($empresa, 'D018_UF'),
            'CNPJ: ' . $v($empresa, 'C004_Cnpj') . '   Inscr. Estadual: ' . $v($empresa, 'C004_Inscricao_Estadual'),
            'E-Mail: ' . $v($empresa, 'C004_E_Mail') . '   Site: ' . $v($empresa, 'C004_Site'),
        ) as $linha) {
            $pdf->Cell(190, 4, $linha, 0, 1);
        }
        $fim = $pdf->GetY();
        $pdf->SetXY(205, $y);
        $pdf->SetFont(self::FONTE, 'B', 14);
        $pdf->MultiCell(84, 6, $titulo . "\nNº " . str_pad($v($cab, 'Id'), 6, '0', STR_PAD_LEFT) . "\n" . self::data($v($cab, 'Data_Emissao')), 1, 'C');
        $pdf->SetX(205);
        $pdf->SetFont(self::FONTE, '', 8);
        $pdf->MultiCell(84, 4, 'COMPRADOR: ' . $v($cab, 'C007_Primeiro_Nome') . "\n" . $v($cab, 'C007_Email') . "\n" . $v($cab, 'C007_DDD_Telefone') . '-' . $v($cab, 'C007_Telefone'), 0, 'L');
        $pdf->SetY(max($fim, $pdf->GetY()) + 2);

        // 522-570: o fornecedor.
        $pdf->SetFont(self::FONTE, 'B', 9);
        $pdf->SetFillColor(173, 216, 230);
        $pdf->Cell(0, 5, 'FORNECEDOR', 1, 1, 'C', true);
        $pdf->SetFont(self::FONTE, '', 8);
        $esquerda = array(
            $v($cab, 'D024_Nome_Empresa'),
            $v($cab, 'D024_Endereco') . ', ' . $v($cab, 'D024_Numero') . ' - ' . $v($cab, 'D024_Bairro'),
            'CEP: ' . $v($cab, 'D024_Cep') . ' ' . $v($cab, 'D020_Nome_Cidade') . ' - ' . $v($cab, 'D018_UF'),
            'CNPJ/CPF: ' . $v($cab, 'D024_Cnpj') . $v($cab, 'D024_Cpf'),
        );
        $direita = array(
            'Incr. Estadual: ' . $v($cab, 'D024_Inscricao_Estadual'),
            'Contato: ' . $v($cab, 'D013_Nome_Contato'),
            'Telefone: ' . (isset($cab['D013_DDD_Telefone_1']) ? $v($cab, 'D013_DDD_Telefone_1') . '-' : '') . $v($cab, 'D013_Telefone_1'),
            'E-mail: ' . $v($cab, 'D013_E_Mail'),
        );
        foreach ($esquerda as $i => $texto) {
            $pdf->Cell(140, 4, $texto, 0, 0, 'L', false, '', 1);
            $pdf->Cell(0, 4, $direita[$i], 0, 1, 'L', false, '', 1);
        }
        $pdf->Ln(2);
    }

    /** EST015.php:572-778: os itens. Devolve a soma do FCP ST, que entra nos totais. */
    private static function itens(\TCPDF $pdf, array $itens, bool $marca, string $simbolo, float $cambio): float
    {
        $colunas = array(array('It', 8, 'C'), array('Código', 26, 'L'), array('Descrição', $marca ? 80 : 102, 'L'));
        if ($marca) {
            $colunas[] = array('Marca', 22, 'L');
        }
        array_push($colunas, array('Und', 10, 'C'), array('NCM', 17, 'C'), array('CFOP', 11, 'C'), array('Quant', 15, 'R'), array('Unitário ' . $simbolo, 22, 'R'),
            array('Total ' . $simbolo, 22, 'R'), array('IPI %', 11, 'R'), array('ICM %', 11, 'R'), array('MVA', 11, 'R'), array('ST ' . $simbolo, 15, 'R'));
        $titulos = static function () use ($pdf, $colunas): void {
            $pdf->SetFont(self::FONTE, 'B', 7);
            $pdf->SetFillColor(173, 216, 230);
            foreach ($colunas as [$titulo, $largura, $alinhar]) {
                $pdf->Cell($largura, 5, $titulo, 1, 0, $alinhar, true);
            }
            $pdf->Ln();
        };
        $titulos();
        $fcp = 0.0;
        foreach ($itens as $item) {
            $fcp += (float) ($item['Valor_FCP_ST'] ?? 0);
            $obs = trim((string) ($item['Observacao'] ?? ''));
            if ($pdf->GetY() + ($obs === '' ? 9 : 13) > $pdf->getPageHeight() - 8) {
                $pdf->AddPage();
                $titulos();
            }
            $codigo = trim((string) ($item['Codigo_Substituto'] ?? ''));
            $valores = array(
                (string) ($item['Item'] ?? ''),
                ($codigo !== '' ? $codigo . ' / ' : '') . (string) ($item['Codigo_Produto'] ?? ''),
                trim((string) ($item['Descricao_Produto'] ?? '') . ' ' . (string) ($item['D049_Modelo'] ?? '')),
            );
            if ($marca) {
                $valores[] = (string) ($item['D082_Marca'] ?? '');
            }
            array_push($valores, (string) ($item['D037_Unidade'] ?? ''), (string) ($item['D005_Classificacao_Fiscal'] ?? ''), (string) ($item['D006_Codigo_CFOP'] ?? ''),
                self::numero($item['Quantidade'] ?? 0), self::numero((float) ($item['Valor_Preco_Sem_Desconto_Unitario'] ?? 0) / $cambio, 5), self::numero((float) ($item['Valor_Total_Preco'] ?? 0) / $cambio),
                self::numero($item['Aliquota_IPI'] ?? 0), number_format((float) ($item['Aliquota_ICMS'] ?? 0), 0, ',', '.'), self::numero($item['ST_VA_Ajustada'] ?? 0),
                self::numero((float) ($item['Valor_ST'] ?? 0) / $cambio));
            $pdf->SetFont(self::FONTE, '', 7);
            foreach ($colunas as $i => [, $largura, $alinhar]) {
                $pdf->Cell($largura, 5, $valores[$i], 'LTR', 0, $alinhar, false, '', 1);
            }
            $pdf->Ln();
            // 690-700: a observação do item e o prazo de entrega, embaixo da descrição.
            $pdf->SetFont(self::FONTE, 'I', 6);
            $pdf->Cell(0, 4, ($obs !== '' ? 'Observação: ' . $obs . '   ' : '') . 'Prazo entrega em dias: ' . trim((string) ($item['Observacao_Entrega'] ?? '')), 'LBR', 1, 'L', false, '', 1);
        }
        $pdf->Ln(2);
        return $fcp;
    }

    /** EST015.php:780-870: os totais e as observações do documento e da empresa e, na OC, a autorização (EST016.php:893-912). */
    private static function totais(\TCPDF $pdf, array $cab, float $fcp, string $observacaoDaEmpresa, string $simbolo, float $cambio, array $autorizacao): void
    {
        $dinheiro = static fn (mixed $valor): string => $simbolo . ' ' . self::numero((float) $valor / $cambio);
        $frete = (string) ($cab['Flag_Frete'] ?? '');
        $linhas = array(
            array('Forma pagamento', (string) ($cab['Forma_Pagamento'] ?? ''), 'Valor produtos', $dinheiro($cab['Valor_Total_Produtos'] ?? 0)),
            array('Frete', self::FRETE[$frete] ?? 'Não informado', 'Valor IPI', $dinheiro($cab['Valor_Total_IPI'] ?? 0)),
            array('Transportadora', (string) ($cab['D022_Nome_Empresa'] ?? ''), 'Valor frete', $dinheiro($cab['Valor_Frete'] ?? 0)),
            array('', '', 'Valor ST', $dinheiro($cab['Valor_ST'] ?? 0)),
        );
        if ($fcp > 0) {
            $linhas[] = array('', '', 'Valor FCP ST', $dinheiro($fcp));
        }
        if (isset($cab['Valor_Desconto_Manual'])) {
            $linhas[] = array('', '', 'Desconto', $dinheiro($cab['Valor_Desconto_Manual']));
        }
        $linhas[] = array('', '', 'Valor ICMS', $dinheiro($cab['Valor_Total_ICMS'] ?? 0));
        $linhas[] = array('', '', 'Valor total', $dinheiro($cab['Valor_Total'] ?? 0));
        foreach ($linhas as [$rotulo, $valor, $rotuloTotal, $total]) {
            $pdf->SetFont(self::FONTE, '', 8);
            $pdf->Cell(32, 5, $rotulo === '' ? '' : $rotulo . ':', 0, 0);
            $pdf->SetFont(self::FONTE, 'B', 8);
            $pdf->Cell(150, 5, $valor, 0, 0, 'L', false, '', 1);
            $pdf->SetFont(self::FONTE, '', 8);
            $pdf->Cell(40, 5, $rotuloTotal . ':', 0, 0, 'R');
            $pdf->SetFont(self::FONTE, 'B', 8);
            $pdf->Cell(0, 5, $total, 0, 1, 'R');
        }
        $observacao = trim((string) ($cab['Observacao'] ?? ''));
        $pdf->Ln(2);
        $pdf->SetFont(self::FONTE, 'B', 9);
        $pdf->Cell(0, 5, 'OBSERVAÇÕES', 'B', 1);
        if ($observacao !== '') {
            $pdf->MultiCell(0, 4, $observacao, 0, 'L');
        }
        if (trim($observacaoDaEmpresa) !== '') {
            $pdf->Ln(2);
            $pdf->SetTextColor(200, 0, 0);
            $pdf->Cell(0, 5, 'Observações:', 0, 1);
            $pdf->SetTextColor(0, 0, 0);
            $pdf->SetFont(self::FONTE, '', 8);
            $pdf->MultiCell(0, 4, trim($observacaoDaEmpresa), 0, 'L');
        }
        if ($autorizacao !== array()) {
            $pdf->Ln(2);
            $pdf->SetFont(self::FONTE, 'B', 8);
            $pdf->Cell(0, 5, 'AUTORIZAÇÃO:', 0, 1);
            $pdf->SetFont(self::FONTE, '', 8);
            $pdf->MultiCell(0, 4, implode("\n", $autorizacao), 0, 'L');
        }
    }

    private static function numero(mixed $valor, int $casas = 2): string
    {
        return number_format((float) $valor, $casas, ',', '.');
    }

    private static function data(string $data): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $data, $m) === 1 ? $m[3] . '/' . $m[2] . '/' . $m[1] : $data;
    }
}
