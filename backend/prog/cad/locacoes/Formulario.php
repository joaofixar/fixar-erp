<?php

namespace Fx\Prog\Cad\Locacoes;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D004', 'D004_Id')
            ->texto('D004_Local', 'Local', array('length' => array(15, 15)))
            ->areaDeTexto('D004_Descricao', 'Descrição', array('length' => array(1, 57)))
            ->escolha('D004_Flag_Tipo', 'Tipo', array('' => '', 1 => '1 - PERMITE APENAS UM PRODUTO NESTA LOCAÇÃO', 2 => '2 - PERMITE MAIS DE UM PRODUTO NESTA LOCAÇÃO'))
            ->escolhaDaBase('D004_D146_Id', 'Armazém', 'D146', 'D146_Id', 'D146_Descricao', '', true)
            ->escolha('D004_Flag_Somar_Estoque_Fisico', 'Somar Estoque', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->escolha('D004_Indicador_Propriedade', 'Indicador de propriedade', array('' => '', 0 => '0 - ITEM DE PROPRIEDADE DO INFORMANTE E EM SEU PODER', 1 => '1 - ITEM DE PROPRIEDADE DO INFORMANTE EM POSSE DE TERCEIROS', 2 => '2 - ITEM DE PROPRIEDADE DE TERCEIROS EM POSSE DO INFORMANTE'))
            // src/hardness3/configuracoes/D004.php:7: restricaoIncluirUpdate de D004_Local.
            ->obrigatorio('D004_Local')
            ->definicao();
    }
}
