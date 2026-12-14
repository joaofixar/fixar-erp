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

    /** O primeiro item da faixa; a aba do shell leva o nome da entrada do menu (docs/adr/0030). */
    public function nome(): string
    {
        return 'Fornecedores';
    }

    /**
     * A faixa do srm001TabGeral (tab.php:34-63), com as telas que já migraram. Cada item só
     * aparece com a C029 da tela de destino.
     */
    public function abasDaLista(): array
    {
        return array(
            'notas' => array('rotulo' => 'Notas Fiscais Recebidas', 'tela' => 'est/notasrecebidas'),
        );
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
