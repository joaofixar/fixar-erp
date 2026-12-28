<?php

namespace Fx\Prog\Est\Ordens;

use Fx\Dominio\Compras\Folha;
use Fx\Framework\Contexto;

/**
 * O PDF da ordem de compra: est016ImprimirPedido (src/hardness3/prog/est/est016/form_func-ajax.php:1014-1075)
 * com o conteúdo do EST016::montarEmailPdf (EST016.php:336-920), na folha comum da compra (Dominio\Compras\Folha).
 */
final class Impressao
{
    public const SEM_PDF = 'O PDF da ordem de compra não está disponível nesta base (falta o TCPDF).';
    public const SEM_PARCELAS = 'É necessário preencher a forma de pagamento';
    public const PARCELAS = 'Valor das parcelas não confere com o total do pedido.';
    public const FALHA = 'Não foi possível ler a ordem de compra.';

    /** @return array{ok: bool, geral?: string, chave?: string, arquivo?: array{nome: string, tipo: string, conteudo: string}} */
    public static function ordem(Contexto $contexto, string $ordem): array
    {
        if (!class_exists(\TCPDF::class)) {
            return array('ok' => false, 'geral' => self::SEM_PDF);
        }
        // Aqui, e não na tela: o anexo do e-mail também passa por este ponto.
        $erro = Conferencia::recusa($contexto, $ordem) ?? self::conferirParcelas($contexto, $ordem);
        if ($erro !== '') {
            return array('ok' => false, 'geral' => $erro);
        }
        $banco = $contexto->banco;
        $empresa = $banco->consultar('SELECT C004_Nome_Empresa, C004_Logradouro, C004_Numero, C004_Bairro, C004_DDD_Telefone, C004_Telefone, C004_DDD_Fax, C004_Fax,'
            . ' C004_Cep, D020_Nome_Cidade, D018_UF, C004_Cnpj, C004_Inscricao_Estadual, C004_E_Mail, C004_Site, C004_Observacao_Ordem_Compra'
            . ' FROM C004 LEFT JOIN D018 ON D018_Id = C004_D018_Id LEFT JOIN D020 ON D020_Id = C004_D020_Id WHERE C004_Id = ?', array($contexto->empresa));
        $cab = $banco->consultar('SELECT T224_Id, T224_Data_Emissao, T224_Prazos(T224_Id) AS T224_Forma_Pagamento, T224_Flag_Frete, T224_Valor_Total_Produtos,'
            . ' T224_Valor_Total_IPI, T224_Valor_Frete, T224_Valor_ICMS_Substituicao_Retencao AS T224_Valor_ST, T224_Valor_Total_ICMS, T224_Valor_Total,'
            . ' IFNULL(T224_Valor_Desconto_Manual, 0) AS T224_Valor_Desconto_Manual, T224_Observacao, T224_Liberou_Alcada_Data, T224_Nome_Status, D024_Nome_Empresa,'
            . ' D024_Endereco, D024_Numero, D024_Bairro, D024_Cep, D020_Nome_Cidade, D018_UF, D024_Cnpj, D024_Cpf, D024_Inscricao_Estadual, D013_Nome_Contato,'
            . " IFNULL(D013_DDD_Telefone_1, '') AS D013_DDD_Telefone_1, D013_Telefone_1, D013_E_Mail, D022_Nome_Empresa, Comprador.C007_Primeiro_Nome,"
            . ' Comprador.C007_Email, Comprador.C007_DDD_Telefone, Comprador.C007_Telefone, Analista.C007_Primeiro_Nome AS Analista,'
            . ' T224A_D044_Id, T224A_Cotacao_Moeda, D044_Id, D044_Moeda, D044_Simbolo'
            . ' FROM T224 LEFT JOIN D013 ON D013_Id = T224_D013_Id LEFT JOIN D024 ON D024_Id = T224_D024_Id LEFT JOIN D020 ON D020_Id = D024_D020_Id'
            . ' LEFT JOIN D018 ON D018_Id = D024_D018_Id LEFT JOIN D022 ON D022_Id = T224_D022_Id LEFT JOIN T224A ON T224A_T224_Id = T224_Id'
            . ' LEFT JOIN D044 ON D044_Id = T224A_D044_Id LEFT JOIN C007 Comprador ON Comprador.C007_Id = T224_C007_Id_Vendedor_Interno'
            . ' LEFT JOIN C007 Analista ON Analista.C007_Id = T224_Liberou_Alcada_C007_Id WHERE T224_Id = ?', array($ordem));
        $itens = $banco->consultar('SELECT T225_Item, T225_Codigo_Substituto, T225_Codigo_Produto, T225_Descricao_Produto, D049_Modelo, T225_Observacao,'
            . ' T225_Observacao_Entrega, D082_Marca, D037_Unidade, D005_Classificacao_Fiscal, D006_Codigo_CFOP, T225_Quantidade,'
            . ' T225_Valor_Preco_Sem_Desconto_Unitario, T225_Valor_Total_Preco, T225_Aliquota_IPI, T225_Aliquota_ICMS, T225_ST_VA_Ajustada,'
            . ' T225_Valor_ICMS_Substituicao_Retencao AS T225_Valor_ST, T225A_Valor_FCP_ST FROM T225 LEFT JOIN D009 ON D009_Id = T225_D009_Id'
            . ' LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D082 ON D082_Id = D049_D082_Id LEFT JOIN D037 ON D037_Id = T225_D037_Id'
            . ' LEFT JOIN D005 ON D005_Id = T225_D005_Id LEFT JOIN D006 ON D006_Id = T225_D006_Id LEFT JOIN T225A ON T225A_T225_Id = T225_Id'
            . " WHERE T225_T224_Id = ? AND T225_Flag_Cancelada != 'S' GROUP BY T225_Id ORDER BY T225_Item, T225_Id", array($ordem));
        if (!is_array($empresa) || !is_array($cab) || !isset($cab[0]) || !is_array($itens)) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $empresa = $empresa[0] ?? array();
        $cab = $cab[0];

        // dadosMoedaOrdemCompra (EST016.php:289-326): a moeda 1 é o real; sem cotação, sai em real.
        $cambio = (float) ($cab['T224A_Cotacao_Moeda'] ?? 0);
        $estrangeira = (int) ($cab['T224A_D044_Id'] ?? 1) > 1 && (int) ($cab['D044_Id'] ?? 0) > 0 && $cambio > 0;
        $simbolo = $estrangeira ? ((string) ($cab['D044_Simbolo'] ?? '') ?: (string) ($cab['D044_Moeda'] ?? '')) : 'R$';
        $autorizacao = array_map('strval', array($cab['Analista'] ?? '', $cab['T224_Liberou_Alcada_Data'] ?? '', $cab['T224_Nome_Status'] ?? ''));

        $nome = Folha::nome('ordem-compra', $ordem, (string) ($empresa['C004_Nome_Empresa'] ?? ''), (string) ($cab['D024_Nome_Empresa'] ?? ''));
        $pdf = Folha::pdf('Ordem compra', $nome, $empresa, $cab, $itens, $contexto->configuracao('exibirMarcaImpressaoCompra') === 'S',
            (string) ($empresa['C004_Observacao_Ordem_Compra'] ?? ''), $simbolo, $estrangeira ? $cambio : 1.0, $autorizacao);
        return array('ok' => true, 'chave' => $ordem, 'arquivo' => array('nome' => $nome, 'tipo' => 'application/pdf', 'conteudo' => $pdf));
    }

