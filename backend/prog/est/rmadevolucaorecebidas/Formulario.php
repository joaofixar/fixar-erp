<?php

namespace Fx\Prog\Est\Rmadevolucaorecebidas;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** A célula Qtd Devolução grava em T014 (ven003/grid.php:2391). */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T014', 'T014_Id')
            ->valor('T014_Quantidade_Devolucao', 'Qtd Devolução', 3)
            ->definicao();
    }
}
