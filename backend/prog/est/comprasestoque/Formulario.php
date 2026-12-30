<?php

namespace Fx\Prog\Est\Comprasestoque;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** Só a quantidade se grava aqui. */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D009', 'D009_Id')
            ->valor('D009_Quantidade_Comprar', 'Quantidade a comprar', 2)
            ->definicao();
    }
}
