<?php

namespace Fx\Prog\Fis\Paises;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D030', 'D030_Id')
            ->texto('D030_Nome_Pais', 'Nome País', array('length' => array(30, 60)))
            ->texto('D030_Sigla_Pais', 'Sigla', array('length' => array(20, 40)))
            ->texto('D030_Codigo_Pais', 'Código País', array('length' => array(20, 40)))
            ->texto('D030_Codigo_Area', 'Código Área', array('length' => array(20, 40)))
            // src/hardness3/configuracoes/D030.php:2: restricaoIncluirUpdate de D030_Nome_Pais.
            ->obrigatorio('D030_Nome_Pais')
            // src/hardness3/configuracoes/D030.php:5: restricaoIncluirUpdate de D030_Sigla_Pais.
            ->obrigatorio('D030_Sigla_Pais')
            // src/hardness3/configuracoes/D030.php:8: restricaoIncluirUpdate de D030_Codigo_Pais.
            ->obrigatorio('D030_Codigo_Pais')
            // src/hardness3/configuracoes/D030.php:11: restricaoIncluirUpdate de D030_Codigo_Area.
            ->obrigatorio('D030_Codigo_Area')
            ->definicao();
    }
}
