<?php

namespace Fx\Prog\Est\Rmadocumentos;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** est011GridDocumentos (src/hardness3/prog/est/est011/grid.php:405-431). */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T271')
            ->coluna('T271_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T271_Nome_Arquivo', 'Arquivo')
            ->coluna('T271_Descricao', 'Descrição')
            ->coluna('T271_Data_Hora_Upload', 'Data UpLoad', array('tipo' => 'data'))
            ->coluna('C007_Primeiro_Nome', 'Usuário')
            ->juntar('LEFT JOIN C007 ON C007_Id = T271_C007_Id')
            ->juntar('LEFT JOIN T182 ON T182_Id = T271_T182_Id')
            ->juntar('LEFT JOIN D009 ON D009_Id = T182_D009_Id')
            ->onde('D009_C004_Id = ' . $contexto->empresa)
            ->definicao();
    }
}
