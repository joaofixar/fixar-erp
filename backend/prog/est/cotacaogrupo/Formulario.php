<?php

namespace Fx\Prog\Est\Cotacaogrupo;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** Só o comprar se grava aqui (est015CheckboxComprar, grid_func-ajax.php:27-34). */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T219', 'T219_Id')
            ->escolha('T219_Flag_Comprar', 'Comprar', array('S' => 'Sim', 'N' => 'Não'))
            ->definicao();
    }
}
