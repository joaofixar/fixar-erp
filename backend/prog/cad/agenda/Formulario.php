<?php

namespace Fx\Prog\Cad\Agenda;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D117', 'D117_Id')
            ->texto('D117_Nome', 'Nome', array('length' => array(30, 60)))
            ->texto('D117_DDD_Telefone', 'Telefone', array('length' => array(2, 2)))
            ->texto('D117_Telefone', '', array('length' => array(10, 10)))
            ->texto('D117_Email', 'E-mail', array('length' => array(30, 60)))
            ->cep('D117_Cep', 'CEP', array('length' => array(10, 10)))
            // Fica de fora buttonSearchCep, do tipo button.
            ->texto('D117_Endereco', 'Endereço', array('length' => array(30, 60)))
            ->escolhaDaBase('D117_D018_Id', 'Estado', 'D018', 'D018_Id', 'D018_UF', '', true)
            ->escolhaDaBase('D117_D020_Id', 'Cidade', 'D020', 'D020_Id', 'D020_Nome_Cidade', '', true)
            ->areaDeTexto('D117_Observacao', 'Obervação', array('length' => array(3, 27)))
            // O nome não pode ficar vazio (D117.php:12-14). O resto do arquivo está comentado.
            ->obrigatorio('D117_Nome')
            ->definicao();
    }
}
