<?php

namespace Fx\Prog\Est\Cotacaoagregados;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Cotacoes\Grade as DasCotacoes;

/** est015GridAgregados (src/hardness3/prog/est/est015/grid.php:1593-1660), sem as colunas de ids. */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T202')
            ->juntar('JOIN T219 ON T219_Id = T202_T219_Id')
            ->juntar('JOIN T218 ON T218_Id = T219_T218_Id')
            ->onde('T218_C004_Id = ' . $contexto->empresa)
            ->ordenar('T202_Id')
            ->coluna('T202_Id', 'Id', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T202_Descricao', 'Descrição', array('titulo' => true))
            ->coluna('T202_Observacao', 'Observação')
            ->coluna('T202_Valor_Unitario', 'Valor', DasCotacoes::total())
            ->definicao();
    }
}
