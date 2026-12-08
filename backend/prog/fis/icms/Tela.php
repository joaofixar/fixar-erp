<?php

namespace Fx\Prog\Fis\Icms;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * ICMS (D053): as alíquotas de cada UF, por empresa (prog/fis/fis002, tab.php: fis002TabIcms). As
 * linhas já existem, uma por UF: a tela altera, não inclui nem exclui. A aba Transporte é outra
 * tela (fis/icmstransporte). As Exceções (D143) estavam desligadas no legado e não vieram.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: ICMS [43].
        return 43;
    }

    public function titulo(): string
    {
        return 'ICMS';
    }

    public function abasDaLista(): array
    {
        return array(
            'compras' => 'ICMS Compras',
            'importacao' => 'ICMS Importação',
            'transporte' => array('rotulo' => 'ICMS Transporte', 'tela' => 'fis/icmstransporte'),
        );
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return match ($nome) {
            'compras' => Grade::compras($contexto),
            'importacao' => Grade::importacao($contexto),
            default => null,
        };
    }
}
