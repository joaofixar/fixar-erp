<?php

namespace Fx\Dominio\Comex;

/** A Purchase Order em PDF, em inglês e na moeda da PO. O exportador não vê imposto nem custo nacionalizado. */
final class FolhaDaPo
{
    /**
     * @param array<string, mixed> $empresa a C004
     * @param array<string, mixed> $po a T295, com o fornecedor, a moeda e o comprador
     * @param list<array<string, mixed>> $itens a T296, com a unidade e o NCM
     */
    public static function pdf(string $nome, array $empresa, array $po, array $itens): string
    {
        $numero = self::v($po, 'T295_Ordem_Compra') ?: self::v($po, 'T295_Id');
        $pdf = new \TCPDF('P', 'mm', 'A4', true, 'UTF-8');
        $pdf->SetCreator('Fixar ERP');
        $pdf->SetTitle('Purchase Order ' . html_entity_decode($numero, ENT_QUOTES));
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(8, 8, 8);
        $pdf->SetAutoPageBreak(true, 8);
        $pdf->SetFont('dejavusanscondensed', '', 8);
        $pdf->AddPage();
        $pdf->writeHTML(self::cabecalho($numero, $empresa, $po) . self::itens($po, $itens) . self::termos($po));
        return $pdf->Output($nome, 'S');
    }

    /**
     * @param array<string, mixed> $empresa
     * @param array<string, mixed> $po
     */
    private static function cabecalho(string $numero, array $empresa, array $po): string
    {
        $junto = static fn (string $separador, string ...$partes): string => implode($separador, array_filter($partes, static fn (string $parte): bool => $parte !== ''));
        $comprador = array(
            '<b>' . self::v($empresa, 'C004_Nome_Empresa') . '</b>',
            $junto(', ', self::v($empresa, 'C004_Logradouro'), self::v($empresa, 'C004_Numero'), self::v($empresa, 'C004_Bairro')),
            $junto(' - ', self::v($empresa, 'D020_Nome_Cidade'), self::v($empresa, 'D018_UF'), self::v($empresa, 'C004_Cep'), 'BRAZIL'),
            'CNPJ: ' . self::v($empresa, 'C004_Cnpj'),
            'Phone: +55 ' . $junto(' ', self::v($empresa, 'C004_DDD_Telefone'), self::v($empresa, 'C004_Telefone')),
            $junto(' - ', self::v($po, 'Comprador'), self::v($po, 'C007_Email') ?: self::v($empresa, 'C004_E_Mail')),
        );
        $fornecedor = array(
            '<b>' . self::v($po, 'D024_Nome_Empresa') . '</b>',
            $junto(', ', self::v($po, 'D024_Endereco'), self::v($po, 'D024_Numero'), self::v($po, 'D024_Bairro')),
            $junto(' - ', self::v($po, 'D020_Nome_Cidade'), self::v($po, 'D030_Nome_Pais')),
        );
        return '<table cellpadding="3"><tr><td width="65%" style="font-size:16pt"><b>PURCHASE ORDER</b></td><td width="35%" border="1" align="center"><b>No. ' . $numero . '</b><br>Date: ' . self::data($po, 'T295_Data_Emissao') . '</td></tr></table><br><br>'
            . '<table border="1" cellpadding="3"><tr style="background-color:#add8e6"><td><b>BUYER</b></td><td><b>SUPPLIER</b></td></tr>'
            . '<tr><td>' . implode('<br>', $comprador) . '</td><td>' . implode('<br>', $fornecedor) . '</td></tr></table><br><br>';
    }

