<?php

namespace Fx\Prog\Imp\Gerarpo;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** Só a quantidade se grava aqui. */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        // Três casas na digitação para a quebrada chegar às Regras, em vez de ser arredondada antes.
        return Construtor::de('T294', 'T294_Id')
            ->valor('T294_Quantidade_PO', 'Quantidade na nova PO', 3)
            ->definicao();
    }
}
