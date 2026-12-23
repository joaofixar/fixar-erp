<?php

namespace Fx\Prog\Ven\Devolucaoemitidas;

use Fx\Prog\Est\Rmadevolucaoemitidas\Tela as DoRma;

/** Nota de Devolução de Vendas (DEV), origem emitidas: a aba do RMA com a permissão da entrada do menu. */
final class Tela extends DoRma
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Vendas > Nota de Devolução [179].
        return 179;
    }

    /** ven003TabDevolucao (src/hardness3/prog/ven/ven003/tab.php:304-318). */
    public function abasDaLista(): array
    {
        return array('recebidas' => array('rotulo' => 'Gerar nota de devolução (Origem recebidas)', 'tela' => 'ven/devolucaorecebidas'));
    }
}
