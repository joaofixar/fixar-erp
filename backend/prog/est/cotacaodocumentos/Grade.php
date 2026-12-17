<?php

namespace Fx\Prog\Est\Cotacaodocumentos;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** O est015GridDocumentos (src/hardness3/prog/est/est015/grid.php:1510-1540). Abrir é o comando do registro. */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T221')
            ->juntar('JOIN T218 ON T218_Id = T221_T218_Id')
            ->juntar('left join C007 on C007_Id=T221_C007_Id')
            ->onde('T218_C004_Id = ' . $contexto->empresa)
            ->coluna('T221_Id', 'Id', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T221_Nome_Arquivo', 'Arquivo', array('titulo' => true))
            ->coluna('T221_Descricao', 'Descrição')
            ->coluna('T221_Data_Hora_Upload', 'Data UpLoad', array('tipo' => 'data'))
            ->coluna('C007_Primeiro_Nome', 'Usuário')
            ->definicao();
    }
}
