<?php

namespace Fx\Prog\Ven\Notastitulos;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** A lista da aba, com as colunas do Hardness que a ficha de consulta usa. */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T002')
            ->juntar('left join D027 on D027_Id=T002_D027_Id')
            ->juntar('left join T117 on T117_Id=T002_T117_Id')
            ->onde('EXISTS (SELECT 1 FROM T007 WHERE T007_Id = T002_T007_Id AND T007_C004_Id = ' . (int) $contexto->empresa . ')')
            ->ordenar('T002_Data_Vencimento, T002_Id')
            ->coluna('T002_Id', 'Id', array('chavePrimaria' => true, 'estreita' => true))
            ->coluna('T002_Numero_Duplicata', 'Duplicata', array('titulo' => true))
            ->coluna("CONCAT(T002_Numero_Parcela, '/', T002_Total_Parcelas) as Parcela", 'Parc', array('estreita' => true))
            ->coluna('T002_Data_Vencimento', 'Vencimento', array('estreita' => true))
            ->coluna("IF(T002_Data_Recebimento = '0000-00-00', NULL, T002_Data_Recebimento) as Recebimento", 'Recebimento', array('estreita' => true))
            ->coluna('T002_Valor_Duplicata', 'Valor', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2, 'colunaTotal' => true))
            ->coluna('T002_Valor_Recebido', 'Recebido', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2, 'colunaTotal' => true))
            ->coluna('T002_Valor_Saldo', 'Saldo', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2, 'colunaTotal' => true))
            ->coluna('D027_Portador', 'Portador', array('estreita' => true))
            ->coluna('T117_Nosso_Numero', 'Nosso número', array('estreita' => true))
            ->coluna("IF(T002_Flag_Cancelada = 'S', 'Cancelado', '') as Situacao", 'Situação', array('estreita' => true))
            ->definicao();
    }
}
