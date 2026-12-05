<?php

namespace Fx\Prog\Ven\Condicoes;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * Uma linha por faixa, no formato da operação: as condições unidas no texto gravado,
 * o valor mínimo e o valor máximo.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('fx_faixa_pagamento')
            ->ordenar('valor_minimo')
            ->coluna('id', 'Id', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('parcelas', 'Parcelas')
            ->coluna("FORMAT(valor_minimo, 2, 'de_DE') as Minimo", 'Valor mínimo', array('tipo' => 'numero', 'estreita' => true))
            ->coluna("FORMAT(valor_maximo, 2, 'de_DE') as Maximo", 'Valor máximo', array('tipo' => 'numero', 'estreita' => true))
            ->filtro('parcelas', 'Parcelas')
            ->definicao();
    }
}
