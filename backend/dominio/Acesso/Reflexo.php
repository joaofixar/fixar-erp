<?php

namespace Fx\Dominio\Acesso;

use Fx\Framework\Banco\Conexao;

/**
 * O caminho de volta enquanto ainda há tela que grava direto no legado (docs/adr/0061): depois da
 * virada, quando a ficha, a exclusão, a marcação ou a troca de senha do framework mexe na C007, C019,
 * C021 ou C030, o Reflexo copia aquele usuário ou perfil de novo para as tabelas próprias. Só a
 * entidade tocada, nunca a importação inteira. O administrador não mora na C007 e fica como está.
 *
 * Sai quando as telas de Usuários, Perfis e Meu usuário gravarem nas tabelas próprias (com o Espelho
 * no sentido contrário). Telas do Hardness que gravam nessas tabelas não passam por aqui: a
 * conferência (acessos.php conferir) mostra o que divergir.
 */
final class Reflexo
{
    /** De qual coluna do registro sai o usuário ou o perfil, por tabela do legado. */
    private const DONO = array(
        'C007' => array('usuario', 'C007_Id'),
        'C019' => array('usuario', 'C019_C007_Id'),
        'C021' => array('perfil', 'C021_Id'),
        'C030' => array('perfil', 'C030_C021_Id'),
    );

    public static function cuida(string $tabela): bool
    {
        return isset(self::DONO[strtoupper($tabela)]);
    }

    /** @param array<string, mixed> $registro a linha gravada ou apagada (basta a coluna do dono) */
    public static function tabela(Conexao $banco, string $tabela, array $registro): bool
    {
        $dono = self::DONO[strtoupper($tabela)] ?? null;
        if ($dono === null) {
            return true;
        }
        $id = 0;
        foreach ($registro as $coluna => $valor) {
            if (strcasecmp((string) $coluna, $dono[1]) === 0) {
                $id = (int) $valor;
            }
        }
        if ($id <= 0) {
            return false;
        }
        return $dono[0] === 'usuario' ? self::usuario($banco, $id) : self::perfil($banco, $id);
    }

    public static function usuario(Conexao $banco, int $id): bool
    {
        $linhas = $banco->consultar('SELECT ' . Importacao::COLUNAS_C007 . ' FROM C007 WHERE C007_Id = ?', array($id));
        $ligacoes = $banco->consultar(
            'SELECT C019_C007_Id, C019_C004_Id, C019_C021_Id, C019_Ordem_Empresa FROM C019 WHERE C019_C007_Id = ? ORDER BY C019_Id',
            array($id)
        );
        if (!is_array($linhas) || !is_array($ligacoes) || !$banco->iniciar()) {
            return false;
        }
        $ok = $banco->executar('DELETE FROM fx_usuario_empresa WHERE usuario = ?', array($id)) !== false;
        if (!isset($linhas[0])) {
            $ok = $ok && $banco->executar('DELETE FROM fx_usuario_comercial WHERE usuario = ?', array($id)) !== false
                && $banco->executar('DELETE FROM fx_usuario WHERE id = ?', array($id)) !== false;
        } else {
            $ok = $ok && Importacao::usuario($banco, $linhas[0], true) && Importacao::comercial($banco, $linhas[0]);
            foreach ($ligacoes as $ligacao) {
                $ok = $ok && Importacao::empresa($banco, $ligacao);
            }
        }
        return self::fechar($banco, $ok);
    }

    public static function perfil(Conexao $banco, int $id): bool
    {
        $linhas = $banco->consultar('SELECT C021_Id, C021_Nome_Perfil FROM C021 WHERE C021_Id = ?', array($id));
        $liberadas = $banco->consultar(
            "SELECT DISTINCT C030_C021_Id, C030_C029_Id FROM C030 WHERE C030_Acesso_Liberado = 'S' AND C030_C021_Id = ? ORDER BY C030_C029_Id",
            array($id)
        );
        if (!is_array($linhas) || !is_array($liberadas) || !$banco->iniciar()) {
            return false;
        }
        // As permissões só do sistema novo (Catalogo::PROPRIAS) não estão na C030: ficam.
        $proprias = array_keys(Catalogo::PROPRIAS);
        $ok = $banco->executar(
            'DELETE FROM fx_perfil_permissao WHERE perfil = ? AND permissao NOT IN (' . implode(', ', array_fill(0, count($proprias), '?')) . ')',
            array_merge(array($id), $proprias)
        ) !== false;
        if (!isset($linhas[0])) {
            $ok = $ok && $banco->executar('DELETE FROM fx_perfil WHERE id = ?', array($id)) !== false;
        } else {
            $ok = $ok && Importacao::perfil($banco, $linhas[0]);
            foreach ($liberadas as $linha) {
                $ok = $ok && Importacao::permissao($banco, $linha) !== false;
            }
        }
        return self::fechar($banco, $ok);
    }

    private static function fechar(Conexao $banco, bool $ok): bool
    {
        if ($ok && $banco->confirmar()) {
            return true;
        }
        $banco->desfazer();
        return false;
    }
}
