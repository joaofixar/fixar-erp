<?php

namespace Fx\Prog\Cad\Moedas;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D044', 'D044_Id')
            ->texto('D044_Moeda', 'Moeda')
            ->texto('D044_Simbolo', 'Símbolo')
            ->definicao();
    }
}
