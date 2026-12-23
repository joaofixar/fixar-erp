<?php

namespace Fx\Prog\Est\Cotacoes;

use Fx\Dominio\Compras\Folha;
use Fx\Framework\Contexto;
use Fx\Prog\Est\Cotacaoprodutos\Itens;

/**
 * Imprimir a cotação: o est015ImprimirOrcamento (src/hardness3/prog/est/est015/form_func-ajax.php:934-997)
 * com o conteúdo do EST015::montarEmailPdf (EST015.php:340-880), na folha comum da compra (Dominio\Compras\Folha).
 * O arquivo sai pela entrega do framework, uma vez só: não há PDF guardado para apagar
 * (o est015DeletarPDFCotacao, 999-1008, procura um nome que o imprimir não grava).
 */
final class Impressao
{
    public const SEM_PDF = 'A impressão da cotação não está disponível nesta base (falta o TCPDF).';
    public const SEM_PARCELAS = 'É necessário preencher a forma de pagamento';
    public const PARCELAS = 'Valor das parcelas não confere com o total do pedido.';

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

        $nome = Folha::nome('cotacao', $cotacao, (string) ($empresa['C004_Nome_Empresa'] ?? ''), (string) ($cab['D024_Nome_Empresa'] ?? ''));
        $pdf = Folha::pdf('Cotação compra', $nome, $empresa, $cab, $itens, $contexto->configuracao('exibirMarcaImpressaoCompra') === 'S', (string) ($empresa['C004_Observacao_Cotacao'] ?? ''));
        return array('ok' => true, 'chave' => $cotacao, 'arquivo' => array('nome' => $nome, 'tipo' => 'application/pdf', 'conteudo' => $pdf));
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
}
