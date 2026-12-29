<?php

namespace Fx\Prog\Imp\Dichecklist;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T161', 'T161_Id')
            ->escolhaDaBase('T161_D122_Id', 'Item', 'D122', 'D122_Id', 'D122_Descricao')
            ->escolha('T161_Flag_Ok', 'OK', array('S' => 'Sim', 'N' => 'Não'), array('largura' => 3))
            ->data('T161_Data', 'Data')
            ->texto('T161_Observacao', 'Observação', array('maximo' => 150))
            ->campo('T161_T075_Id', 'hidden', 'D.I.')
            ->somenteLeitura('T161_D122_Id')
            ->definicao();
    }
}
