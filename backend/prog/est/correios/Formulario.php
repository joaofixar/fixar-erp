<?php

namespace Fx\Prog\Est\Correios;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** O P da postagem (est002/grid.php:4423). */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T268', 'T268_Id')
            ->escolha('T268_Flag_Postagem', 'Postagem', array('S' => 'Sim', 'N' => 'Não'))
            ->definicao();
    }
}