    /**
     * @param array<string, mixed> $po
     * @param list<array<string, mixed>> $itens
     */
    private static function itens(array $po, array $itens): string
    {
        $moeda = self::v($po, 'D044_Simbolo') ?: self::v($po, 'D044_Moeda');
        $colunas = array(array('#', 4, 'center'), array('Code', 12, 'left'), array('Supplier code', 12, 'left'), array('Description', 27, 'left'), array('HS code', 9, 'center'), array('Unit', 6, 'center'),
            array('Quantity', 9, 'right'), array('Unit price ' . $moeda, 10, 'right'), array('Total ' . $moeda, 11, 'right'));
        $linha = static function (array $valores) use ($colunas): string {
            $celulas = '';
            foreach ($colunas as $i => [, $largura, $alinhar]) {
                $celulas .= '<td width="' . $largura . '%" align="' . $alinhar . '">' . $valores[$i] . '</td>';
            }
            return $celulas . '</tr>';
        };
        // O thead repete em cada página.
        $html = '<table border="1" cellpadding="2" style="font-size:7pt"><thead><tr style="background-color:#add8e6;font-weight:bold">' . $linha(array_column($colunas, 0)) . '</thead>';
        $total = $peso = 0.0;
        foreach ($itens as $i => $item) {
            $total += (float) ($item['T296_Valor_Total_Custo'] ?? 0);
            $peso += (float) ($item['T296_Peso_Kg_Liquido_Total'] ?? 0);
            $html .= '<tr nobr="true">' . $linha(array((string) ($i + 1), self::v($item, 'T296_Codigo_Produto'), self::v($item, 'T296_Codigo_Produto_Fornecedor'), self::v($item, 'T296_Descricao_Produto'), self::v($item, 'D005_Classificacao_Fiscal'),
                self::v($item, 'D037_Unidade'), self::numero($item['T296_Quantidade'] ?? 0, 0, 5), self::numero($item['T296_Valor_Custo_Unitario'] ?? 0, 2, 7), self::numero($item['T296_Valor_Total_Custo'] ?? 0)));
        }
        return $html . '</table><br><br><table cellpadding="1" nobr="true"><tr><td align="right"><b>Total products: ' . $moeda . ' ' . self::numero($total) . '</b></td></tr>'
            . '<tr><td align="right">Transfer fee: ' . $moeda . ' ' . self::numero($po['T295_Transfer_Fe'] ?? 0) . '</td></tr><tr><td align="right">Net weight: ' . self::numero($peso) . ' kg</td></tr></table><br><br>';
    }

    /** @param array<string, mixed> $po */
    private static function termos(array $po): string
    {
        $html = '<table border="1" cellpadding="3">';
        foreach (array(
            'Shipping terms' => self::v($po, 'T295_Shipping_Term'), 'Shipping conditions' => self::v($po, 'T295_Shipping_Condition'), 'Payment terms' => self::v($po, 'T295_Payment_Term'),
            'Shipment date' => self::data($po, 'T295_Data_Embarque'), 'Ship to' => nl2br(self::v($po, 'T295_Ship_To'), false), 'Important remarks' => nl2br(self::v($po, 'T295_Important_Remark'), false),
        ) as $rotulo => $valor) {
            $html .= '<tr><td width="20%"><b>' . $rotulo . '</b></td><td width="80%">' . $valor . '</td></tr>';
        }
        return $html . '</table>';
    }

    /** @param array<string, mixed> $linha */
    private static function v(array $linha, string $campo): string
    {
        return htmlspecialchars(trim((string) ($linha[$campo] ?? '')), ENT_QUOTES);
    }

    /** O mês por extenso: 01/12 é janeiro para uns e dezembro para outros. */
    private static function data(array $linha, string $campo): string
    {
        $data = (string) ($linha[$campo] ?? '');
        return $data === '' || str_starts_with($data, '0000') ? '' : date('d M Y', (int) strtotime($data));
    }

    /** No formato inglês, sem os zeros que passam de $minimo casas. */
    private static function numero(mixed $valor, int $minimo = 2, int $maximo = 2): string
    {
        [$inteiro, $casas] = explode('.', number_format((float) $valor, max(1, $maximo)));
        $casas = str_pad(rtrim($casas, '0'), $minimo, '0');
        return $casas === '' ? $inteiro : $inteiro . '.' . $casas;
    }
}
