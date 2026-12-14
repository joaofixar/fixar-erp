<?php

namespace Fx\Prog\Est\Srm;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * S.R.M. no desktop novo (srm001 do Hardness, menu Estoque > S.R.M. [181]). A lista principal é a
 * de fornecedores (Grade.php). A faixa ganha as telas de compra conforme migram
 * (.scratch/srm/spec.md); até lá, o S.R.M. do Hardness segue no menu ao lado.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Estoque > S.R.M. [181].
        return 181;
    }

    public function nome(): string
    {
        return 'S.R.M.';
    }

    public function titulo(): string
    {
        return 'Fornecedor';
    }

    /**
     * A linha abre a visão do fornecedor (srm001ContentPrincipalSRM) numa janela livre, cujo
     * desenho é do front (frontend/src/desktop/livres/est/srm.tsx). Ela fala pelas consultas e comandos abaixo.
     */
    public function edicao(): string
    {
        return 'livre';
    }

    public function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        return match ($nome) {
            'fornecedor' => Fornecedor::cabecalho($contexto, $dados),
            'recentes' => Fornecedor::recentes($contexto),
            default => null,
        };
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return match ($nome) {
            'lembrar' => Fornecedor::lembrar($contexto, $dados),
            'esquecer' => Fornecedor::esquecer($contexto, $dados),
            default => null,
        };
    }
}
