<?php

namespace Fx\Prog\Fis\Averbacoes;

use Fx\Framework\Tela\Base;

/**
 * As averbações de uma apólice (D174, cad066GridAverbacoes e cad066FormCadastrarAverbacoes): lista
 * filha de fis/apolices.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: MDF-e [242].
        return 242;
    }

    public function nome(): string
    {
        return 'Averbações';
    }

    public function titulo(): string
    {
        return 'Nova averbação';
    }

    public function tituloEditar(): string
    {
        return 'Averbação';
    }

    public function exclui(): bool
    {
        // O legado tem o excluir da linha (gExcluirLinha); o registro em uso é recusado (Servico\Exclusao).
        return true;
    }
}
