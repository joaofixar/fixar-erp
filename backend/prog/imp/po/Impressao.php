<?php

namespace Fx\Prog\Imp\Po;

use Fx\Dominio\Comex\FolhaDaPo;
use Fx\Dominio\Compras\Folha;
use Fx\Framework\Contexto;

/**
 * O PDF da PO para o exportador (imp005Imprimir, content.php:91-119). No Hardness o desenho é um modelo low-code guardado
 * só no banco de produção: aqui a folha tem o que a ficha e os itens da PO têm.
 */
final class Impressao
{
    public const SEM_PDF = 'O PDF da PO não está disponível nesta base (falta o TCPDF).';
    public const FALHA = 'Não foi possível ler a PO.';

    /** @return array{ok: bool, geral?: string, chave?: string, arquivo?: array{nome: string, tipo: string, conteudo: string}} */
    public static function po(Contexto $contexto, string $po): array
    {
        if (!class_exists(\TCPDF::class)) {
            return array('ok' => false, 'geral' => self::SEM_PDF);
        }
        $banco = $contexto->banco;
        $cabecalho = $banco?->consultar(
            "SELECT 'fx_po_impressao' AS fx_origem, T295_Id, T295_Ordem_Compra, T295_Data_Emissao, T295_Data_Embarque, IFNULL(T295_Flag_Status, 0) AS T295_Flag_Status, T295_Valor_Total, T295_Liberou_Alcada_Valor_Total,"
            . ' T295_Shipping_Term, T295_Shipping_Condition, T295_Payment_Term, T295_Transfer_Fe, T295_Important_Remark, T295_Ship_To,'
            . ' D024_Nome_Empresa, D024_Endereco, D024_Numero, D024_Bairro, D020_Nome_Cidade, D030_Nome_Pais, D044_Moeda, D044_Simbolo, C007_Primeiro_Nome AS Comprador, C007_Email'
            . ' FROM T295 LEFT JOIN D024 ON D024_Id = T295_D024_Id LEFT JOIN D020 ON D020_Id = D024_D020_Id LEFT JOIN D030 ON D030_Id = D024_D030_Id'
            . ' LEFT JOIN D044 ON D044_Id = T295_D044_Id LEFT JOIN C007 ON C007_Id = T295_C007_Id WHERE T295_Id = ? AND T295_C004_Id = ?',
            array($po, $contexto->empresa)
        );
        if (!is_array($cabecalho) || !isset($cabecalho[0])) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $motivo = Status::recusaImprimir($cabecalho[0]);
        if ($motivo !== null) {
            return array('ok' => false, 'geral' => $motivo);
        }
        $itens = $banco->consultar(
            "SELECT 'fx_po_impressao_itens' AS fx_origem, T296_Codigo_Produto, T296_Codigo_Produto_Fornecedor, T296_Descricao_Produto, T296_Quantidade, T296_Valor_Custo_Unitario, T296_Valor_Total_Custo,"
            . ' T296_Peso_Kg_Liquido_Total, D037_Unidade, D005_Classificacao_Fiscal FROM T296 LEFT JOIN D037 ON D037_Id = T296_D037_Id LEFT JOIN D005 ON D005_Id = T296_D005_Id WHERE T296_T295_Id = ? ORDER BY T296_Id',
            array($po)
        );
        $empresa = $banco->consultar(
            'SELECT C004_Nome_Empresa, C004_Logradouro, C004_Numero, C004_Bairro, C004_Cep, D020_Nome_Cidade, D018_UF, C004_DDD_Telefone, C004_Telefone, C004_Cnpj, C004_E_Mail'
            . ' FROM C004 LEFT JOIN D018 ON D018_Id = C004_D018_Id LEFT JOIN D020 ON D020_Id = C004_D020_Id WHERE C004_Id = ?',
            array($contexto->empresa)
        );
        if (!is_array($itens) || !is_array($empresa)) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $empresa = $empresa[0] ?? array();
        $nome = Folha::nome('purchase-order', $po, (string) ($empresa['C004_Nome_Empresa'] ?? ''), (string) ($cabecalho[0]['D024_Nome_Empresa'] ?? ''));
        return array('ok' => true, 'chave' => $po, 'arquivo' => array('nome' => $nome, 'tipo' => 'application/pdf', 'conteudo' => FolhaDaPo::pdf($nome, $empresa, $cabecalho[0], $itens)));
    }
}
