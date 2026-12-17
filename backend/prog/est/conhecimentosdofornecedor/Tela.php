<?php

namespace Fx\Prog\Est\Conhecimentosdofornecedor;

use Fx\Framework\Tela\Base;

/**
 * Os conhecimentos de um fornecedor, na visão dele no S.R.M.: a lista filha do est/srm
 * (srm001GridConhecimentosFornecedor). Não entra no menu nem na faixa.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // srm001TabPrincipalCliente mostra a aba com a C029 22 (srm001/tab.php:104-106).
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
