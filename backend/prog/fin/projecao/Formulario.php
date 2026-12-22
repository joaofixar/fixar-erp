<?php

namespace Fx\Prog\Fin\Projecao;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * O que a célula grava, onde o legado grava (editarCampo do fin009): o valor e o Confirmado na
 * T018; o grupo DRE na conta (D014), que é a mesma em todos os meses.
 */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T018', 'T018_Id')
            ->ligada('D014', 'D014_Id = T018_D014_Id')
            ->valor('T018_Valor', 'Valor projetado')
            ->escolha('T018_Flag_Confirmado', 'Confirmado', array('S' => 'Sim', 'N' => 'Não'))
            ->escolha('D014_Grupo_DRE', 'Grupo DRE', array('' => '', 1 => '1-Despesas com vendas', 2 => '2-Despesas administrativas', 3 => '3-Participações no lucro', 4 => '4-Impostos', 5 => '5-Investimentos', 6 => '6-Receita bruta', 7 => '7-Devoluções', 8 => '8-Fornecedores'))
            ->definicao();
    }
}
