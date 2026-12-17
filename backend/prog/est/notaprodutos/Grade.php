<?php

namespace Fx\Prog\Est\Notaprodutos;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** Os itens da nota (T014). A nota vem da ficha. */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T014')
            ->juntar('JOIN T013 ON T013_Id = T014_T013_Id')
            ->juntar('LEFT JOIN D037 ON D037_Id = T014_D037_Id')
            ->onde('T013_C004_Id = ' . $contexto->empresa)
            ->ordenar('T014_Id')
            ->coluna('T014_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T014_Codigo_Produto', 'Código', array('estreita' => true, 'titulo' => true))
            ->coluna('T014_Codigo_Produto_Fornecedor', 'Cód. forn.', array('estreita' => true))
            ->coluna('T014_Descricao_Produto', 'Descrição')
            ->coluna('D037_Unidade', 'Un', array('estreita' => true))
            ->coluna('T014_Classificacao_Fiscal', 'NCM', array('estreita' => true))
            ->coluna('T014_Quantidade', 'Qtde', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => '3'))
            ->coluna('T014_Valor_Custo_Unitario', 'Preço', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => '4'))
            ->definicao();
    }
}
