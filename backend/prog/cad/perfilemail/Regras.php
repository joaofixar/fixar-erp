<?php

namespace Fx\Prog\Cad\Perfilemail;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** form.php:1709-1724: o e-mail, e um perfil ou um usuário, nunca os dois. */
final class Regras extends Base
{
    public const SEM_EMAIL = 'Nenhum perfil de email selecionado.';
    public const SEM_DESTINO = 'Nenhum perfil ou usuário selecionado.';
    public const OS_DOIS = 'Não é possível escolher um perfil e um usuário ao mesmo tempo, selecione apenas uma opção.';

    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $preenchido = static fn (string $campo): bool => (int) ($pedido->campos[$campo] ?? 0) > 0;
        $erros = array();
        if (!$preenchido('D202_C044_Id')) {
            $erros['D202_C044_Id'] = self::SEM_EMAIL;
        }
        if (!$preenchido('D202_C021_Id') && !$preenchido('D202_C007_Id')) {
            $erros['D202_C021_Id'] = self::SEM_DESTINO;
        } elseif ($preenchido('D202_C021_Id') && $preenchido('D202_C007_Id')) {
            $erros['D202_C007_Id'] = self::OS_DOIS;
        }
        return $erros;
    }
}
