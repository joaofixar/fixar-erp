<?php

namespace Fx\Dominio\Acesso;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Seguranca\Permissoes;

/**
 * O acesso como as tabelas próprias o dão (docs/adr/0061): o perfil do usuário numa empresa, as
 * chaves liberadas do perfil e as C029 que isso equivale no legado. É o que a virada passa a usar
 * no login; antes dela, a Conferencia compara com o que o legado calcula.
 */
final class Leitura
{
    /** O perfil do usuário na empresa, ou 0 sem ligação. */
    public static function perfil(Conexao $banco, int $usuario, int $empresa): int
    {
        $linhas = $banco->consultar(
            'SELECT perfil FROM fx_usuario_empresa WHERE usuario = ? AND empresa = ?',
            array($usuario, $empresa)
        );
        return is_array($linhas) && isset($linhas[0]) ? (int) ($linhas[0]['perfil'] ?? 0) : 0;
    }

    /**
     * As chaves liberadas do perfil.
     *
     * @return list<string>
     */
    public static function chaves(Conexao $banco, int $perfil): array
    {
        if ($perfil <= 0) {
            return array();
        }
        $linhas = $banco->consultar('SELECT permissao FROM fx_perfil_permissao WHERE perfil = ? ORDER BY permissao', array($perfil));
        if (!is_array($linhas)) {
            return array();
        }
        return array_values(array_map(static fn (array $l): string => (string) $l['permissao'], $linhas));
    }

    /**
     * As C029 que o usuário teria no legado nesta empresa: as do perfil e, para o administrador,
     * as que o legado dá ao root (Permissoes::DO_ROOT).
     *
     * @return list<int>
     */
    public static function c029(Conexao $banco, int $usuario, int $empresa): array
    {
        $c029 = array();
        foreach (self::chaves($banco, self::perfil($banco, $usuario, $empresa)) as $chave) {
            $numero = Catalogo::c029DaChave($chave);
            if ($numero !== null) {
                $c029[] = $numero;
            }
        }
        if ($c029 !== array() || self::perfil($banco, $usuario, $empresa) > 0) {
            $admin = $banco->consultar('SELECT administrador FROM fx_usuario WHERE id = ?', array($usuario));
            if (is_array($admin) && (int) ($admin[0]['administrador'] ?? 0) === 1) {
                $c029 = array_merge($c029, Permissoes::DO_ROOT);
            }
        }
        $c029 = array_values(array_unique($c029));
        sort($c029);
        return $c029;
    }
}
