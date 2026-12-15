<?php

namespace Fx\Prog\Est\Cotacaoservicos;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Cotacoes\Grade as DasCotacoes;

/**
 * est015GridServicos (src/hardness3/prog/est/est015/grid.php:925-1009). A quantidade confirmada se
 * edita na lista, como lá. O total é o T223_Valor_Total (o legado repete o valor unitário). Fica de
 * fora o status dos serviços, que lê a ordem de serviço do pedido.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T223')
            ->juntar('JOIN T218 ON T218_Id = T223_T218_Id')
            ->juntar('LEFT JOIN T219 ON T219_Id = T223_T219_Id')
            ->juntar('LEFT JOIN D009 ON D009_Id = T219_D009_Id')
            ->juntar('LEFT JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('LEFT JOIN D001 ON D001_Id = D049_D001_Id')
            ->juntar('LEFT JOIN D116 ON D116_Id = T223_D116_Id')
            ->onde('T218_C004_Id = ' . $contexto->empresa)
            ->ordenar('T223_Id')
            ->coluna('T223_Id', 'OS', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T223_Titulo', 'Título', array('titulo' => true))
            ->coluna('T223_Quantidade_Confirmada', 'Qtd Confirmada', array('tipo' => 'numero', 'estreita' => true, 'colunaEditar' => true))
            ->coluna('T223_Quantidade', 'Qtde', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T223_Valor_Unitario', 'Valor', DasCotacoes::valor())
            ->coluna('T223_Valor_Total', 'Total', DasCotacoes::total())
            ->coluna('D001_Descricao_Produto', 'Produto')
            ->coluna('T223_Descricao', 'Descrição')
            ->coluna('D116_Placa', 'Veículo', array('estreita' => true))
            ->coluna('T223_Tempo_Estimado', 'Tempo', array('estreita' => true))
            ->coluna('T223_Hora_Inicio', 'Início', array('tipo' => 'data'))
            ->coluna('T223_Hora_Fim', 'Fim', array('tipo' => 'data'))
            ->definicao();
    }
}
