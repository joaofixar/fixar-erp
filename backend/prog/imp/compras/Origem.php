<?php

namespace Fx\Prog\Imp\Compras;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Prog\Est\Comprasemergencia\Grade as DosPedidos;
use Fx\Prog\Est\Comprasestoque\Grade as DoEstoque;
use Fx\Prog\Est\Cotacaoemergencia\Grade as DosOrcamentos;

/** De onde sai o item da Quotation: do produto do estoque, do orçamento ou do pedido de venda. O valor é a tabela. */
enum Origem: string
{
    case Estoque = 'D009';
    case Orcamento = 'T004';
    case Pedido = 'T006';

    public function grade(Contexto $contexto): Definicao
    {
        return match ($this) {
            self::Estoque => DoEstoque::internacional($contexto),
            self::Orcamento => DosOrcamentos::internacional($contexto),
            self::Pedido => DosPedidos::internacional($contexto),
        };
    }

    /** O que comprar em cada linha, na consulta da grade. Do orçamento, a quantidade inteira: o livre() sai uma vez do total. */
    public function quantidade(): string
    {
        return match ($this) {
            // EST019.php:1456 e 1554.
            self::Estoque => 'IF(D009_Quantidade_Comprar > 0, D009_Quantidade_Comprar, D009_Quantidade_Comprar_Calculada)',
            self::Orcamento => 'T004_Quantidade',
            // A do filtro da lista: a T006_Quantidade_OC pode estar vazia.
            self::Pedido => '(T006_Quantidade - IF(T006_Quantidade_Estoque > 0, T006_Quantidade_Estoque, 0) - IF(T006_Quantidade_OC > 0, T006_Quantidade_OC, 0))',
        };
    }

    /** O estoque livre do produto, que abate o orçamento (a Falta da lista). O pedido abate a reserva do próprio item. */
    public function livre(): string
    {
        return $this === self::Orcamento ? 'GREATEST(IFNULL(D009_Quantidade_Estoque_Liquido, 0), 0)' : '0';
    }

    public function custo(): string
    {
        return $this === self::Estoque ? '(SELECT D041_Valor_Base FROM D041 WHERE D041_D049_Id = D049_Id ORDER BY D041_Id LIMIT 1)' : '0';
    }

    /** A quantidade que a pessoa digitou na lista. */
    public function digitada(): string
    {
        return $this === self::Estoque ? 'D009_Quantidade_Comprar' : '0';
    }

    public function chave(): string
    {
        return $this->value . '_Id';
    }
}
