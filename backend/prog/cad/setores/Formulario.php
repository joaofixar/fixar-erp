<?php

namespace Fx\Prog\Cad\Setores;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D060', 'D060_Id')
            ->escolhaDaBase('D060_C008_Id', 'Departamento', 'C008', 'C008_Id', 'C008_Id,C008_Tipo', 'order by C008_Id', true)
            ->texto('D060_Descricao_Grupo', 'Descrição setor', array('length' => array(30, 40)))
            ->definicao();
    }
}
