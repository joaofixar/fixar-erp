<?php

namespace Fx\Prog\Imp\Dipagar;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Pagar\Grade as Titulos;

/** Os títulos do S.R.M., só os de D.I. e sem os cancelados. O valor e a cotação em moeda estrangeira (grid.php:1445-1618) não vêm. */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Titulos::titulos($contexto)
            ->onde('T015_T075_Id > 0')
            ->onde("IFNULL(T015_Flag_Cancelada, '') != 'S'")
            ->definicao();
    }
}
