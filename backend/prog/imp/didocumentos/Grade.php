<?php

namespace Fx\Prog\Imp\Didocumentos;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    /** A C031 MostrarDocDispesaNaDI em N deixa os das despesas só na despesa (grid.php:855-858). */
    public function definicao(Contexto $contexto): Definicao
    {
        $grade = self::documentos($contexto);
        return ($contexto->configuracao('MostrarDocDispesaNaDI') === 'N' ? $grade->onde('IFNULL(T155_T168_Id, 0) = 0') : $grade)->definicao();
    }

    public static function documentos(Contexto $contexto): Construtor
    {
        return Construtor::de('T155')
            ->juntar('JOIN T075 ON T075_Id = T155_T075_Id')
            ->juntar('LEFT JOIN T168 ON T168_Id = T155_T168_Id')
            ->juntar('LEFT JOIN C007 ON C007_Id = T155_C007_Id')
            ->onde('T075_C004_Id = ' . $contexto->empresa)
            ->ordenar('T155_Id')
            ->coluna('T155_Id', 'Id', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T155_Nome_Arquivo', 'Arquivo', array('titulo' => true))
            ->coluna('T155_Descricao', 'Descrição')
            ->coluna('T168_Descricao', 'Despesa')
            ->coluna('T155_Data_Hora_Upload', 'Data upload', array('tipo' => 'data'))
            ->coluna('C007_Primeiro_Nome', 'Usuário');
    }
}
