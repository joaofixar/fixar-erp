<?php

namespace Fx\Prog\Est\Comprasemergencia;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Compras Emergência do S.R.M. (srm001TabComprasEmergencia, src/hardness3/prog/srm/srm001/tab.php:285-292),
 * só leitura: os itens de pedido de venda a cotar, em cotação e a comprar. Aba da tela de compras de
 * estoque. Marcar, gerar cotação e gerar OC ficam com os tickets de escrita.
 */
final class Tela extends Base
{
    public const ABAS = array('cotando' => 'Cotando', 'comprar' => 'Comprar');

    public function permissao(): ?int
    {
        // srm001/tab.php:131.
        return 95;
    }

    public function nome(): string
    {
        return 'Cotar';
    }

    public function titulo(): string
    {
        return 'Compras emergência';
    }

    public function ligada(Contexto $contexto): bool
    {
        // srm001/tab.php:135.
        return $contexto->configuracao('desabilitarCompraEmergencia') === 'N';
    }

    public function abasDaLista(): array
    {
        return self::ABAS;
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return match ($nome) {
            'cotando' => Grade::cotando($contexto),
            'comprar' => Grade::comprar($contexto),
            default => null,
        };
    }
}
