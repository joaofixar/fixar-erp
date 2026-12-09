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

    /** As 3 seções do formulário (fis002, 3 abas no legado): só a ficha desenha seções. O inventário já dava ficha à fis002. */
    public function edicao(): string
    {
        return 'ficha';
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
