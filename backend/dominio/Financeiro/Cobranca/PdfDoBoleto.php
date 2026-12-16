<?php

namespace Fx\Dominio\Financeiro\Cobranca;

use Fx\Framework\Banco\Conexao;

/**
 * O boleto em PDF (TCPDF), no lugar do hardness/boleto/gerar_boleto.php e dos layouts de cada banco:
 * recibo do pagador em cima e a ficha de compensação embaixo, com o código de barras
 * intercalado 2 de 5 (I25) nas medidas da FEBRABAN. Um boleto por página.
 */
final class PdfDoBoleto
{
    private const FONTE = 'dejavusanscondensed';
    /** O dígito do código do banco impresso ao lado do número (001-9, 033-7, 341-7). */
    private const DV_DO_BANCO = array('001' => '9', '033' => '7', '341' => '7');
    public const SEM_PDF = 'O PDF do boleto não está disponível nesta base (falta o TCPDF).';
    public const NAO_ACHADO = 'Boleto não encontrado nesta empresa.';

    /**
     * @param list<string> $boletos ids da T117
     * @return array{nome: string, pdf: string}|string o PDF, ou a mensagem do que impediu
     */
    public static function gerar(Conexao $db, int $empresa, array $boletos): array|string
    {
        if (!class_exists(\TCPDF::class)) {
            return self::SEM_PDF;
        }
        $pdf = new \TCPDF('P', 'mm', 'A4', true, 'UTF-8');
        $pdf->SetCreator('Fixar ERP');
        $pdf->SetTitle('Boleto');
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(10, 10, 10);
        $pdf->SetAutoPageBreak(false);
        $nomes = array();
        foreach ($boletos as $id) {
            $dados = self::dados($db, $empresa, (string) $id);
            if ($dados === null) {
                return self::NAO_ACHADO;
            }
            self::pagina($pdf, $dados);
            $nomes[] = $dados['documento'] !== '' ? $dados['documento'] : (string) $id;
        }
        $nome = count($nomes) === 1 ? 'boleto-' . preg_replace('/[^A-Za-z0-9_-]+/', '-', $nomes[0]) . '.pdf' : 'boletos.pdf';
        return array('nome' => $nome, 'pdf' => $pdf->Output($nome, 'S'));
    }

