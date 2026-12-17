<?php

namespace Fx\Prog\Cad\Equipes;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('fx_equipe', 'id')
            ->texto('nome', 'Equipe', array('length' => array(30, 60)))
            ->escolha('ativo', 'Ativa', array('1' => 'Sim', '0' => 'Não'), array('value' => '1'))
            ->obrigatorio('nome')
            ->definicao();
    }
}
