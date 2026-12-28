<?php

namespace Fx\Prog\Ven\Notasitens;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** A lista da aba, com as colunas do Hardness que a ficha de consulta usa. */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T008')
            ->juntar('left join D009 on D009_Id=T008_D009_Id')
            ->juntar('left join D049 on D049_Id=D009_D049_Id')
            ->juntar('left join D082 on D082_Id=D049_D082_Id')
            ->juntar('left join D037 on D037_Id=T008_D037_Id')
            ->juntar('left join D006 on D006_Id=T008_D006_Id')
            ->juntar('left join T066 on T066_Id=T008_T066_Id')
            ->juntar('left join D004 on D004_Id=T066_D004_Id')
            ->onde('EXISTS (SELECT 1 FROM T007 WHERE T007_Id = T008_T007_Id AND T007_C004_Id = ' . (int) $contexto->empresa . ')')
            ->ordenar('T008_Id')
            ->coluna('T008_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T008_Codigo_Produto', 'Código', array('estreita' => true))
            ->coluna('T008_Descricao_Produto', 'Produto', array('titulo' => true))
            ->coluna('D082_Marca', 'Marca', array('estreita' => true))
            ->coluna('D037_Unidade', 'Un', array('estreita' => true))
            ->coluna('D004_Local', 'Locação', array('estreita' => true))
            ->coluna('T008_Quantidade', 'Qtde', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2))
            ->coluna('T008_Valor_Preco_Sem_Desconto_Unitario', 'Preço', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2))
            ->coluna('T008_Percentual_Desconto', 'Desc %', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2))
            ->coluna('T008_Valor_Total_Preco_Sem_Desconto', 'Total', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2, 'colunaTotal' => true))
            ->coluna('D006_Codigo_CFOP', 'CFOP', array('estreita' => true))
            ->coluna('T008_Aliquota_IPI', 'IPI %', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2))
            ->definicao();
    }
}
