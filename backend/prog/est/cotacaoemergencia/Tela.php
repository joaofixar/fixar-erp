<?php

namespace Fx\Prog\Est\Cotacaoemergencia;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * Cotação Emergência do S.R.M. (est009GridCotacaoEmergencia), só leitura: aba da tela de compras de
 * estoque. Gerar a cotação, manual ou automática, e juntar produtos ficam com os tickets de escrita.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // srm001/tab.php:131.
        return 95;
    }

    public function titulo(): string
    {
        return 'Cotação emergência';
    }

    public function ligada(Contexto $contexto): bool
    {
        // srm001/tab.php:132.
        return $contexto->configuracao('desabilitarCotacaoEmergencia') === 'N';
    }
}
