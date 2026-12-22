<?php

namespace Fx\Prog\Cad\Tipostransporte;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D036', 'D036_Id')
            ->texto('D036_Tipo_Transporte', 'Descrição', array('length' => array(30, 60)))
            ->escolha('D036_Flag_Correios', 'Correios?(S/N)', array('N' => 'Não', 'S' => 'Sim'), array('value' => 'N'))
            ->areaDeTexto('D036_Descricao_Ecommerce', 'Descrição ecommerce', array('length' => array(4, 35)))
            ->definicao();
    }
}
