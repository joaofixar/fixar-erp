<?php

namespace Fx\Prog\Cad\Despesascomex;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D191', 'D191_Id')
            ->texto('D191_Descricao_Despesa', 'Despesa', array('length' => array(60, 100)))
            ->escolha('D191_Tipo_Despesa', 'Tipo Despesa', array('0' => '...', '1' => 'Outros', '2' => 'THC', '3' => 'Seguro', '4' => 'Siscomex', '5' => 'AFRMM', '6' => 'Frete'), array('value' => '0'))
            ->escolha('D191_Tipo', 'Tipo', array('0' => '...', '1' => 'Outras despesas', '2' => 'Despesa Aduaneira', '3' => 'Despesa Acessória'), array('value' => '0'))
            ->definicao();
    }
}
