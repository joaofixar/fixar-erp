<?php

namespace Fx\Prog\Est\Rmadevolucaoemitidas;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** A célula Qtd Devolução grava em T008 (ven003/grid.php:2046). */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T008', 'T008_Id')
            ->valor('T008_Quantidade_Devolucao', 'Qtd Devolução', 2)
            ->definicao();
    }
}
