<?php

namespace Fx\Framework\Seguranca;

use Fx\Framework\Banco\Conexao;

/**
 * A entrada da porta do dia a dia (ADR 0034). Com uma empresa ativa, abre a sessão.
 * Com mais de uma e sem escolha, devolve a lista para a página perguntar. A recusa é a
 * da classe de sessão. A transação de autorização no endereço, com o cookie que o pedido
 * deixou, retoma essa autorização; sem ela, o destino é o shell.
 */
final class Porta
{
    public const SHELL = '/fixar/erp/';

    /**
     * @param array<string, mixed> $cookies
     * @return array{recusa: string}|array{empresas: list<array{id: int, nome: string}>}|array{destino: string, sessao: Sessao}
     */
    public static function entrar(
        Conexao $conexao,
        string $login,
        string $senha,
        int $instante,
        string $ip,
        ?int $empresa,
        string $transacao,
        array $cookies,
    ): array {
        if ($empresa === null) {
            $lista = Sessao::empresas($conexao, $login, $senha, $instante, $ip);
            if ($lista instanceof Recusa) {
                return array('recusa' => $lista->mensagem);
            }
            if (count($lista) !== 1) {
                return array('empresas' => $lista);
            }
            $empresa = $lista[0]['id'];
        }
        $sessao = Sessao::entrar($conexao, $login, $senha, $instante, $ip, $empresa);
        if ($sessao instanceof Recusa) {
            return array('recusa' => $sessao->mensagem);
        }
        return array('destino' => self::destino($transacao, $cookies), 'sessao' => $sessao);
    }

    /**
     * O endereço depois de entrar. A transação só vale com o cookie opaco que a autorização gravou.
     *
     * @param array<string, mixed> $cookies
     */
    public static function destino(string $transacao, array $cookies): string
    {
        $cookie = (string) ($cookies['__Host-hrd_oauth_' . $transacao] ?? '');
        if (
            preg_match('/^[A-Za-z0-9_-]{16,48}$/', $transacao) === 1
            && preg_match('/^[A-Za-z0-9_-]{32,64}$/', $cookie) === 1
        ) {
            return '/gerencial/mcp/outro/McpOAuthAuthorizationResume/?ajax=true&tx=' . rawurlencode($transacao);
        }
        return self::SHELL;
    }
}
