<?php

namespace Fx\Prog\Est\Notaparcelas;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** A lista de parcelas. Prazo e valor editam na célula, como a grade do legado. */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T154')
            ->juntar('JOIN T013 ON T013_Id = T154_T013_Id')
            ->juntar('LEFT JOIN D031 ON D031_Id = T154_D031_Id')
            ->onde('T013_C004_Id = ' . $contexto->empresa)
            ->ordenar('T154_Numero_Parcela')
            ->coluna('T154_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T154_Numero_Parcela', 'Parcela', array('tipo' => 'numero', 'estreita' => true, 'titulo' => true))
            ->coluna('T154_Prazos_Dias', 'Prazo', array('tipo' => 'numero', 'estreita' => true, 'colunaEditar' => true))
            ->coluna('T154_Data_Vencimento', 'Vencimento', array('tipo' => 'data', 'colunaEditar' => true))
            ->coluna('T154_Valor_Parcela', 'Valor', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => '2', 'colunaEditar' => true))
            ->coluna('D031_Portador', 'Portador')
            ->definicao();
    }
}
