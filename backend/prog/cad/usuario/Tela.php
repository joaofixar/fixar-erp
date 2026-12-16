<?php

namespace Fx\Prog\Cad\Usuario;

use Fx\Dominio\Usuario\Avatar;
use Fx\Dominio\Usuario\ImagemDeAssinatura;
use Fx\Framework\Contexto;
use Fx\Framework\Seguranca\TrocaDeSenha;
use Fx\Framework\Tela\Base;
use Fx\Prog\Cad\Usuarios\Inspecao;

/**
 * O cadastro de quem está na sessão (C007), sem lista, na janela do usuário que o flutuante do
 * shell abre (ADR 0033). Legado prog/cad/cad030, cad030TabCadastroUsuarioAtual e
 * cad030FormCadastroUsuarioSimples (form.php:1015-1268). O botão Alterar senha virou o comando
 * senha. O avatar (ADR 0032) são os comandos avatar e semAvatar, que gravam na hora. A janela não
 * testa o e-mail.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // Qualquer sessão abre o próprio cadastro. O item Configuração > Usuário [86] saiu do menu.
        return null;
    }

    public function titulo(): string
    {
        return 'Usuário';
    }

    public function edicao(): string
    {
        return 'ficha';
    }

    /**
     * O desenho é o da janela do usuário (frontend/src/desktop/livres/cad/usuario.tsx), não a ficha
     * genérica. Ele lê e grava pelo Formulario e pelas Regras desta rota: a validação, a caixa da
     * Hostinger e a auditoria continuam aqui (ADR 0019, emenda da janela do usuário).
     */
    public function desenho(): string
    {
        return 'livre';
    }

    public function registro(Contexto $contexto): ?string
    {
        return (string) $contexto->usuario;
    }

    /**
     * O nome de quem está na sessão, com o login. A janela do shell leva o título ao flutuante
     * depois de gravar. Sem nome, o título é o login.
     */
    public function cabecalho(Contexto $contexto, array $valores, ?string $acaoId): array
    {
        $login = (string) ($valores['C007_Login'] ?? '');
        $nome = trim((string) ($valores['C007_Nome'] ?? ''));
        return array(
            'titulo' => $nome !== '' ? $nome : $login,
            'resumo' => array(array('rotulo' => 'Login', 'valor' => $login)),
            'selos' => array(),
        );
    }

    /**
     * acesso: o que a pessoa tem de acesso (as seções do inspetor de Usuários), só leitura.
     * sessao: o login e o nome de quem está na sessão, para o cabeçalho do flutuante do shell, e o
     * endereço temporário do avatar (null sem imagem). O shell pede de novo quando a imagem não
     * carrega.
     */
    public function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        $registro = (string) $contexto->usuario;
        if (!in_array($nome, array('sessao', 'acesso'), true) || !$this->regras()->pertence($contexto, $registro) || $contexto->banco === null) {
            return null;
        }
        if ($nome === 'acesso') {
            // Meu acesso: as seções do inspetor de Usuários (acesso, comercial, empresas), só leitura.
            $inspecao = Inspecao::doUsuario($contexto, $registro);
            return array('secoes' => $inspecao['secoes'] ?? array());
        }
        $linhas = $contexto->banco->consultar('SELECT C007_Login, C007_Nome FROM C007 WHERE C007_Id = ?', array($registro));
        $linha = is_array($linhas) && isset($linhas[0]) && is_array($linhas[0]) ? $linhas[0] : null;
        if ($linha === null) {
            return null;
        }
        return array(
            'login' => (string) ($linha['C007_Login'] ?? ''),
            'nome' => trim((string) ($linha['C007_Nome'] ?? '')),
            'avatar' => Avatar::endereco($contexto, $contexto->usuario),
        );
    }

    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        return array_merge(
            array(array('nome' => 'senha', 'rotulo' => 'Alterar senha', 'permissao' => null, 'campos' => TrocaDeSenha::campos(true))),
            Avatar::comandos($contexto),
            ImagemDeAssinatura::comandos($contexto, null),
        );
    }

    /**
     * A troca da própria senha, com a senha atual (senha.php do legado), e a troca e a remoção do
     * avatar. Sempre de quem está na sessão: a chave do envio não troca o dono.
     */
    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        $registro = (string) $contexto->usuario;
        $acao = match ($nome) {
            'senha' => static fn (): array => TrocaDeSenha::executar($contexto, $registro, $dados, true),
            'avatar' => static fn (): array => Avatar::trocar($contexto, $contexto->usuario, is_array($dados[Avatar::CAMPO] ?? null) ? $dados[Avatar::CAMPO] : array()),
            'semAvatar' => static fn (): array => Avatar::remover($contexto, $contexto->usuario),
            ImagemDeAssinatura::COMANDO => static fn (): array => ImagemDeAssinatura::receber($contexto, $dados),
            default => null,
        };
        if ($acao === null) {
            return null;
        }
        if (!$this->regras()->pertence($contexto, $registro)) {
            return array('ok' => false, 'geral' => TrocaDeSenha::NAO_ACHADO);
        }
        return $acao();
    }
}
