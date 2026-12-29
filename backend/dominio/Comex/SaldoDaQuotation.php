<?php

namespace Fx\Dominio\Comex;

use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Auditoria;

/**
 * O saldo do item da Quotation (T294_Gravar_Saldo_Disponivel.sql) e o status dela (alteraStatusQuotation,
 * IMP004.php:2698-2732): 4 com saldo, 5 sem. Diferenças: a PO cancelada não conta, então cancelar devolve o saldo como
 * excluir o item já devolvia; e a soma não arredonda a quantidade quebrada.
 */
final class SaldoDaQuotation
{
    /**
     * @param string $itens ids da T294, ou um SELECT deles
     * @return list<string>
     */
    public static function refazer(string $itens): array
    {
        return array(
            'UPDATE T294 SET T294_Quantidade_Saldo = GREATEST(T294_Quantidade - (SELECT IFNULL(SUM(T296_Quantidade), 0) FROM T296 JOIN T295 ON T295_Id = T296_T295_Id'
            . ' WHERE T296_T294_Id = T294_Id AND IFNULL(T295_Flag_Status, 0) != 6), 0) WHERE T294_Id IN (' . $itens . ')',
            ...self::status('SELECT T294_T293_Id FROM T294 WHERE T294_Id IN (' . $itens . ')'),
        );
    }

    /**
     * Só a Quotation que já gerou PO tem o status do saldo; a outra segue pendente.
     *
     * @param string $quotations ids da T293, ou um SELECT deles
     * @return list<string>
     */
    public static function status(string $quotations): array
    {
        $dela = ' WHERE T293_Id IN (' . $quotations . ')';
        return array(
            "UPDATE T293 SET T293_Flag_Status = IF(IFNULL((SELECT SUM(T294_Quantidade_Saldo) FROM T294 WHERE T294_T293_Id = T293_Id AND IFNULL(T294_Flag_Finalizar_Compra, 'N') != 'S'), 0) > 0, 4, 5)" . $dela
            . ' AND (T293_Flag_Status IN (4, 5) OR EXISTS (SELECT 1 FROM T294 JOIN T296 ON T296_T294_Id = T294_Id WHERE T294_T293_Id = T293_Id))',
            // Em outro UPDATE: no mesmo, o MariaDB calcula o nome com o status antigo.
            'UPDATE T293 SET T293_Nome_Status = T293_Status_Pedido(T293_Flag_Status, T293_Id)' . $dela,
        );
    }

    /**
     * O que os itens trouxeram da OC volta a ficar disponível nela. Roda antes de excluir os itens. A mudança da
     * quantidade do item também muda o T225_Quantidade_Dividido (Quotationprodutos\Regras), então os dois batem.
     *
     * @param string $quais a condição na T294
     */
    public static function devolverAOc(string $quais): string
    {
        return 'UPDATE T225 JOIN (SELECT T294_T225_Id AS fx_oc, SUM(T294_Quantidade) AS fx_volta FROM T294 WHERE ' . $quais . ' AND T294_T225_Id > 0 GROUP BY T294_T225_Id) AS volta ON fx_oc = T225_Id'
            . ' SET T225_Quantidade_Dividido = GREATEST(IFNULL(T225_Quantidade_Dividido, 0) - fx_volta, 0)';
    }

    /**
     * O status que a Quotation ganhou com a PO vai para o histórico. Roda depois do COMMIT: a T162 é MyISAM.
     *
     * @param string $itens ids da T294, ou um SELECT deles
     */
    public static function auditar(Contexto $contexto, string $itens, string $motivo): void
    {
        $linhas = $contexto->banco?->consultar("SELECT 'fx_quotation_situacao' AS fx_origem, T293_Id, T293_Flag_Status FROM T293 WHERE T293_Id IN (SELECT T294_T293_Id FROM T294 WHERE T294_Id IN (" . $itens . '))');
        foreach (is_array($linhas) ? $linhas : array() as $linha) {
            $auditoria = Auditoria::sql('U', 'T293', (string) $linha['T293_Id'], Auditoria::alterados(array(), array('T293_Flag_Status' => (string) $linha['T293_Flag_Status'])), $motivo . ': status ' . $linha['T293_Flag_Status'], $contexto->usuario, $contexto->ip);
            if ($auditoria !== '') {
                $contexto->banco?->executar($auditoria);
            }
        }
    }
}
