<?php

namespace Fx\Prog\Est\Cotacaoparcelas;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Cotacoes\Grade as DasCotacoes;

/**
 * est015GridPagamentos (src/hardness3/prog/est/est015/grid.php:1161-1190). Fica de fora a edição de
 * prazo, vencimento, valor e portador na lista (grid_func-ajax atualizarParcelas).
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T220')
            ->juntar('JOIN T218 ON T218_Id = T220_T218_Id')
            ->juntar('LEFT JOIN D031 ON D031_Id = T220_D031_Id')
            ->onde('T218_C004_Id = ' . $contexto->empresa)
            ->ordenar('T220_Numero_Parcela')
            ->coluna('T220_Id', 'Id', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T220_Numero_Parcela', 'Parcela', array('tipo' => 'numero', 'estreita' => true, 'titulo' => true))
            ->coluna('T220_Prazos_Dias', 'Prazos', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T220_Data_Vencimento', 'Vencimento', array('tipo' => 'data'))
            ->coluna('T220_Valor_Parcela', 'Valor parcela', DasCotacoes::total())
            ->coluna('D031_Portador', 'Portador')
            ->definicao();
    }
}