    /**
     * form_func-ajax.php:1048-1066 e verificarParcelas (1077-1103): com o CFOP que gera contas
     * (D006_Flag_Gera_Contas R), as parcelas têm de existir e somar o total. Devolve a mensagem, ou vazio.
     */
    public static function conferirParcelas(Contexto $contexto, string $ordem): string
    {
        $linhas = $contexto->banco?->consultar('SELECT D006_Flag_Gera_Contas, T224_Valor_Total, (SELECT SUM(T226_Valor_Parcela) FROM T226 WHERE T226_T224_Id = T224_Id) AS parcelas'
            . ' FROM T224 LEFT JOIN D006 ON D006_Id = T224_D006_Id WHERE T224_Id = ?', array($ordem));
        if (!is_array($linhas) || !isset($linhas[0])) {
            return self::FALHA;
        }
        if (($linhas[0]['D006_Flag_Gera_Contas'] ?? '') !== 'R') {
            return '';
        }
        $parcelas = (float) ($linhas[0]['parcelas'] ?? 0);
        if ($parcelas == 0.0) {
            return self::SEM_PARCELAS;
        }
        return abs($parcelas - (float) ($linhas[0]['T224_Valor_Total'] ?? 0)) > 0.004 ? self::PARCELAS : '';
    }
}
