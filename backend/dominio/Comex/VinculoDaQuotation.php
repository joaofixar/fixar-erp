<?php

namespace Fx\Dominio\Comex;

/**
 * De que orçamento ou pedido de venda saiu cada item da Quotation: o da própria T294 e os que foram juntados nele
 * (fx_quotation_junta, ADR 0074). O orçamento que virou pedido vale pelo pedido, como no est019/grid.php:1530.
 */
final class VinculoDaQuotation
{
    /** As T004 que já estão em Quotation. */
    public const ORCAMENTOS = "SELECT T294_T004_Id FROM T294 WHERE T294_T004_Id > 0 UNION SELECT origem FROM fx_quotation_junta JOIN T294 ON T294_Id = item WHERE tabela = 'T004'";

    /** Cada T294 (fx_item) com as T006 (fx_pedido) dela. */
    public const ITENS = 'SELECT T294_Id AS fx_item, T294_T006_Id AS fx_pedido FROM T294 WHERE T294_T006_Id > 0'
        . ' UNION SELECT T294_Id, T006_Id FROM T294 JOIN T006 ON T006_T004_Id = T294_T004_Id WHERE T294_T004_Id > 0'
        . " UNION SELECT item, origem FROM fx_quotation_junta JOIN T294 ON T294_Id = item WHERE tabela = 'T006'"
        . " UNION SELECT item, T006_Id FROM fx_quotation_junta JOIN T294 ON T294_Id = item JOIN T006 ON T006_T004_Id = origem WHERE tabela = 'T004'";

    /** As T006 que já estão em Quotation. */
    public const PEDIDOS = 'SELECT fx_pedido FROM (' . self::ITENS . ') AS vinculo';

    /** Na consulta sobre a T294: o item leva algum orçamento que não virou pedido. */
    public const SEM_PEDIDO = '((IFNULL(T294_T004_Id, 0) > 0 AND NOT EXISTS (SELECT 1 FROM T006 WHERE T006_T004_Id = T294_T004_Id))'
        . " OR EXISTS (SELECT 1 FROM fx_quotation_junta WHERE item = T294_Id AND tabela = 'T004' AND NOT EXISTS (SELECT 1 FROM T006 WHERE T006_T004_Id = origem)))";

    /** Os juntados de uma Quotation vão para a cópia dela, que tem os mesmos itens. */
    public static function copiar(string $de, string $para): string
    {
        return 'INSERT INTO fx_quotation_junta (item, tabela, origem) SELECT DISTINCT nova.T294_Id, tabela, origem FROM fx_quotation_junta JOIN T294 AS antiga ON antiga.T294_Id = item'
            . ' JOIN T294 AS nova ON nova.T294_D009_Id = antiga.T294_D009_Id AND nova.T294_T004_Id <=> antiga.T294_T004_Id AND nova.T294_T006_Id <=> antiga.T294_T006_Id'
            . ' WHERE antiga.T294_T293_Id = ' . (int) $de . ' AND nova.T294_T293_Id = ' . (int) $para;
    }
}
