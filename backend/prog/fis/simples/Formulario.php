<?php

namespace Fx\Prog\Fis\Simples;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T134', 'T134_Id')
            ->valor('T134_Faixa_Inicial', 'Faixa Inicial', 2, array('length' => array(10, 15)))
            ->valor('T134_Faixa_Final', 'Faixa Final', 2, array('length' => array(10, 15)))
            ->valor('T134_Aliquota', 'Aliquota', 2, array('length' => array(10, 15)))
            ->valor('T134_IRPJ', 'IRPJ', 2, array('length' => array(10, 15)))
            ->valor('T134_CSLL', 'CSLL', 2, array('length' => array(10, 15)))
            ->valor('T134_COFINS', 'COFINS', 2, array('length' => array(10, 15)))
            ->valor('T134_PIS', 'PIS', 2, array('length' => array(10, 15)))
            ->valor('T134_INSS_CPP', 'INSS/CPP', 2, array('length' => array(10, 15)))
            ->valor('T134_ICMS', 'ICMS', 2, array('length' => array(10, 15)))
            ->valor('T134_IPI', 'IPI', 2, array('length' => array(10, 15)))
            ->valor('T134_Reducao_Base_ICMS', 'Reducao Base Cálculo ICMS', 2, array('length' => array(10, 15)))
            ->texto('T134_Tipo', 'Tipo')
            ->definicao();
    }
}
