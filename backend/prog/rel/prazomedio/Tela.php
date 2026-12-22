<?php

namespace Fx\Prog\Rel\Prazomedio;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Relatório Prazo médio (prog/rel/ven/grid.php:696 e :865, C029 195). Só leitura. O menu ainda abre
 * os Relatórios do Hardness.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // rel/menu/menu.php:48.
        return 195;
    }

    public function nome(): string
    {
        return 'Recebimento';
    }

    public function titulo(): string
    {
        return 'Prazo médio';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function abasDaLista(): array
    {
        return array('vencimento' => 'Vencimento');
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return $nome === 'vencimento' ? Grade::por($contexto, 'T002_Data_Vencimento') : null;
    }
}
