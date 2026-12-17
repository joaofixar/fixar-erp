<?php

namespace Fx\Prog\Est\Rmadevolucaoemitidas;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** ven003GridDevolucao (src/hardness3/prog/ven/ven003/grid.php:2034-2068). */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T008')
            ->coluna('T008_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T007_Numero_Nota_Fiscal', 'NF')
            ->coluna('D001_Codigo_Produto', 'Código')
            ->coluna('T008_Descricao_Produto', 'Descrição')
            ->coluna('concat(D006R.D006_Id, " - ", D006R.D006_Codigo_CFOP)', 'CFOP Entrada')
            ->coluna('concat(D006D.D006_Id, " - ", D006D.D006_Codigo_CFOP)', 'CFOP Devolução')
            ->coluna('T008_Quantidade_Devolucao', 'Qtd Devolução', array('colunaEditar' => true))
            ->coluna('T008_Quantidade_Falta_Lancar(T008_Id)', 'Saldo')
            ->coluna('T008_Quantidade', 'Qtd')
            ->coluna('T008_Valor_Preco_Sem_Desconto_Unitario', 'Preço Unitário')
            ->coluna('T008_Valor_Total_Preco_Sem_Desconto', 'Preço Total')
            ->filtro('T007_Numero_Nota_Fiscal', 'Número Nota Fiscal', 'numero')
            ->filtro('T007_Data_Emissao', 'Data Emissão', 'data')
            ->filtroObrigatorio()
            ->juntar('LEFT JOIN D009 ON D009_Id = T008_D009_Id')
            ->juntar('LEFT JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('LEFT JOIN D001 ON D001_Id = D049_D001_Id')
            ->juntar('LEFT JOIN D006 AS D006R ON D006R.D006_Id = T008_D006_Id')
            ->juntar('LEFT JOIN D006 AS D006D ON D006D.D006_Id = D006R.D006_D006_Id')
            ->juntar('LEFT JOIN T007 ON T007_Id = T008_T007_Id')
            ->onde('T007_C004_Id = ' . $contexto->empresa)
            ->onde("T007_Flag_Cancelada != 'S'")
            ->definicao();
    }
}
