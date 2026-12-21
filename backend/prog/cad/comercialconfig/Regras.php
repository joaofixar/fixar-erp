<?php

namespace Fx\Prog\Cad\Comercialconfig;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Base as Tela;
use Fx\Framework\Tela\Regras as Base;

/**
 * A tela não tem uma C029 só (a do menu é uma lista): quem grava ou exclui um canal precisa de uma
 * das C029 da entrada CCM, como quem abre a janela no legado pelo menu.
 */
final class Regras extends Base
{
    /** As C029 da entrada CCM de backend/menu/entradas.php. */
    public const PERMISSOES = array(71, 92, 194, 197, 204, 216);

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return $this->libera($contexto) ? null : Tela::SEM_PERMISSAO;
    }

    public const DO_SISTEMA = 'Este canal é usado pelo sistema e não pode ser excluído.';

    public function recusaExcluir(Contexto $contexto, string $id): ?string
    {
        if (!$this->libera($contexto)) {
            return Tela::SEM_PERMISSAO;
        }
        // A linha com chave do sistema (MCP_IA, bibliotecas/classes/MCP001.php:471) é procurada pelo código.
        $linhas = $contexto->banco?->consultar("SELECT D201_Chave_Sistema AS chave FROM D201 WHERE D201_Id = ? LIMIT 1", array($id));
        return trim((string) ($linhas[0]['chave'] ?? '')) === '' ? null : self::DO_SISTEMA;
    }

    private function libera(Contexto $contexto): bool
    {
        foreach (self::PERMISSOES as $permissao) {
            if ($contexto->pode($permissao)) {
                return true;
            }
        }
        return false;
    }
}
