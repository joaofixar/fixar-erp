<?php

namespace Fx\Prog\Est\Conhecimentos;

use Fx\Framework\Tela\Base;

/**
 * Conhecimentos de transporte (est005 do Hardness, menu Estoque > Conhecimentos [22]), por enquanto
 * só leitura. Entra na faixa do S.R.M.; o menu segue no Hardness até a escrita migrar (ticket 16).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Estoque > Conhecimentos [22].
        return 22;
    }

    public function nome(): string
    {
        return 'Conhecimentos';
    }

    public function titulo(): string
    {
        return 'Conhecimento';
    }
}
