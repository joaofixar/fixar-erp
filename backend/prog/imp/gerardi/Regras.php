<?php

namespace Fx\Prog\Imp\Gerardi;

use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Validacao;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

final class Regras extends Base
{
    public const INCLUIR = 'Os itens entram pela Purchase Order.';
    public const INTEIRA = 'Informe uma quantidade inteira. Para levar um saldo quebrado, deixe 0: vai o saldo inteiro.';
    public const ACIMA = 'A quantidade passa do saldo do item.';

    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar('SELECT T296_Id FROM T296 JOIN T295 ON T295_Id = T296_T295_Id WHERE T296_Id = ? AND T295_C004_Id = ?', array($id, $contexto->empresa)) : null;
        return is_array($linhas) && $linhas !== array();
    }

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return ctype_digit((string) $pedido->acaoId) ? null : self::INCLUIR;
    }

    /**
     * shortcut: a T296_Quantidade_DI é inteira, e o banco arredondaria 10,5 para 11; passá-la a decimal se alguém
     * precisar de D.I. parcial com quantidade quebrada.
     */
    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $quantidade = Validacao::convertido('moeda', (string) ($pedido->campos['T296_Quantidade_DI'] ?? ''), 3) ?? '0';
        if ((float) $quantidade < 0 || (float) $quantidade !== floor((float) $quantidade)) {
            return array('T296_Quantidade_DI' => self::INTEIRA);
        }
        $linhas = $contexto->banco?->consultar("SELECT 'fx_saldo_do_item' AS fx_origem, T296_Quantidade_Saldo FROM T296 WHERE T296_Id = ?", array((string) $pedido->acaoId));
        if (!is_array($linhas)) {
            return array('T296_Quantidade_DI' => Gerar::FALHA);
        }
        return (float) $quantidade > (float) ($linhas[0]['T296_Quantidade_Saldo'] ?? 0) ? array('T296_Quantidade_DI' => self::ACIMA) : array();
    }
}
