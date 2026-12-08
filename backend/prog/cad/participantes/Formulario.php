<?php

namespace Fx\Prog\Cad\Participantes;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('C043', 'C043_Id')
            // prog/cad/cad068/form.php:56-58. O CPF e o CNPJ só conferem os dígitos quando preenchidos
            // (configuracoes/C043.php:6-17).
            ->texto('C043_Nome_Autorizado', 'Nome', array('length' => array(50, 120)))
            ->cpf('C043_CPF', 'CPF', array('length' => array(11, 14)))
            ->cnpj('C043_CNPJ', 'CNPJ', array('length' => array(18, 18)))
            ->definicao();
    }
}
