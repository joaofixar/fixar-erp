<?php

namespace Fx\Prog\Cad\Usuarios;

use Fx\Dominio\Acesso\Equipes;
use Fx\Dominio\Acesso\Historico;
use Fx\Dominio\Usuario\ImagemDeAssinatura;
use Fx\Framework\Contexto;
use Fx\Framework\Seguranca\Acesso;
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
    public const ANTES_DA_VIRADA = 'Vale depois da virada do acesso (acessos.php virar).';
    public const SO_ADMINISTRADOR = 'Só um administrador dá ou tira o administrador.';
    public const O_PROPRIO = 'Você não pode tirar o seu próprio administrador. Peça a outro administrador.';
    public const ORIGEM = 'Escolha o usuário de onde copiar os acessos.';
    public const SEM_EQUIPE = 'Escolha a equipe.';
    private const FALHA = 'Não foi possível gravar. Tente de novo.';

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
            'equipes' => array('rotulo' => 'Equipes de vendas', 'tela' => 'cad/equipes'),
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
        return array('empresas' => array('rotulo' => 'Empresas e perfis', 'tela' => 'cad/usuarioempresas', 'coluna' => 'C019_C007_Id'));
    }

    /**
     * A troca administrativa (o hardnessAbrirDialogoSenhaAdministrativo de form.php:178-185): nova
     * senha e confirmação, sem a antiga. O token de 15 minutos do legado não vem: a C029, a sessão
     * e a barreira de CSRF da rota já valem. Nenhum e-mail com a senha sai.
     */
    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        $comandos = array(array('nome' => 'senha', 'rotulo' => 'Alterar senha', 'permissao' => 84, 'campos' => TrocaDeSenha::campos(false)));
        array_push($comandos, ...ImagemDeAssinatura::comandos($contexto, 84));
        $comandos[] = array(
            'nome' => 'acessos',
            'rotulo' => 'Copiar acessos',
            'permissao' => 84,
            'descricao' => 'Troca as empresas e os perfis deste usuário pelos do usuário escolhido.',
            'campos' => array(array('id' => 'origem', 'rotulo' => 'Copiar de', 'tipo' => 'busca', 'busca' => 'cad/usuarios', 'obrigatorio' => true)),
        );
        if ($contexto->banco !== null && Acesso::fonte($contexto->banco) !== null) {
            $atual = $acaoId !== null && ctype_digit($acaoId) && Acesso::administrador($contexto->banco, (int) $acaoId);
            $comandos[] = array(
                'nome' => 'administrador',
                'rotulo' => 'Administrador',
                'permissao' => 84,
                'descricao' => 'O administrador tem todas as permissões do sistema novo, em todas as empresas dele.',
                'campos' => array(array('id' => 'administrador', 'rotulo' => 'Administrador', 'tipo' => 'escolha', 'opcoes' => array('S' => 'Sim', 'N' => 'Não'), 'valor' => $atual ? 'S' : 'N', 'obrigatorio' => true)),
            );
        }
        return $comandos;
    }

    /** Marcar usuários e pôr ou tirar de uma equipe de vendas (depois da virada). */
    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        if ($aba !== '' || $contexto->banco === null || static::class !== self::class || Acesso::fonte($contexto->banco) === null) {
            return array();
        }
        $opcoes = array('' => '');
        foreach (Equipes::listar($contexto->banco) as $equipe) {
            $opcoes[(string) $equipe['id']] = $equipe['nome'] . ($equipe['ativo'] ? '' : ' (inativa)');
        }
        return array(array(
            'nome' => 'equipe',
            'rotulo' => 'Equipe de vendas',
            'onde' => 'selecao',
            'permissao' => 84,
            'descricao' => 'Põe os usuários marcados na equipe (ou muda o papel deles), ou tira da equipe. Crie a equipe na aba Equipes de vendas.',
            'campos' => array(
                array('id' => 'equipe', 'rotulo' => 'Equipe', 'tipo' => 'escolha', 'opcoes' => $opcoes, 'obrigatorio' => true),
                array('id' => 'papel', 'rotulo' => 'Papel', 'tipo' => 'escolha', 'obrigatorio' => true, 'valor' => Equipes::VENDEDOR, 'opcoes' => array(
                    Equipes::VENDEDOR => 'Vendedor',
                    Equipes::RESPONSAVEL => 'Responsável',
                    'sair' => 'Tirar da equipe',
                )),
            ),
        ));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if (!in_array($nome, array('senha', 'acessos', 'administrador', 'equipe', ImagemDeAssinatura::COMANDO), true)) {
            return null;
        }
        $banco = $contexto->banco;
        if (!$contexto->pode(84) || $banco === null) {
            return array('ok' => false, 'geral' => self::SEM_PERMISSAO);
        }
        if ($nome === 'equipe') {
            return $this->equipe($contexto, $dados);
        }
        if ($nome === ImagemDeAssinatura::COMANDO) {
            return ImagemDeAssinatura::receber($contexto, $dados);
        }
        $registro = (string) ($dados['chave'] ?? '');
        if (!$this->regras()->pertence($contexto, $registro)) {
            return array('ok' => false, 'geral' => TrocaDeSenha::NAO_ACHADO);
        }
        if ($nome === 'senha') {
            $feito = TrocaDeSenha::executar($contexto, $registro, $dados, false);
            if (($feito['ok'] ?? false) === true && Acesso::fonte($banco) !== null) {
                Historico::registrar($banco, $contexto->usuario, Historico::USUARIO, (int) $registro, 'Alterou a senha');
            }
            return $feito;
        }
        if ($nome === 'acessos') {
            return $this->copiarAcessos($contexto, $registro, is_string($dados['origem'] ?? null) ? trim($dados['origem']) : '');
        }
        if (Acesso::fonte($banco) === null) {
            return array('ok' => false, 'geral' => self::ANTES_DA_VIRADA);
        }
        if (!Acesso::administrador($banco, $contexto->usuario)) {
            return array('ok' => false, 'geral' => self::SO_ADMINISTRADOR);
        }
        $ligar = ($dados['administrador'] ?? '') === 'S';
        if (!$ligar && (int) $registro === $contexto->usuario) {
            return array('ok' => false, 'geral' => self::O_PROPRIO);
        }
        if (!$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $ok = $banco->executar('UPDATE fx_usuario SET administrador = ? WHERE id = ?', array($ligar ? 1 : 0, (int) $registro)) !== false
            && Historico::registrar($banco, $contexto->usuario, Historico::USUARIO, (int) $registro, $ligar ? 'Virou administrador' : 'Deixou de ser administrador');
        if (!$ok || !$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::FALHA);
        }
        return array('ok' => true, 'chave' => $registro);
    }

    public function inspetor(Contexto $contexto, string $chave, string $aba): ?array
    {
        return $aba === '' ? Inspecao::doUsuario($contexto, $chave) : null;
    }

    public function indicadores(Contexto $contexto, string $aba): array
    {
        // Só na lista dos ativos (a dos inativos herda esta tela).
        if ($aba !== '' || $contexto->banco === null || static::class !== self::class) {
            return array();
        }
        $linhas = $contexto->banco->consultar(
            "SELECT COUNT(*) AS ativos, SUM(C007_Flag_Vendedor = 'V') AS vendedores, SUM(C007_Flag_Vendedor = 'D') AS diretoria,"
            . " SUM(C007_Ultimo_Acesso IS NULL OR C007_Ultimo_Acesso < NOW() - INTERVAL 30 DAY) AS parados,"
            . " SUM(C007_Senha NOT LIKE '$2y$%' AND C007_Senha <> '') AS antigas"
            . " FROM C007 WHERE C007_Ativo = 'S' AND C007_Id <> 63"
        );
        $l = is_array($linhas) && isset($linhas[0]) ? $linhas[0] : array();
        $n = static fn (string $c): int => (int) ($l[$c] ?? 0);
        return array_values(array_filter(array(
            array('rotulo' => 'Ativos', 'quantidade' => $n('ativos')),
            array('rotulo' => 'Vendedores', 'quantidade' => $n('vendedores')),
            $n('diretoria') > 0 ? array('rotulo' => 'Diretoria (importado)', 'quantidade' => $n('diretoria'), 'tom' => 'atencao') : null,
            array('rotulo' => 'Sem acesso há 30 dias', 'quantidade' => $n('parados')) + ($n('parados') > 0 ? array('tom' => 'atencao') : array()),
            array('rotulo' => 'Senha antiga', 'quantidade' => $n('antigas')) + ($n('antigas') > 0 ? array('tom' => 'perigo') : array()),
        )));
    }

    /** Troca as empresas e perfis (C019) do usuário pelos da origem; o reflexo leva ao sistema novo. */
    private function copiarAcessos(Contexto $contexto, string $registro, string $origem): array
    {
        $banco = $contexto->banco;
        if ($banco === null || !ctype_digit($origem) || $origem === $registro || !$this->regras()->pertence($contexto, $origem)) {
            return array('ok' => false, 'erros' => array('origem' => self::ORIGEM));
        }
        if (!$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $ok = $banco->executar('DELETE FROM C019 WHERE C019_C007_Id = ?', array($registro)) !== false
            && $banco->executar(
                'INSERT INTO C019 (C019_C021_Id, C019_C004_Id, C019_C007_Id, C019_Ordem_Empresa)'
                . ' SELECT C019_C021_Id, C019_C004_Id, ?, C019_Ordem_Empresa FROM C019 WHERE C019_C007_Id = ? ORDER BY C019_Id',
                array($registro, $origem)
            ) !== false
            && $banco->executar('UPDATE C007 SET C007_Id_Perfil = (SELECT C007_Id_Perfil FROM (SELECT C007_Id_Perfil FROM C007 WHERE C007_Id = ?) o) WHERE C007_Id = ?', array($origem, $registro)) !== false;
        if (!$ok || !$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::FALHA);
        }
        Acesso::refletir($banco, 'C019', array('C019_C007_Id' => $registro));
        if (Acesso::fonte($banco) !== null) {
            $nome = $banco->consultar('SELECT C007_Primeiro_Nome FROM C007 WHERE C007_Id = ?', array($origem));
            Historico::registrar($banco, $contexto->usuario, Historico::USUARIO, (int) $registro, 'Copiou os acessos', 'De ' . trim((string) (is_array($nome) ? ($nome[0]['C007_Primeiro_Nome'] ?? $origem) : $origem)));
        }
        return array('ok' => true, 'chave' => $registro);
    }

    private function equipe(Contexto $contexto, array $dados): array
    {
        $banco = $contexto->banco;
        if ($banco === null || Acesso::fonte($banco) === null) {
            return array('ok' => false, 'geral' => self::ANTES_DA_VIRADA);
        }
        $equipe = is_string($dados['equipe'] ?? null) && ctype_digit($dados['equipe']) ? (int) $dados['equipe'] : 0;
        if ($equipe <= 0) {
            return array('ok' => false, 'erros' => array('equipe' => self::SEM_EQUIPE));
        }
        $papel = (string) ($dados['papel'] ?? '');
        $papel = $papel === 'sair' ? '' : ($papel === Equipes::RESPONSAVEL ? Equipes::RESPONSAVEL : Equipes::VENDEDOR);
        $chaves = array_values(array_map('intval', array_filter((array) ($dados['chaves'] ?? array()), static fn (mixed $c): bool => is_string($c) && ctype_digit($c))));
        $feito = Equipes::membros($banco, $equipe, $chaves, $papel, $contexto->usuario);
        return is_int($feito) ? array('ok' => true, 'chave' => '') : array('ok' => false, 'geral' => $feito);
    }
}
