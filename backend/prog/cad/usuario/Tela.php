<?php

namespace Fx\Prog\Cad\Usuario;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * Configuração > Usuário: o cadastro de quem está na sessão (C007), sem lista. Legado
 * prog/cad/cad030, cad030TabCadastroUsuarioAtual e cad030FormCadastroUsuarioSimples
 * (form.php:1015-1268). A troca de senha e o Testar E-mail ficam para os comandos dos tickets 04
 * e do e-mail (ticket 20).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Configuração > Usuário [86].
        return 86;
    }

    public function titulo(): string
    {
        return 'Usuário';
    }

    public function edicao(): string
    {
        return 'ficha';
    }

    public function registro(Contexto $contexto): ?string
    {
        return (string) $contexto->usuario;
    }
}
