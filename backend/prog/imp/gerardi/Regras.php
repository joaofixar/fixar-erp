<?php

namespace Fx\Prog\Imp\Gerardi;

use Fx\Dominio\Comex\Compra;
use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Validacao;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

class Regras extends Base
{
    protected const COMPRA = Compra::Po;
    protected const QUANTIDADE = 'T296_Quantidade_DI';

    public const INCLUIR = 'Os itens entram pela ficha do documento de origem.';
    public const INTEIRA = 'Informe uma quantidade inteira. Para levar um saldo quebrado, deixe 0: vai o saldo inteiro.';
    public const FALHA = 'Não foi possível ler o saldo do item.';
    public const ACIMA = 'A quantidade passa do saldo do item.';

    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar(static::COMPRA->traduzir('SELECT T296_Id FROM T296 JOIN T295 ON T295_Id = T296_T295_Id WHERE T296_Id = ? AND T295_C004_Id = ?'), array($id, $contexto->empresa)) : null;
        return is_array($linhas) && $linhas !== array();
    }

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return ctype_digit((string) $pedido->acaoId) ? null : self::INCLUIR;
    }

    /**
     * shortcut: a T296_Quantidade_DI e a T294_Quantidade_PO são inteiras, e o banco arredondaria 10,5 para 11; passá-las a
     * decimal se alguém precisar de documento parcial com quantidade quebrada.
     */
    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $quantidade = Validacao::convertido('moeda', (string) ($pedido->campos[static::QUANTIDADE] ?? ''), 3) ?? '0';
        if ((float) $quantidade < 0 || (float) $quantidade !== floor((float) $quantidade)) {
            return array(static::QUANTIDADE => self::INTEIRA);
        }
        $linhas = $contexto->banco?->consultar(static::COMPRA->traduzir("SELECT 'fx_saldo_do_item' AS fx_origem, T296_Quantidade_Saldo FROM T296 WHERE T296_Id = ?"), array((string) $pedido->acaoId));
        if (!is_array($linhas)) {
            return array(static::QUANTIDADE => self::FALHA);
        }
        return (float) $quantidade > (float) ($linhas[0][static::COMPRA->traduzir('T296_Quantidade_Saldo')] ?? 0) ? array(static::QUANTIDADE => self::ACIMA) : array();
    }
}
