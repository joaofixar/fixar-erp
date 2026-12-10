<?php

namespace Fx\Prog\Cad\Portadorespagar;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D031', 'D031_Id')
            ->texto('D031_Portador', 'Portador', array('length' => array(30, 60)))
            ->escolha('D031_Flag_Baixa_Automatica', 'Baixa Automática?', array('' => '', 'N' => 'Não', 'S' => 'Sim'))
            ->escolha('D031_Flag_Credito_Antecipado', 'Crédito Antecipado', array('' => '', 2 => 'Crédito Troca'))
            ->definicao();
    }
}
