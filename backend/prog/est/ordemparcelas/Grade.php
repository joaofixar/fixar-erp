<?php

namespace Fx\Prog\Est\Ordemparcelas;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * est016GridPagamento (src/hardness3/prog/est/est016/grid.php:976-1011). O portador se altera
 * na janela da parcela; o resto, também na lista.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T226')
            ->juntar('JOIN T224 ON T224_Id = T226_T224_Id')
            ->juntar('LEFT JOIN D031 ON D031_Id = T226_D031_Id')
            ->onde('T224_C004_Id = ' . $contexto->empresa)
            ->ordenar('T226_Numero_Parcela')
            ->coluna('T226_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T226_Numero_Parcela', 'Parcela', array('tipo' => 'numero', 'estreita' => true, 'titulo' => true))
            ->coluna('T226_Prazos_Dias', 'Prazos', array('colunaEditar' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T226_Data_Vencimento', 'Vencimento', array('colunaEditar' => true, 'tipo' => 'data'))
            ->coluna('T226_Valor_Parcela', 'Valor parcela', array('colunaEditar' => true, 'tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => '2'))
            ->coluna('T226_Taxa_Juros', '% Juros', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => '2'))
            ->coluna('D031_Portador', 'Portador')
            ->definicao();
    }
}
