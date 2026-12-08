<?php

namespace Fx\Prog\Cad\Aplicacoes;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D015', 'D015_Id')
            ->escolhaDaBase('D015_C008_Id', 'Tipo Produtos', 'C008', 'C008_Id', 'C008_Tipo', 'order by C008_Tipo', true)
            ->texto('D015_Nome_Grupo', 'Nome Grupo', array('length' => array(30, 40)))
            ->texto('D015_Codigo_Padrao', 'Código Padrão', array('length' => array(20, 40)))
            ->texto('D015_Descricao_Padrao', 'Descrição Padrão', array('length' => array(30, 40)))
            ->definicao();
    }
}
