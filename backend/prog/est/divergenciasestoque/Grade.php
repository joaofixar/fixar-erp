<?php

namespace Fx\Prog\Est\Divergenciasestoque;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;

/** est001/grid.php:14-29. */
final class Grade
{
    public static function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T029')
            ->coluna('T029_Id', 'Número', array('chavePrimaria' => true))
            ->coluna('T029_Data', 'Data')
            ->coluna('T029_Descricao', 'Descrição')
            ->coluna('C007_Primeiro_Nome', 'Usuário')
            ->coluna('T029_Flag_Ok', 'Status')
            ->filtro('T029_Id', 'Número', 'numero')
            ->filtro('T029_Descricao', 'Descrição', 'texto', true)
            ->filtro('T029_Data', 'Data', 'data')
            ->juntar('LEFT JOIN C007 ON C007_Id = T029_C007_Id')
            ->onde('T029_C004_Id = ' . $contexto->empresa)
            ->ordenar('T029_Id DESC')
            ->definicao();
    }
}
