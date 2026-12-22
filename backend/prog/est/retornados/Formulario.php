<?php

namespace Fx\Prog\Est\Retornados;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** A ficha só existe para o Excluir tirar a linha da fila. */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T238', 'T238_Id')->definicao();
    }
}
