<?php

namespace Fx\Dominio\Estoque;

use Fx\Framework\Banco\Conexao;

/**
 * A reserva de estoque dos pedidos de um produto (CAD002.php processaEstoquePedidos, 6588).
 *
 * O saldo do produto (D009) é distribuído entre os itens de pedido em aberto, do mais prioritário
 * para o menos, e cada item guarda em T006_Quantidade_Estoque quanto do saldo chegava até ele. O
 * item de CFOP que não movimenta estoque fica com zero. O pedido em Emitir NF (status 3) não é
 * tocado, mas consome o saldo. Depois, a totalização de cada pedido do produto é refeita
 * (T005_Gravar_Totalizacao_4), porque o T006_Quantidade_Estoque alimenta campos da T005.
 *
 * Não abre transação: quem chama decide.
 */
final class Reserva
{
    /** Os status que já não seguram estoque (CAD002.php:6611-6617). */
    private const FORA = "T005_Flag_Status != '5' AND T005_Flag_Status != '7' AND T005_Flag_Status != '11'"
        . " AND T005_Flag_Status != '8' AND T005_Flag_Status != '26'";

    public static function reprocessar(Conexao $banco, string $produto, float $saldo): bool
    {
        if (!ctype_digit($produto)) {
            return false;
        }
        $itens = $banco->consultar(
            'SELECT T006_Id, T006_Quantidade, T006_Quantidade_Estoque, T005_Flag_Notificacao_Estoque,'
            . ' T006_T005_Id, D006_Flag_Estoque, T005_Flag_Status'
            . ' FROM T006'
            . ' LEFT JOIN D009 ON D009_Id = T006_D009_Id'
            . ' LEFT JOIN T005 ON T005_Id = T006_T005_Id'
            . ' LEFT JOIN D006 ON D006_Id = T006_D006_Id'
            . " LEFT JOIN T007 ON T007_T005_Id = T005_Id AND T007_Flag_Cancelada != 'S'"
            . ' LEFT JOIN T005A ON T005_Id = T005A_T005_Id'
            . ' WHERE T006_D009_Id = ' . $produto
            . ' AND IFNULL(T006_T075_Id, 0) <= 0'
            . ' AND (T005_T005_Id_Agrupado <= 0 OR T005_T005_Id_Agrupado IS NULL)'
            . ' AND IF(IFNULL(T006_C004_Id_Estoque, 0) > 0, T006_C004_Id_Estoque, D009_C004_Id) = D009_C004_Id'
            . " AND (((T005_Flag_Status != '4' OR (T005_Flag_Status = '4' AND T005_Flag_Expedicao = '2' AND T007_Id IS NULL))"
            . ' AND ' . self::FORA . ")"
            . " OR T005_Flag_Status = '')"
            . " AND IFNULL(T005A_Flag_Tipo, 1) != '2'"
            . ' ORDER BY T006_Prioridade DESC, IFNULL(T006_T006_Id_Dividir, 0) DESC, T006_Id ASC'
        );
        if ($itens === false) {
            return false;
        }
        $restante = $saldo;
        foreach ($itens as $item) {
            $emitindo = (string) ($item['T005_Flag_Status'] ?? '') === '3';
            $quantidade = (float) ($item['T006_Quantidade'] ?? 0);
            $id = (string) $item['T006_Id'];
            if ((string) ($item['D006_Flag_Estoque'] ?? '') === 'D') {
                if (!$emitindo) {
                    // CAD002.php:6624-6626: entrou estoque que cobre o item, o pedido ganha o aviso.
                    if ($restante >= $quantidade
                        && (float) ($item['T006_Quantidade_Estoque'] ?? 0) < $quantidade
                        && (string) ($item['T005_Flag_Notificacao_Estoque'] ?? '') !== 'S') {
                        $sql = "UPDATE T005 SET T005_Flag_Notificacao_Estoque = 'S' WHERE T005_Id = "
                            . (int) $item['T006_T005_Id'] . " AND T005_Flag_Notificacao_Estoque != 'S'";
                        if ($banco->executar($sql) === false) {
                            return false;
                        }
                    }
                    $sql = "UPDATE T006 SET T006_Quantidade_Estoque = '" . self::numero($restante) . "' WHERE T006_Id = " . (int) $id;
                    if ($banco->executar($sql) === false) {
                        return false;
                    }
                }
                $restante -= $quantidade;
            } elseif (!$emitindo) {
                $sql = 'UPDATE T006 SET T006_Quantidade_Estoque = 0 WHERE T006_Id = ' . (int) $id . ' AND T006_Quantidade_Estoque != 0';
                if ($banco->executar($sql) === false) {
                    return false;
                }
            }
        }

        // CAD002.php:6639-6662. A segunda consulta do Hardness usa IFNULL no lugar do IF da primeira
        // e filtra T006_Flag_Status; fica igual.
        $pedidos = $banco->consultar(
            'SELECT T006_T005_Id FROM T006'
            . ' LEFT JOIN D009 ON D009_Id = T006_D009_Id'
            . ' LEFT JOIN T005 ON T005_Id = T006_T005_Id'
            . ' LEFT JOIN D006 ON D006_Id = T006_D006_Id'
            . " LEFT JOIN T007 ON T007_T005_Id = T005_Id AND T007_Flag_Cancelada != 'S'"
            . ' WHERE T006_D009_Id = ' . $produto
            . ' AND IFNULL(T006_T075_Id, 0) <= 0'
            . ' AND (T005_T005_Id_Agrupado <= 0 OR T005_T005_Id_Agrupado IS NULL)'
            . ' AND IFNULL(T006_C004_Id_Estoque, D009_C004_Id) = D009_C004_Id'
            . " AND ((T006_Flag_Status != '3'"
            . " AND (T005_Flag_Status != '4' OR (T005_Flag_Status = '4' AND T005_Flag_Expedicao = '2' AND T007_Id IS NULL))"
            . ' AND ' . self::FORA . ")"
            . " OR T005_Flag_Status = '')"
            . " AND D006_Flag_Estoque != 'N'"
            . ' GROUP BY T006_T005_Id'
        );
        if ($pedidos === false) {
            return false;
        }
        foreach ($pedidos as $pedido) {
            if ($banco->executar("CALL T005_Gravar_Totalizacao_4('" . (int) $pedido['T006_T005_Id'] . "')") === false) {
                return false;
            }
        }
        return true;
    }

    private static function numero(float $valor): string
    {
        return rtrim(rtrim(number_format($valor, 5, '.', ''), '0'), '.') ?: '0';
    }
}
