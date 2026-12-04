<?php

namespace Fx\Framework\Seguranca;

use Fx\Framework\Banco\Conexao;

/**
 * As C029 que o perfil tem liberadas na C030, como o legado monta o $g['c029Ids'] ao entrar na
 * empresa (reprocessarEmpresaAtual, bibliotecas/funcoesGerais.php). O perfil vem pronto, da
 * sessão que o legado grava; calculá-lo pela C019 é do login.
 */
final class Permissoes
{
    /** O usuário que o legado trata como root (isRoot) e as C029 que ele ganha sempre. */
    private const ROOT = 63;
    private const DO_ROOT = array(53, 54, 84);

    /**
     * Sem banco, sem perfil ou com a consulta falhando, nada é liberado.
     *
     * @return list<int>
     */
    public static function doPerfil(?Conexao $banco, int $perfil, int $usuario): array
    {
        if ($banco === null || $perfil <= 0) {
            return array();
        }
        $liberadas = $banco->consultar(
            'SELECT C030_C029_Id FROM C030 WHERE C030_C021_Id = ' . $perfil . " AND C030_Acesso_Liberado = 'S'"
        );
        if (!is_array($liberadas)) {
            return array();
        }
        $permissoes = array();
        foreach ($liberadas as $liberada) {
            if (isset($liberada['C030_C029_Id'])) {
                $permissoes[] = (int) $liberada['C030_C029_Id'];
            }
        }
        if ($usuario === self::ROOT) {
            $permissoes = array_merge($permissoes, self::DO_ROOT);
        }
        return array_values(array_unique($permissoes));
    }
}
