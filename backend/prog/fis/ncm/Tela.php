<?php

namespace Fx\Prog\Fis\Ncm;

use Fx\Framework\Tela\Base;

/**
 * Fiscal > NCM: as regras de NCM da empresa da sessão (D149, fis003GridNcm). A regra não inclui nem
 * exclui: nasce e sai com a NCM do cadastro (D005, FIS003::cadastrarNCM).
 * O "Aplicar regras ST" está comentado no legado e não veio. O menu ainda abre a do Hardness.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: NCM [42].
        return 42;
    }

    public function nome(): string
    {
        return 'NCM';
    }

    public function titulo(): string
    {
        return 'Regra da NCM para esta empresa';
    }

    public function inclui(): bool
    {
        return false;
    }
}
