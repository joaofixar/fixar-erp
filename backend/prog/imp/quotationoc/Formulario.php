<?php

namespace Fx\Prog\Imp\Quotationoc;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** Só a quantidade a trazer se grava aqui. */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T225', 'T225_Id')
            ->valor('T225_Quantidade_Dividir', 'Quantidade a trazer', 2)
            ->definicao();
    }
}
