<?php

namespace Fx\Prog\Cad\Marcas;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D082', 'D082_Id')
            ->escolhaDaBase('D082_C008_Id', 'Tipo', 'C008', 'C008_Id', 'C008_Tipo', '', false)
            ->texto('D082_Marca', 'Marca', array('length' => array(30, 40)))
            ->texto('D082_Codigo_Padrao', 'Código Padrão', array('length' => array(30, 30)))
            ->valor('D082_Percentual_Acrescimo', 'Acréscimo(%)', 2, array('length' => array(30, 30)))
            ->escolha('D082_Flag_Ativo', 'Ativo', array('S' => 'SIM', 'N' => 'NÃO'), array('value' => 'S'))
            ->definicao();
    }
}
