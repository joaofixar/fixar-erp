<?php

namespace Fx\Prog\Cad\Despachantes;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * O despachante incluído fica com a empresa atual (cad018/form.php:51), e o e-mail segue o rRegx('email')
 * do legado (bibliotecas/restricoes.php:7). A lista do legado não filtra por empresa.
 */
final class Regras extends Base
{
    public const EMAIL = 'Tem que ser um e-mail válido.';

    /** bibliotecas/restricoes.php:7, sem as âncoras, como o legado. */
    private const FORMATO_EMAIL = '/(?:[a-z0-9\'\.\-_\+\|]++|&amp;)+@[a-z0-9\-]+\.(?:[a-z0-9\-]+\.)*[a-z]+/Uusmi';

    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $email = (string) ($pedido->campos['D119_Email'] ?? '');
        return $email === '' || preg_match(self::FORMATO_EMAIL, $email) === 1 ? array() : array('D119_Email' => self::EMAIL);
    }

    /** O incluído fica com a empresa atual (o campo oculto D119_C004_Id do legado). */
    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return array('UPDATE D119 SET D119_C004_Id = ' . Literal::texto((string) $contexto->empresa) . ' WHERE D119_Id = ' . Literal::texto($id));
    }
}
