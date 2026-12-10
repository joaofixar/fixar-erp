<?php

namespace Fx\Prog\Cad\Instituicoes;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D062', 'D062_Id')
            ->texto('D062_Nome_Banco', 'Banco', array('length' => array(30, 60)))
            ->texto('D062_Numero_Banco', 'Número', array('length' => array(30, 60)))
            // src/hardness3/configuracoes/D062.php:5-10: o número é obrigatório; a duplicidade fica nas Regras.
            ->obrigatorio('D062_Numero_Banco')
            ->definicao();
    }
}
