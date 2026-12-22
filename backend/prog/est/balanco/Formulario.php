<?php

namespace Fx\Prog\Est\Balanco;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** Os dois campos que a célula grava (est003/grid.php:1193-1194). */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T066', 'T066_Id')
            ->valor('T066_Quantidade_Balanco', 'Quantidade', 2)
            ->escolha('T066_Flag_Balanco', 'Contado', array('S' => 'Sim', 'N' => 'Não'))
            ->definicao();
    }
}
