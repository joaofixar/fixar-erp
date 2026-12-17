<?php

namespace Fx\Prog\Est\Ordemdocumentos;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** est016GridDocumentos (grid.php:1223-1231). Abrir é o comando do registro. */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T227')
            ->juntar('JOIN T224 ON T224_Id = T227_T224_Id')
            ->juntar('left join C007 on C007_Id=T227_C007_Id')
            ->onde('T224_C004_Id = ' . $contexto->empresa)
            ->coluna('T227_Id', 'Id', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T227_Nome_Arquivo', 'Arquivo', array('titulo' => true))
            ->coluna('T227_Descricao', 'Descrição')
            ->coluna('T227_Data_Hora_Upload', 'Data Upload', array('tipo' => 'data'))
            ->coluna('C007_Primeiro_Nome', 'Usuário')
            ->definicao();
    }
}
