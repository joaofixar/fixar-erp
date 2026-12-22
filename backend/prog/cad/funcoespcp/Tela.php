<?php

namespace Fx\Prog\Cad\Funcoespcp;

use Fx\Framework\Tela\Base;

/**
 * Configuração > P.C.P. > Funções (D078, cad053gridFuncoes). Aba do cad/pcpconfig.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Configuração > P.C.P. [120].
        return 120;
    }

    public function nome(): string
    {
        return 'Funções';
    }

    public function titulo(): string
    {
        return 'Nova função';
    }

    public function tituloEditar(): string
    {
        return 'Função';
    }

    public function exclui(): bool
    {
        // O legado tem o excluir da linha (gExcluirLinha); o registro em uso é recusado (Servico\Exclusao).
        return true;
    }
}
