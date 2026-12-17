<?php

namespace Fx\Prog\Est\Conhecimentosnotas;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** est005GridCadastroNotasRelacionadas (grid.php:337-356). */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T085')
            ->juntar('LEFT JOIN T007 ON T085_T007_Id = T007_Id')
            ->juntar('LEFT JOIN T013 ON T085_T013_Id = T013_Id')
            ->juntar('JOIN T084 ON T084_Id = T085_T084_Id')
            ->onde('T084_C004_Id = ' . $contexto->empresa)
            ->ordenar('T085_Id')
            ->coluna('T085_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T085_Flag_Tipo_Nota', 'Tipo', array('estreita' => true))
            ->coluna('T085_Numero_Nota_Fiscal', 'Nota Fiscal')
            ->coluna('T085_Valor_Total_Nota', 'Valor NF', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => '2'))
            ->coluna('T085_Valor_Rateio', 'Valor Rateio', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => '2', 'colunaEditar' => true))
            ->coluna('T085_Flag_Fechado', 'Nota Lançada', array('estreita' => true))
            ->coluna('T007_Valor_Frete_Calculado', 'Frete calculado', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => '2'))
            ->definicao();
    }
}
