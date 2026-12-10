<?php

namespace Fx\Prog\Cad\Usuarios;

use Fx\Framework\Contexto;
use Fx\Framework\Seguranca\TrocaDeSenha;
use Fx\Framework\Tela\Base;

/**
 * Usuários ativos (C007), legado cad030 (grid.php: cad030GridUsuarios; form.php:
 * cad030FormCadastroUsuario e cad030FormParametrosUsuario). Exclui como o gExcluirLinha do legado,
 * pela conferência de referências do framework. O botão Recriar Senha Banco (só da 63) e a aba
 * Integração não vêm. A aba Perfil é a lista filha cad/usuarioempresas.
 */
class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Configuração > Usuários/Perfis [84].
        return 84;
    }

    public function titulo(): string
    {
        return 'Usuários';
    }

    public function tituloEditar(): string
    {
        return 'Usuário';
    }

    public function edicao(): string
    {
        return 'ficha';
    }

    public function exclui(): bool
    {
        return true;
    }

    /**
     * A janela Configuração > Usuários/Perfis (cad030TabPrincipal, tab.php:17-33): esta lista é a
     * primeira aba, e as outras são telas próprias, na ordem do legado. Usuários API só aparece com
     * a C029 248 (a permissão da tela dela).
     */
    public function abasDaLista(): array
    {
        return array(
            'perfis' => array('rotulo' => 'Perfis', 'tela' => 'cad/perfis'),
            'inativos' => array('rotulo' => 'Usuários Inativos', 'tela' => 'cad/usuariosinativos'),
            'ip' => array('rotulo' => 'IP Acesso', 'tela' => 'cad/ipacesso'),
            'email' => array('rotulo' => 'Perfil Email', 'tela' => 'cad/perfilemail'),
            'feriados' => array('rotulo' => 'Feriados', 'tela' => 'cad/feriados'),
            'api' => array('rotulo' => 'Usuários API', 'tela' => 'cad/usuariosapi'),
        );
    }

    /** A aba Perfil (tab.php:57): as empresas e o perfil em cada uma (C019). */
    public function filhas(): array
    {
        return array('empresas' => array('rotulo' => 'Perfil', 'tela' => 'cad/usuarioempresas', 'coluna' => 'C019_C007_Id'));
    }

    /**
     * A troca administrativa (o hardnessAbrirDialogoSenhaAdministrativo de form.php:178-185): nova
     * senha e confirmação, sem a antiga. O token de 15 minutos do legado não vem: a C029, a sessão
     * e a barreira de CSRF da rota já valem. Nenhum e-mail com a senha sai.
     */
    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        return array(array('nome' => 'senha', 'rotulo' => 'Alterar senha', 'permissao' => 84, 'campos' => TrocaDeSenha::campos(false)));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome !== 'senha') {
            return null;
        }
        $registro = (string) ($dados['chave'] ?? '');
        if (!$contexto->pode(84)) {
            return array('ok' => false, 'geral' => self::SEM_PERMISSAO);
        }
        if (!$this->regras()->pertence($contexto, $registro)) {
            return array('ok' => false, 'geral' => TrocaDeSenha::NAO_ACHADO);
        }
        return TrocaDeSenha::executar($contexto, $registro, $dados, false);
    }
}
