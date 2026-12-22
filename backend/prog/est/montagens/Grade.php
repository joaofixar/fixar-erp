<?php

namespace Fx\Prog\Est\Montagens;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;

/** est007/grid.php:20-37. */
final class Grade
{
    public static function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T047')
            ->coluna('T047_Id', 'Número', array('chavePrimaria' => true))
            ->coluna('T047_Data', 'Data')
            ->coluna('T047_Observacao', 'Observação')
            ->coluna('C007_Primeiro_Nome', 'Usuário')
            ->coluna('T047_Flag_Status', 'Finalizado')
            ->filtro('T047_Id', 'Número', 'numero')
            ->filtro('T047_Data', 'Data', 'data')
            ->filtro('T047_Observacao', 'Observação', 'texto', true)
            ->juntar('LEFT JOIN C007 ON C007_Id = T047_C007_Id')
            ->onde('T047_C004_Id = ' . $contexto->empresa)
            ->ordenar('T047_Id DESC')
            ->definicao();
    }
}
