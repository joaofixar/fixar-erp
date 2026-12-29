<?php

namespace Fx\Prog\Imp\Dichecklist;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** imp003GridCheckList (src/hardness3/prog/imp/imp003/grid.php:1007-1117), com as três células que ele edita. */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        $editar = array('colunaEditar' => true);
        return Construtor::de('T161')
            ->juntar('JOIN T075 ON T075_Id = T161_T075_Id')
            ->juntar('LEFT JOIN D122 ON D122_Id = T161_D122_Id')
            ->onde('T075_C004_Id = ' . $contexto->empresa)
            ->ordenar('T161_D122_Id, T161_Id')
            ->coluna('T161_Id', 'Id', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('D122_Descricao', 'Descrição', array('titulo' => true))
            ->coluna('T161_Flag_Ok', 'OK', array('colunaAlinhar' => 'center') + $editar)
            ->coluna('T161_Data', 'Data', array('estreita' => true) + $editar)
            ->coluna('T161_Observacao', 'Observação', $editar)
            ->filtro('D122_Descricao', 'Descrição')
            ->filtroEscolha('T161_Flag_Ok', 'OK', array('S' => 'Sim', 'N' => 'Não'), 'Todos')
            ->definicao();
    }
}
