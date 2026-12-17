<?php

namespace Fx\Prog\Est\Pagar;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * Pagar do S.R.M. (srm001GridContasPagar; na visão do fornecedor, srm002GridContasPagarFornecedor, que é a
 * mesma grade filtrada pelo fornecedor). Só leitura: o título se lança e se baixa no Contas a Pagar.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // srm001/tab.php:66 e 107.
        return 139;
    }

    public function nome(): string
    {
        return 'Pagar';
    }

    public function titulo(): string
    {
        return 'Título a pagar';
    }

    public function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        return $nome === 'projetado' ? Projetado::doPeriodo($contexto, $dados) : null;
    }
}
