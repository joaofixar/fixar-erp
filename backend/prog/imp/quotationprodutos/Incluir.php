<?php

namespace Fx\Prog\Imp\Quotationprodutos;

use Fx\Dominio\Comex\SaldoDaQuotation;
use Fx\Framework\Banco\Conexao;

/** Itens que entram na Quotation por comando: os da OC (imp/quotationoc) e os das compras internacionais (imp/compras). */
final class Incluir
{
    /**
     * @param array<string, mixed> $campos colunas da T294
     * @return int|null o id do item, ou null se não gravou
     */
    public static function item(Conexao $banco, array $campos): ?int
    {
        $campos += array('T294_Quantidade_Container' => 0, 'T294_Flag_ME' => 'S');
        $id = $banco->executar('INSERT INTO T294 (' . implode(', ', array_keys($campos)) . ') VALUES (' . implode(', ', array_fill(0, count($campos), '?')) . ')', array_values($campos));
        return is_string($id) && (int) $id > 0 ? (int) $id : null;
    }

    /**
     * O que fecha a inclusão: os totais dos itens, o saldo, e o total e o status da Quotation.
     *
     * @param non-empty-list<int> $itens
     */
    public static function fechar(Conexao $banco, string $quotation, array $itens): bool
    {
        $ids = implode(', ', $itens);
        $passos = array(
            'UPDATE T294 SET T294_Valor_Total_Custo = T294_Valor_Custo_Unitario * T294_Quantidade, T294_Peso_Kg_Liquido_Total = T294_Peso_Kg_Liquido_Unitario * T294_Quantidade WHERE T294_Id IN (' . $ids . ')',
            ...SaldoDaQuotation::refazer($ids),
            ...Regras::totalizar($quotation),
        );
        foreach ($passos as $passo) {
            if ($banco->executar($passo) === false) {
                return false;
            }
        }
        return true;
    }
}
