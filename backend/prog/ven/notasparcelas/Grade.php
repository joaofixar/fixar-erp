<?php

namespace Fx\Prog\Ven\Notasparcelas;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T118')
            ->juntar('left join D027 on D027_Id=T118_D027_Id')
            ->onde('EXISTS (SELECT 1 FROM T007 WHERE T007_Id = T118_T007_Id AND T007_C004_Id = ' . (int) $contexto->empresa . ')')
            ->ordenar('T118_Numero_Parcela, T118_Id')
            ->coluna('T118_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T118_Numero_Parcela', 'Parcela', array('estreita' => true))
            ->coluna('T118_Prazos_Dias', 'Prazo', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T118_Data_Vencimento', 'Vencimento', array('tipo' => 'data', 'estreita' => true))
            ->coluna('T118_Valor_Parcela', 'Valor', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2, 'colunaTotal' => true))
            ->coluna('D027_Portador', 'Portador', array('titulo' => true))
            ->definicao();
    }
}