    /** Os campos do boleto, já no formato de impressão; null quando o boleto não é da empresa. */
    public static function dados(Conexao $db, int $empresa, string $id): ?array
    {
        if (!ctype_digit($id)) {
            return null;
        }
        $l = $db->consultar(
            'SELECT T117.*, T117A_Mensagem_Juros_Multa, T002_Numero_Duplicata, T002_Id, D024_Nome_Empresa, D024_Flag_Pessoa_Fisica_Juridica, D024_Cnpj, D024_Cpf,'
            . ' D024_Endereco, D024_Numero, D024_Complemento, D024_Bairro, D024_Cep, D020.D020_Nome_Cidade, D018_UF, C004_Nome_Empresa, C004_Cnpj,'
            . ' C004_Logradouro, C004_Numero, C004_Bairro, C004_Cep, CE.D020_Nome_Cidade AS Cidade_Empresa, D007.*, D062_Numero_Banco, D062_Nome_Banco'
            . ' FROM T117 LEFT JOIN T117A ON T117A_T117_Id = T117_Id LEFT JOIN T002 ON T002_Id = T117_T002_Id'
            . ' LEFT JOIN D024 ON D024_Id = T117_D024_Id LEFT JOIN D020 ON D020_Id = D024_D020_Id LEFT JOIN D018 ON D018_Id = D020_D018_Id'
            . ' LEFT JOIN C004 ON C004_Id = T117_C004_Id LEFT JOIN D020 CE ON CE.D020_Id = C004_D020_Id'
            . ' LEFT JOIN D007 ON D007_Id = T117_D007_Id LEFT JOIN D062 ON D062_Id = D007_D062_Id'
            . ' WHERE T117_Id = ? AND T117_C004_Id = ?',
            array($id, $empresa),
        );
        if (!is_array($l) || !isset($l[0])) {
            return null;
        }
        $l = $l[0];
        $t = static fn (string $c): string => trim((string) ($l[$c] ?? ''));
        $conta = Conta::daLinha($l);
        $banco = Bancos::do($conta->banco);
        $barras = preg_replace('/\D/', '', $t('T117_Codigo_Barras')) ?? '';
        $data = static fn (string $d): string => preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $d, $p) === 1 && $p[1] !== '0000' ? $p[3] . '/' . $p[2] . '/' . $p[1] : '';
        $documentoPagador = $t('D024_Flag_Pessoa_Fisica_Juridica') === 'F' ? $t('D024_Cpf') : $t('D024_Cnpj');
        $endereco = trim($t('D024_Endereco') . ($t('D024_Numero') !== '' ? ', ' . $t('D024_Numero') : '') . ($t('D024_Complemento') !== '' ? ' ' . $t('D024_Complemento') : ''));
        $cidade = trim($t('D024_Bairro') . ' · ' . $t('D020_Nome_Cidade') . ($t('D018_UF') !== '' ? '/' . $t('D018_UF') : '') . ($t('D024_Cep') !== '' ? ' · CEP ' . $t('D024_Cep') : ''), ' ·');
        $instrucoes = array_values(array_filter(array_map('trim', array_merge(
            array($t('T117A_Mensagem_Juros_Multa')),
            preg_split('/\r\n|\r|\n/', $t('T117_Instrucoes')) ?: array(),
        ))));
        return array(
            'banco' => $conta->banco,
            'bancoComDv' => $conta->banco . (isset(self::DV_DO_BANCO[$conta->banco]) ? '-' . self::DV_DO_BANCO[$conta->banco] : ''),
            'nomeBanco' => $banco?->nome() ?? $t('D062_Nome_Banco'),
            'local' => $banco?->localDePagamento() ?? 'PAGÁVEL EM QUALQUER BANCO ATÉ O VENCIMENTO',
            'linha' => $t('T117_Linha_Digitavel'),
            'barras' => $barras,
            'vencimento' => $data($t('T117_Data_Vencimento')),
            'emissao' => $data($t('T117_Data_Emissao')),
            'valor' => number_format((float) $t('T117_Valor_Total'), 2, ',', '.'),
            'documento' => $t('T002_Numero_Duplicata'),
            'nossoNumero' => $banco !== null ? $banco->nossoNumeroImpresso($conta, $t('T117_Nosso_Numero')) : $t('T117_Nosso_Numero'),
            'agenciaCodigo' => $banco?->agenciaCodigo($conta) ?? ($conta->agencia . ' / ' . $conta->conta),
            'carteira' => $conta->carteira,
            'especieDoc' => $t('T117_Especie_Documento') !== '' ? $t('T117_Especie_Documento') : 'DM',
            'especie' => $t('T117_Especie') !== '' ? $t('T117_Especie') : 'R$',
            'aceite' => $t('T117_Aceite') === 'S' ? 'S' : 'N',
            'beneficiario' => $t('C004_Nome_Empresa'),
            'cnpjBeneficiario' => $t('C004_Cnpj'),
            'enderecoBeneficiario' => trim($t('C004_Logradouro') . ($t('C004_Numero') !== '' ? ', ' . $t('C004_Numero') : '') . ' · ' . $t('C004_Bairro') . ' · ' . $t('Cidade_Empresa'), ' ·'),
            'pagador' => $t('D024_Nome_Empresa'),
            'documentoPagador' => $documentoPagador,
            'enderecoPagador' => $endereco,
            'cidadePagador' => $cidade,
            'instrucoes' => $instrucoes,
            'cancelado' => $t('T117_Flag_Cancelado') === 'S',
        );
    }

    private static function pagina(\TCPDF $pdf, array $d): void
    {
        $pdf->AddPage();
        $pdf->SetLineWidth(0.2);
        $pdf->SetTextColor(0, 0, 0);
        // Recibo do pagador.
        self::cabecalho($pdf, 10, $d, 'Recibo do Pagador');
        $y = 22;
        self::campo($pdf, 10, $y, 110, 'Beneficiário', $d['beneficiario'] . ($d['cnpjBeneficiario'] !== '' ? ' · CNPJ ' . $d['cnpjBeneficiario'] : ''));
        self::campo($pdf, 120, $y, 40, 'Agência / Código do beneficiário', $d['agenciaCodigo']);
        self::campo($pdf, 160, $y, 40, 'Vencimento', $d['vencimento'], true);
        $y += 9;
        self::campo($pdf, 10, $y, 110, 'Pagador', $d['pagador'] . ($d['documentoPagador'] !== '' ? ' · ' . $d['documentoPagador'] : ''));
        self::campo($pdf, 120, $y, 40, 'Nosso número', $d['nossoNumero']);
        self::campo($pdf, 160, $y, 40, 'Valor do documento', $d['valor'], true);
        $y += 9;
        self::campo($pdf, 10, $y, 50, 'Número do documento', $d['documento']);
        self::campo($pdf, 60, $y, 30, 'Data do documento', $d['emissao']);
        self::campo($pdf, 90, $y, 30, 'Espécie', $d['especie']);
        self::campo($pdf, 120, $y, 80, 'Autenticação mecânica', '');
        $pdf->SetFont(self::FONTE, '', 7);
        $pdf->SetXY(10, $y + 11);
        $pdf->Cell(190, 4, 'Recebimento através do cheque só terá validade após a compensação.', 0, 0, 'L');
        if ($d['cancelado']) {
            self::carimbo($pdf, 60, 'BOLETO CANCELADO');
        }

        // Corte.
        $pdf->SetLineStyle(array('width' => 0.2, 'dash' => '2,2'));
        $pdf->Line(10, 85, 200, 85);
        $pdf->SetLineStyle(array('width' => 0.2, 'dash' => 0));
        $pdf->SetFont(self::FONTE, '', 6);
        $pdf->Text(170, 82, 'Corte na linha pontilhada');

        // Ficha de compensação.
        self::cabecalho($pdf, 92, $d, $d['linha']);
        $y = 104;
        self::campo($pdf, 10, $y, 140, 'Local de pagamento', $d['local']);
        self::campo($pdf, 150, $y, 50, 'Vencimento', $d['vencimento'], true);
        $y += 9;
        self::campo($pdf, 10, $y, 140, 'Beneficiário', $d['beneficiario'] . ($d['cnpjBeneficiario'] !== '' ? ' · CNPJ ' . $d['cnpjBeneficiario'] : '') . ($d['enderecoBeneficiario'] !== '' ? ' · ' . $d['enderecoBeneficiario'] : ''));
        self::campo($pdf, 150, $y, 50, 'Agência / Código do beneficiário', $d['agenciaCodigo'], true);
        $y += 9;
        self::campo($pdf, 10, $y, 28, 'Data do documento', $d['emissao']);
        self::campo($pdf, 38, $y, 40, 'Número do documento', $d['documento']);
        self::campo($pdf, 78, $y, 20, 'Espécie doc.', $d['especieDoc']);
        self::campo($pdf, 98, $y, 12, 'Aceite', $d['aceite']);
        self::campo($pdf, 110, $y, 40, 'Data processamento', $d['emissao']);
        self::campo($pdf, 150, $y, 50, 'Nosso número', $d['nossoNumero'], true);
        $y += 9;
        self::campo($pdf, 10, $y, 28, 'Uso do banco', '');
        self::campo($pdf, 38, $y, 20, 'Carteira', $d['carteira']);
        self::campo($pdf, 58, $y, 20, 'Espécie', $d['especie']);
        self::campo($pdf, 78, $y, 32, 'Quantidade', '');
        self::campo($pdf, 110, $y, 40, 'Valor', '');
        self::campo($pdf, 150, $y, 50, '(=) Valor do documento', $d['valor'], true);
        $y += 9;
        // Instruções à esquerda, deduções e acréscimos à direita.
        $pdf->Rect(10, $y, 140, 45);
        $pdf->SetFont(self::FONTE, '', 6);
        $pdf->Text(11, $y + 0.5, 'Instruções (texto de responsabilidade do beneficiário)');
        $pdf->SetFont(self::FONTE, '', 8);
        $pdf->SetXY(11, $y + 4);
        $pdf->MultiCell(138, 40, implode("\n", array_slice($d['instrucoes'], 0, 8)), 0, 'L');
        foreach (array('(-) Desconto / abatimento', '(-) Outras deduções', '(+) Mora / multa', '(+) Outros acréscimos', '(=) Valor cobrado') as $n => $rotulo) {
            self::campo($pdf, 150, $y + $n * 9, 50, $rotulo, '');
        }
        $y += 45;
        $pdf->Rect(10, $y, 190, 18);
        $pdf->SetFont(self::FONTE, '', 6);
        $pdf->Text(11, $y + 0.5, 'Pagador');
        $pdf->SetFont(self::FONTE, '', 8);
        $pdf->SetXY(11, $y + 3.5);
        $pdf->MultiCell(188, 14, $d['pagador'] . ($d['documentoPagador'] !== '' ? ' · CPF/CNPJ ' . $d['documentoPagador'] : '') . "\n" . $d['enderecoPagador'] . "\n" . $d['cidadePagador'], 0, 'L');
        $y += 20;
        $pdf->SetFont(self::FONTE, '', 6);
        $pdf->Text(150, $y, 'Autenticação mecânica · Ficha de Compensação');
        if (strlen($d['barras']) === 44) {
            // FEBRABAN: barra fina de 0,254 mm (proporção 1:3), altura 13 mm.
            $pdf->write1DBarcode($d['barras'], 'I25', 10, $y + 4, 103, 13, 0.254, array('stretch' => false, 'padding' => 0, 'fgcolor' => array(0, 0, 0)));
        }
        if ($d['cancelado']) {
            self::carimbo($pdf, 170, 'BOLETO CANCELADO');
        }
    }

    private static function cabecalho(\TCPDF $pdf, float $y, array $d, string $direita): void
    {
        $pdf->SetFont(self::FONTE, 'B', 12);
        $pdf->SetXY(10, $y);
        $pdf->Cell(55, 10, $d['nomeBanco'], 'B', 0, 'L');
        $pdf->SetFont(self::FONTE, 'B', 14);
        $pdf->Cell(22, 10, $d['bancoComDv'], 'LRB', 0, 'C');
        $pdf->SetFont(self::FONTE, 'B', strlen($direita) > 30 ? 10.5 : 10);
        // A linha digitável encolhe para caber na largura, nunca invade o número do banco.
        $pdf->Cell(113, 10, $direita, 'B', 0, 'R', false, '', 1);
    }

    private static function campo(\TCPDF $pdf, float $x, float $y, float $largura, string $rotulo, string $valor, bool $direita = false): void
    {
        $pdf->Rect($x, $y, $largura, 9);
        $pdf->SetFont(self::FONTE, '', 6);
        $pdf->Text($x + 1, $y + 0.5, $rotulo);
        $pdf->SetFont(self::FONTE, $direita ? 'B' : '', 9);
        $pdf->SetXY($x + 1, $y + 3.8);
        $pdf->Cell($largura - 2, 4.5, $valor, 0, 0, $direita ? 'R' : 'L', false, '', 1);
    }

    private static function carimbo(\TCPDF $pdf, float $y, string $texto): void
    {
        $pdf->SetFont(self::FONTE, 'B', 28);
        $pdf->SetTextColor(200, 0, 0);
        $pdf->SetXY(10, $y);
        $pdf->Cell(190, 12, $texto, 0, 0, 'C');
        $pdf->SetTextColor(0, 0, 0);
    }
}
