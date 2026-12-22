<?php

namespace Fx\Prog\Est\Rma;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * RMA, produtos em garantia ou conserto (est011, src/hardness3/prog/est/est011/tab.php:16-21).
 * A remessa fica de fora: o botão e a aba estão comentados no Hardness (grid.php:101, tab.php:21).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // menu.php: Estoque > RMA [98].
        return 98;
    }

    public function nome(): string
    {
        return 'Controle';
    }

    public function titulo(): string
    {
        return 'Chamado';
    }

    public function edicao(): string
    {
        return 'ficha';
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return Grade::definicao($contexto);
    }

    public function exclui(): bool
    {
        // A coluna excluirLinha da lista (est011/grid.php:20).
        return true;
    }

    public function abasDaLista(): array
    {
        // As duas origens da nota de devolução (est011/tab.php:19-20). Cada uma grava a quantidade
        // na tabela do item (T008 ou T014), então é outra tela. Remessas não entra.
        return array(
            'emitidas' => array('rotulo' => 'Gerar nota devolução (Origem emitidas)', 'tela' => 'est/rmadevolucaoemitidas'),
            'recebidas' => array('rotulo' => 'Gerar nota de devolução (Origem recebidas)', 'tela' => 'est/rmadevolucaorecebidas'),
        );
    }

    public function filhas(): array
    {
        // A ficha do chamado já gravado (est011/tab.php:45-47).
        return array(
            'atividades' => array(
                'rotulo' => 'Atividades',
                'tela' => 'est/rmaatividades',
                'coluna' => 'D085_T182_Id',
                'edicao' => 'aoLado',
            ),
            'documentos' => array(
                'rotulo' => 'Documentos',
                'tela' => 'est/rmadocumentos',
                'coluna' => 'T271_T182_Id',
            ),
        );
    }
}
