<?php

namespace Fx\Prog\Est\Notasdofornecedor;

use Fx\Framework\Tela\Base;

/**
 * As notas recebidas de um fornecedor, na visão dele no S.R.M.: a lista filha do est/srm
 * (srm001GridNotasRecebidasFornecedor). Não entra no menu nem na faixa.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // A mesma das notas recebidas: srm001TabPrincipalCliente mostra a aba com a C029 21 (tab.php:97).
        return 21;
    }

    public function nome(): string
    {
        return 'Notas Recebidas';
    }

    public function titulo(): string
    {
        return 'Nota fiscal recebida';
    }
}
