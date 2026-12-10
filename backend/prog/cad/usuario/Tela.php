<?php

namespace Fx\Prog\Cad\Usuario;

use Fx\Framework\Contexto;
use Fx\Framework\Seguranca\TrocaDeSenha;
use Fx\Framework\Tela\Base;

/**
 * Configuração > Usuário: o cadastro de quem está na sessão (C007), sem lista. Legado
 * prog/cad/cad030, cad030TabCadastroUsuarioAtual e cad030FormCadastroUsuarioSimples
 * (form.php:1015-1268). O botão Alterar senha virou o comando senha; o Testar E-mail fica para o
 * ticket do e-mail.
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

    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        return array(array('nome' => 'senha', 'rotulo' => 'Alterar senha', 'permissao' => null, 'campos' => TrocaDeSenha::campos(true)));
    }

    /** A troca da própria senha: sempre a de quem está na sessão, com a senha atual (senha.php do legado). */
    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        $registro = (string) $contexto->usuario;
        if ($nome !== 'senha') {
            return null;
        }
        if (!$this->regras()->pertence($contexto, $registro)) {
            return array('ok' => false, 'geral' => TrocaDeSenha::NAO_ACHADO);
        }
        return TrocaDeSenha::executar($contexto, $registro, $dados, true);
    }
}
