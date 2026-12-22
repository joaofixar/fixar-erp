<?php

namespace Fx\Prog\Cad\Avisoperfis;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('C036')
            ->juntar('LEFT JOIN C004 ON C004_Id = C036_C004_Id')
            ->juntar('LEFT JOIN C021 ON C021_Id = C036_C021_Id')
            ->juntar('LEFT JOIN C007 ON C007_Id = C036_C007_Id')
            ->coluna('C036_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('C004_Nome_Abreviado', 'Empresa')
            ->coluna('C021_Nome_Perfil', 'Perfil', array('titulo' => true))
            ->coluna('C007_Nome', 'Usuário')
            ->coluna('C036_Data_Inicial', 'Data inicial', array('tipo' => 'data'))
            ->coluna('C036_Data_Final', 'Data final', array('tipo' => 'data'))
            ->definicao();
    }
}
