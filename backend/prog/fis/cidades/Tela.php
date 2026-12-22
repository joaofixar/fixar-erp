<?php

namespace Fx\Prog\Fis\Cidades;

use Fx\Framework\Tela\Base;

/**
 * Fiscal > Cidades (D020, prog/fis/fis005), com os bairros (D139) na ficha. Sem excluir, como no legado.
 * A aba CEP (global.W004, fis005/tab.php:24) não migrou: a tabela é de outro banco, e a gravação da
 * ficha só alcança o da empresa. Por isso o menu ainda abre a do Hardness.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Cidades [45].
        return 45;
    }

    public function nome(): string
    {
        return 'Cidades';
    }

    public function titulo(): string
    {
        return 'Nova cidade';
    }

    public function tituloEditar(): string
    {
        return 'Cidade';
    }

    public function filhas(): array
    {
        return array('bairros' => array('rotulo' => 'Bairros', 'tela' => 'fis/bairros', 'coluna' => 'D139_D020_Id'));
    }
}
