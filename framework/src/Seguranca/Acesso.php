<?php

namespace Fx\Framework\Seguranca;

use Fx\Framework\Banco\Conexao;

/**
 * O ponto em que o backend liga a fonte de acesso própria ao framework (docs/adr/0061).
 */
final class Acesso
{
    private static ?FonteDeAcesso $fonte = null;

    public static function registrar(?FonteDeAcesso $fonte): void
    {
        self::$fonte = $fonte;
    }

    /** A fonte registrada, se ela já manda; null = seguir o legado. */
    public static function fonte(?Conexao $conexao): ?FonteDeAcesso
    {
        if ($conexao === null || self::$fonte === null) {
            return null;
        }
        return self::$fonte->ativa($conexao) ? self::$fonte : null;
    }

    /** O usuário é administrador: na fonte própria, a chave dele; no legado, o usuário 63. */
    public static function administrador(?Conexao $conexao, int $usuario): bool
    {
        $fonte = self::fonte($conexao);
        if ($fonte !== null && $conexao !== null) {
            return $fonte->administrador($conexao, $usuario);
        }
        return $usuario === Permissoes::ROOT;
    }

    /** As tabelas de acesso do legado que as telas do framework ainda gravam direto. */
    public const TABELAS_DO_LEGADO = array('C007', 'C019', 'C021', 'C030');

    /**
     * Depois de confirmar uma gravação: se a tabela é de acesso do legado, avisa a fonte (que limpa
     * o cache do legado e, depois da virada, traz a mudança para as tabelas próprias). Fora de uma
     * transação aberta: a fonte abre a dela.
     *
     * @param array<string, mixed> $registro
     */
    public static function refletir(?Conexao $conexao, string $tabela, array $registro): void
    {
        if ($conexao !== null && self::$fonte !== null && in_array(strtoupper($tabela), self::TABELAS_DO_LEGADO, true)) {
            self::$fonte->refletir($conexao, strtoupper($tabela), $registro);
        }
    }
}
