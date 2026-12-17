<?php

namespace Fx\Dominio\Acesso;

use Fx\Framework\Banco\Conexao;

/**
 * Quem mudou o quê no acesso (fx_acesso_historico): usuário, perfil ou equipe. Entra na mesma
 * transação da mudança. Senha nunca vai no detalhe.
 */
final class Historico
{
    public const USUARIO = 'usuario';
    public const PERFIL = 'perfil';
    public const EQUIPE = 'equipe';

    public static function registrar(Conexao $banco, int $autor, string $alvo, int $id, string $acao, string $detalhe = ''): bool
    {
        return $banco->executar(
            'INSERT INTO fx_acesso_historico (autor, alvo, alvo_id, acao, detalhe) VALUES (?, ?, ?, ?, ?)',
            array($autor, $alvo, $id, mb_substr($acao, 0, 60), mb_substr($detalhe, 0, 2000))
        ) !== false;
    }

    /** @return list<array{quando: string, autor: string, acao: string, detalhe: string}> */
    public static function de(Conexao $banco, string $alvo, int $id, int $limite = 50): array
    {
        $linhas = $banco->consultar(
            "SELECT h.quando, COALESCE(NULLIF(u.primeiro_nome, ''), u.login, 'sistema') AS autor, h.acao, h.detalhe"
            . ' FROM fx_acesso_historico h LEFT JOIN fx_usuario u ON u.id = h.autor'
            . ' WHERE h.alvo = ? AND h.alvo_id = ? ORDER BY h.id DESC LIMIT ' . max(1, min(200, $limite)),
            array($alvo, $id)
        );
        $saida = array();
        foreach (is_array($linhas) ? $linhas : array() as $l) {
            $saida[] = array('quando' => (string) $l['quando'], 'autor' => (string) $l['autor'], 'acao' => (string) $l['acao'], 'detalhe' => (string) $l['detalhe']);
        }
        return $saida;
    }
}
