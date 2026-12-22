<?php

namespace Fx\Prog\Cad\Comexconfig;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D118', 'D118_Id')
            ->texto('D118_Nome', 'Nome', array('length' => array(60, 80)))
            ->texto('D118_Estado', 'Estado', array('length' => array(30, 80)))
            ->texto('D118_Cidade', 'Cidade', array('length' => array(30, 80)))
            ->escolhaDaBase('D118_D030_Id', 'País', 'D030', 'D030_Id', 'D030_Nome_Pais,D030_Codigo_Area', '', false)
            ->escolha('D118_Flag_Tipo', 'Tipo DI', array('' => '...', 'N' => 'Normal', 'S' => 'Simplificada', 'X' => 'Nenhuma'))
            // src/hardness3/configuracoes/D118.php:2: restricaoIncluirUpdate de D118_Nome.
            ->obrigatorio('D118_Nome')
            // src/hardness3/configuracoes/D118.php:5: restricaoIncluirUpdate de D118_Estado.
            ->obrigatorio('D118_Estado')
            // src/hardness3/configuracoes/D118.php:8: restricaoIncluirUpdate de D118_Cidade.
            ->obrigatorio('D118_Cidade')
            // src/hardness3/configuracoes/D118.php:11: restricaoIncluirUpdate de D118_Flag_Tipo.
            ->obrigatorio('D118_Flag_Tipo')
            // src/hardness3/configuracoes/D118.php:15: restricaoIncluirUpdate de D118_D030_Id.
            ->obrigatorio('D118_D030_Id')
            ->existe('D118_D030_Id', 'D030_Id')
            ->definicao();
    }
}
