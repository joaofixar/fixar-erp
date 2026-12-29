<?php

namespace Fx\Prog\Imp\Gerardi;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** Só a quantidade se grava aqui (imp005validaQuantidadeDI, grid_func-ajax.php:84-100). */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        // Três casas na digitação para a quebrada chegar às Regras, em vez de ser arredondada antes.
        return Construtor::de('T296', 'T296_Id')
            ->valor('T296_Quantidade_DI', 'Quantidade na nova D.I.', 3)
            ->definicao();
    }
}
