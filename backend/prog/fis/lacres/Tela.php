<?php

namespace Fx\Prog\Fis\Lacres;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Configuração > MDF-e > Lacres (D171, prog/cad/cad065), com a aba Inativos. Aba do fis/mdfeconfig.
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
        return 'Lacres';
    }

    public function titulo(): string
    {
        return 'Novo lacre';
    }

    public function tituloEditar(): string
    {
        return 'Lacre';
    }

    public function exclui(): bool
    {
        // O legado tem o excluir da linha (gExcluirLinha); o registro em uso é recusado (Servico\Exclusao).
        return true;
    }

    public function abasDaLista(): array
    {
        return array('inativos' => 'Inativos');
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return $nome === 'inativos' ? Grade::lista($contexto, 'N') : null;
    }
}
