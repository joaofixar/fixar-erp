<?php

namespace Fx\Prog\Est\Cotacoes;

use Fx\Framework\Contexto;
use Fx\Prog\Est\Cotacaoprodutos\Itens;

/**
 * Imprimir a cotação: o est015ImprimirOrcamento (src/hardness3/prog/est/est015/form_func-ajax.php:934-997)
 * com o conteúdo do EST015::montarEmailPdf (EST015.php:340-880), em PDF pelo TCPDF no lugar do HTML no
 * wkhtmltopdf. Empresa, comprador, fornecedor, itens, totais e observações.
 * Diferenças: folha deitada (as 14 colunas não cabem em pé sem o HTML encolher a letra); sem o logo e
 * sem a foto do produto (exibirFotoImpressaoCompra); sem a assinatura "Hardness Sistemas" no rodapé.
 * O arquivo sai pela entrega do framework, uma vez só: não há PDF guardado para apagar
 * (o est015DeletarPDFCotacao, 999-1008, procura um nome que o imprimir não grava).
 */
final class Impressao
{
    private const FONTE = 'dejavusanscondensed';
    public const SEM_PDF = 'A impressão da cotação não está disponível nesta base (falta o TCPDF).';
    public const SEM_PARCELAS = 'É necessário preencher a forma de pagamento';
    public const PARCELAS = 'Valor das parcelas não confere com o total do pedido.';
    /** form.php e EST015.php:808-826. */
    private const FRETE = array('' => '', '0' => 'Por conta do emitente', '1' => 'Por conta do destinatário', '2' => 'Terceiros', '9' => 'Sem frete');

    /** @return array{ok: bool, geral?: string, chave?: string, arquivo?: array{nome: string, tipo: string, conteudo: string}} */
    public static function cotacao(Contexto $contexto, string $cotacao): array
    {
        if (!class_exists(\TCPDF::class)) {
            return array('ok' => false, 'geral' => self::SEM_PDF);
        }
        $erro = self::conferirParcelas($contexto, $cotacao);
        if ($erro !== '') {
            return array('ok' => false, 'geral' => $erro);
        }
        $banco = $contexto->banco;
        $empresa = $banco->consultar('SELECT C004_Nome_Empresa, C004_Logradouro, C004_Numero, C004_Bairro, C004_DDD_Telefone, C004_Telefone, C004_DDD_Fax, C004_Fax,'
            . ' C004_Cep, D020_Nome_Cidade, D018_UF, C004_Cnpj, C004_Inscricao_Estadual, C004_E_Mail, C004_Site, C004_Observacao_Cotacao'
            . ' FROM C004 LEFT JOIN D018 ON D018_Id = C004_D018_Id LEFT JOIN D020 ON D020_Id = C004_D020_Id WHERE C004_Id = ' . $contexto->empresa);
        $cab = $banco->consultar('SELECT T218_Id, T218_Data_Emissao, T218_Forma_Pagamento, T218_Flag_Frete, T218_Valor_Total_Produtos, T218_Valor_Total_IPI,'
            . ' T218_Valor_Frete, T218_Valor_ST, T218_Valor_Total_ICMS, T218_Valor_Total, T218_Observacao, D024_Nome_Empresa, D024_Endereco, D024_Numero,'
            . ' D024_Bairro, D024_Cep, D020_Nome_Cidade, D018_UF, D024_Cnpj, D024_Cpf, D024_Inscricao_Estadual, D013_Nome_Contato, D013_Telefone_1,'
            . ' D013_E_Mail, D022_Nome_Empresa, C007_Primeiro_Nome, C007_Email, C007_DDD_Telefone, C007_Telefone'
            . ' FROM T218 LEFT JOIN D013 ON D013_Id = T218_D013_Id LEFT JOIN D024 ON D024_Id = T218_D024_Id LEFT JOIN D020 ON D020_Id = D024_D020_Id'
            . ' LEFT JOIN D018 ON D018_Id = D024_D018_Id LEFT JOIN D022 ON D022_Id = T218_D022_Id LEFT JOIN C007 ON C007_Id = T218_C007_Id_Vendedor_Interno'
            . ' WHERE T218_Id = ' . $cotacao);
        $itens = $banco->consultar('SELECT T219_Item, T219_Codigo_Substituto, T219_Codigo_Produto, T219_Descricao_Produto, D049_Modelo, T219_Observacao,'
            . ' T219_Observacao_Entrega, D082_Marca, D037_Unidade, D005_Classificacao_Fiscal, D006_Codigo_CFOP, T219_Quantidade,'
            . ' T219_Valor_Preco_Sem_Desconto_Unitario, T219_Valor_Total_Preco, T219_Aliquota_IPI, T219_Aliquota_ICMS, T219_ST_VA_Ajustada, T219_Valor_ST,'
            . ' T219A_Valor_FCP_ST FROM T219 LEFT JOIN D009 ON D009_Id = T219_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id'
            . ' LEFT JOIN D082 ON D082_Id = D049_D082_Id LEFT JOIN D037 ON D037_Id = T219_D037_Id LEFT JOIN D005 ON D005_Id = T219_D005_Id'
            . ' LEFT JOIN D006 ON D006_Id = T219_D006_Id LEFT JOIN T219A ON T219A_T219_Id = T219_Id WHERE T219_T218_Id = ' . $cotacao
            . ' GROUP BY T219_Id ORDER BY T219_Item, T219_Id');
        if (!is_array($cab) || !isset($cab[0]) || !is_array($itens)) {
            return array('ok' => false, 'geral' => Itens::NAO_ACHADO);
        }
        $cab = $cab[0];
        $empresa = is_array($empresa) ? ($empresa[0] ?? array()) : array();

        $pdf = new \TCPDF('L', 'mm', 'A4', true, 'UTF-8');
        $pdf->SetCreator('Fixar ERP');
        $pdf->SetTitle('Cotação ' . $cotacao);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(8, 8, 8);
        $pdf->SetAutoPageBreak(true, 8);
        $pdf->AddPage();
        self::cabecalho($pdf, $empresa, $cab);
        $fcp = self::itens($pdf, $itens, $contexto->configuracao('exibirMarcaImpressaoCompra') === 'S');
        self::totais($pdf, $cab, $fcp, (string) ($empresa['C004_Observacao_Cotacao'] ?? ''));

        // form_func-ajax.php:954: cotacao-{id}-{primeira palavra da empresa}-{primeira palavra do fornecedor}.pdf.
        $palavra = static fn (string $nome): string => explode(' ', trim($nome))[0];
        $nome = 'cotacao-' . $cotacao . '-' . $palavra((string) ($empresa['C004_Nome_Empresa'] ?? '')) . '-' . $palavra((string) ($cab['D024_Nome_Empresa'] ?? '')) . '.pdf';
        return array('ok' => true, 'chave' => $cotacao, 'arquivo' => array('nome' => $nome, 'tipo' => 'application/pdf', 'conteudo' => $pdf->Output($nome, 'S')));
    }

