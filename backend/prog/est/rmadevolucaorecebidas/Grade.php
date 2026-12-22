<?php

namespace Fx\Prog\Est\Rmadevolucaorecebidas;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** ven003GridDevolucaoRecebidas (src/hardness3/prog/ven/ven003/grid.php:2376-2416). */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T014')
            ->coluna('T014_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D001_Codigo_Produto', 'Código')
            ->coluna('T014_Descricao_Produto', 'Descrição')
            ->coluna('concat(D006R.D006_Id, " - ", D006R.D006_Codigo_CFOP)', 'CFOP Entrada')
            ->coluna('concat(D006D.D006_Id, " - ", D006D.D006_Codigo_CFOP)', 'CFOP Devolução')
            ->coluna('T014_Quantidade', 'Quantidade')
            ->coluna('T014_Quantidade_Falta_Lancar(T014_Id)', 'Saldo')
            ->coluna('T014_Quantidade_Devolucao', 'Qtd Devolução', array('colunaEditar' => true))
            ->coluna('T014_Valor_Custo_Unitario', 'Preço Unitário')
            ->coluna('T014_Valor_Total_Custo', 'Preço Total')
            ->coluna("(SELECT GROUP_CONCAT(DISTINCT T007_Numero_Nota_Fiscal SEPARATOR ' | ') FROM T008 LEFT JOIN T007 ON T007_Id = T008_T007_Id WHERE T008_T014_Id = T014_Id)", 'Notas geradas')
            ->filtro('T013_Numero_Nota_Fiscal', 'Número Nota Fiscal', 'numero')
            ->filtro('D024_Nome_Empresa,D024_Nome_Fantasia', 'Empresa')
            ->filtroObrigatorio()
            ->juntar('LEFT JOIN D009 ON D009_Id = T014_D009_Id')
            ->juntar('LEFT JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('LEFT JOIN D001 ON D001_Id = D049_D001_Id')
            ->juntar('LEFT JOIN D006 AS D006R ON D006R.D006_Id = T014_D006_Id')
            ->juntar('LEFT JOIN D006 AS D006D ON D006D.D006_Id = D006R.D006_D006_Id')
            ->juntar('LEFT JOIN T013 ON T013_Id = T014_T013_Id')
            ->juntar('LEFT JOIN D024 ON D024_Id = T013_D024_Id')
            ->onde('T013_C004_Id = ' . $contexto->empresa)
            ->onde("T013_Flag_Cancelada != 'S'")
            ->definicao();
    }
}
