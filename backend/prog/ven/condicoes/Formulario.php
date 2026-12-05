<?php

namespace Fx\Prog\Ven\Condicoes;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * Os dois valores e o texto das condições. Ao gravar, Regras parte o texto
 * e substitui as linhas de fx_condicao_pagamento.
 */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('fx_faixa_pagamento', 'id')
            ->valor('valor_minimo', 'Valor mínimo')
            ->valor('valor_maximo', 'Valor máximo')
            ->areaDeTexto('parcelas', 'Parcelas', array('length' => array(3, 60)))
            ->obrigatorio('valor_minimo', 'valor_maximo', 'parcelas')
            ->definicao();
    }
}