    /**
     * form_func-ajax.php:973-987: com o CFOP que gera contas (D006_Flag_Gera_Contas R), as parcelas têm de
     * existir e somar o total. Devolve a mensagem, ou vazio.
     */
    public static function conferirParcelas(Contexto $contexto, string $cotacao): string
    {
        $linhas = $contexto->banco?->consultar('SELECT D006_Flag_Gera_Contas, T218_Valor_Total, (SELECT SUM(T220_Valor_Parcela) FROM T220 WHERE T220_T218_Id = T218_Id) AS parcelas'
            . ' FROM T218 LEFT JOIN D006 ON D006_Id = T218_D006_Id WHERE T218_Id = ' . $cotacao);
        $linha = is_array($linhas) ? ($linhas[0] ?? array()) : array();
        if (($linha['D006_Flag_Gera_Contas'] ?? '') !== 'R') {
            return '';
        }
        $parcelas = (float) ($linha['parcelas'] ?? 0);
        if ($parcelas == 0.0) {
            return self::SEM_PARCELAS;
        }
        return abs($parcelas - (float) ($linha['T218_Valor_Total'] ?? 0)) > 0.004 ? self::PARCELAS : '';
    }

    private static function cabecalho(\TCPDF $pdf, array $empresa, array $cab): void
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
        $pdf->MultiCell(84, 6, "Cotação compra\nNº " . str_pad($v($cab, 'T218_Id'), 6, '0', STR_PAD_LEFT) . "\n" . self::data($v($cab, 'T218_Data_Emissao')), 1, 'C');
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
            'Telefone: ' . $v($cab, 'D013_Telefone_1'),
            'E-mail: ' . $v($cab, 'D013_E_Mail'),
        );
        foreach ($esquerda as $i => $texto) {
            $pdf->Cell(140, 4, $texto, 0, 0, 'L', false, '', 1);
            $pdf->Cell(0, 4, $direita[$i], 0, 1, 'L', false, '', 1);
        }
        $pdf->Ln(2);
    }

    /** 572-778: os itens. Devolve a soma do FCP ST, que entra nos totais. */
    private static function itens(\TCPDF $pdf, array $itens, bool $marca): float
    {
        $colunas = array(array('It', 8, 'C'), array('Código', 26, 'L'), array('Descrição', $marca ? 80 : 102, 'L'));
        if ($marca) {
            $colunas[] = array('Marca', 22, 'L');
        }
        array_push($colunas, array('Und', 10, 'C'), array('NCM', 17, 'C'), array('CFOP', 11, 'C'), array('Quant', 15, 'R'), array('Unitário R$', 22, 'R'),
            array('Total R$', 22, 'R'), array('IPI %', 11, 'R'), array('ICM %', 11, 'R'), array('MVA', 11, 'R'), array('ST R$', 15, 'R'));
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
            $fcp += (float) ($item['T219A_Valor_FCP_ST'] ?? 0);
            $obs = trim((string) ($item['T219_Observacao'] ?? ''));
            if ($pdf->GetY() + ($obs === '' ? 9 : 13) > $pdf->getPageHeight() - 8) {
                $pdf->AddPage();
                $titulos();
            }
            $codigo = trim((string) ($item['T219_Codigo_Substituto'] ?? ''));
            $valores = array(
                (string) ($item['T219_Item'] ?? ''),
                ($codigo !== '' ? $codigo . ' / ' : '') . (string) ($item['T219_Codigo_Produto'] ?? ''),
                trim((string) ($item['T219_Descricao_Produto'] ?? '') . ' ' . (string) ($item['D049_Modelo'] ?? '')),
            );
            if ($marca) {
                $valores[] = (string) ($item['D082_Marca'] ?? '');
            }
            array_push($valores, (string) ($item['D037_Unidade'] ?? ''), (string) ($item['D005_Classificacao_Fiscal'] ?? ''), (string) ($item['D006_Codigo_CFOP'] ?? ''),
                self::numero($item['T219_Quantidade'] ?? 0), self::numero($item['T219_Valor_Preco_Sem_Desconto_Unitario'] ?? 0, 5), self::numero($item['T219_Valor_Total_Preco'] ?? 0),
                self::numero($item['T219_Aliquota_IPI'] ?? 0), number_format((float) ($item['T219_Aliquota_ICMS'] ?? 0), 0, ',', '.'), self::numero($item['T219_ST_VA_Ajustada'] ?? 0),
                self::numero($item['T219_Valor_ST'] ?? 0));
            $pdf->SetFont(self::FONTE, '', 7);
            foreach ($colunas as $i => [, $largura, $alinhar]) {
                $pdf->Cell($largura, 5, $valores[$i], 'LTR', 0, $alinhar, false, '', 1);
            }
            $pdf->Ln();
            // 690-700: a observação do item e o prazo de entrega, embaixo da descrição.
            $pdf->SetFont(self::FONTE, 'I', 6);
            $pdf->Cell(0, 4, ($obs !== '' ? 'Observação: ' . $obs . '   ' : '') . 'Prazo entrega em dias: ' . trim((string) ($item['T219_Observacao_Entrega'] ?? '')), 'LBR', 1, 'L', false, '', 1);
        }
        $pdf->Ln(2);
        return $fcp;
    }

    /** 780-870: os totais e as observações da cotação e da empresa. */
    private static function totais(\TCPDF $pdf, array $cab, float $fcp, string $observacaoDaEmpresa): void
    {
        $frete = (string) ($cab['T218_Flag_Frete'] ?? '');
        $linhas = array(
            array('Forma pagamento', (string) ($cab['T218_Forma_Pagamento'] ?? ''), 'Valor produtos', 'R$ ' . self::numero($cab['T218_Valor_Total_Produtos'] ?? 0)),
            array('Frete', self::FRETE[$frete] ?? 'Não informado', 'Valor IPI', 'R$ ' . self::numero($cab['T218_Valor_Total_IPI'] ?? 0)),
            array('Transportadora', (string) ($cab['D022_Nome_Empresa'] ?? ''), 'Valor frete', 'R$ ' . self::numero($cab['T218_Valor_Frete'] ?? 0)),
            array('', '', 'Valor ST', 'R$ ' . self::numero($cab['T218_Valor_ST'] ?? 0)),
        );
        if ($fcp > 0) {
            $linhas[] = array('', '', 'Valor FCP ST', 'R$ ' . self::numero($fcp));
        }
        $linhas[] = array('', '', 'Valor ICMS', 'R$ ' . self::numero($cab['T218_Valor_Total_ICMS'] ?? 0));
        $linhas[] = array('', '', 'Valor total', 'R$ ' . self::numero($cab['T218_Valor_Total'] ?? 0));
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
        $observacao = trim((string) ($cab['T218_Observacao'] ?? ''));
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
