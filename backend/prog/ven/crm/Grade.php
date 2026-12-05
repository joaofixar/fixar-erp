<?php

namespace Fx\Prog\Ven\Crm;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * As listas do C.R.M.: os orçamentos da T003 (ven001/grid.php, ven001GridPrincipalOrcamentos)
 * e, na aba ao lado, os pedidos da T005 (ven002/grid.php, ven002grid01). O clique na linha
 * abre a janela livre do documento (frontend/src/desktop/livres/ven/crm.tsx).
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T003')
            ->juntar('left join D024 on D024_Id=T003_D024_Id')
            ->juntar('left join D006 on D006_Id=T003_D006_Id')
            ->juntar('left join C007 as Vendedor on Vendedor.C007_Id=T003_C007_Id_Vendedor_Interno')
            // ven001/grid.php: a grade é da empresa da tela (T003_C004_Id).
            ->onde('T003_C004_Id = ' . $contexto->empresa)
            // A grade do legado não fixa a ordem (ven001/grid.php:67-82). O número maior vem primeiro.
            ->ordenar('T003_Id DESC')
            ->coluna('T003_Id', 'Orçamento', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T003_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('D024_Nome_Fantasia', 'Nome fantasia', array('titulo' => true))
            ->coluna('D006_Codigo_CFOP', 'CFOP', array('estreita' => true))
            // O colunaCasasDecimais do legado: duas casas, no formato 1.234,56.
            ->coluna("FORMAT(T003_Valor_Total, 2, 'de_DE') as Total", 'Valor total', array('tipo' => 'numero', 'estreita' => true))
            ->coluna(self::statusDoOrcamento(), 'Status', array('estreita' => true))
            ->coluna('Vendedor.C007_Primeiro_Nome as Vendedor', 'Vendedor')
            ->filtro('T003_Id', 'Orçamento', 'numero')
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia', 'Cliente')
            ->filtro('Vendedor.C007_Primeiro_Nome', 'Vendedor')
            ->filtroEscolha('T003_Flag_Status_Orcamento', 'Status', Documentos::STATUS_ORCAMENTO, 'Todos')
            ->filtro('T003_Data_Emissao', 'Emissão', 'data')
            ->definicao();
    }

    /** A aba Pedidos: a lista da T005, sem os agrupados (ven002/grid.php:136). */
    public static function pedidos(Contexto $contexto): Definicao
    {
        return Construtor::de('T005')
            ->juntar('left join D024 on D024_Id=T005_D024_Id')
            ->juntar('left join C007 as Vendedor on Vendedor.C007_Id=T005_C007_Id_Vendedor_Interno')
            ->onde('T005_C004_Id = ' . $contexto->empresa)
            // ven002/grid.php:136: o pedido agrupado em outro fica de fora da grade.
            ->onde('(T005_T005_Id_Agrupado <= 0 OR T005_T005_Id_Agrupado IS NULL)')
            ->ordenar('T005_Id DESC')
            ->coluna('T005_Id', 'Pedido', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T005_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('D024_Nome_Fantasia', 'Nome fantasia', array('titulo' => true))
            ->coluna("FORMAT(T005_Valor_Total, 2, 'de_DE') as Total", 'Valor total', array('tipo' => 'numero', 'estreita' => true))
            // ven002/grid.php: o status do pedido é o nome gravado na própria T005.
            ->coluna('T005_Nome_Status', 'Status')
            ->coluna('Vendedor.C007_Primeiro_Nome as Vendedor', 'Vendedor')
            ->filtro('T005_Id', 'Pedido', 'numero')
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia', 'Cliente')
            ->filtro('Vendedor.C007_Primeiro_Nome', 'Vendedor')
            ->filtro('T005_Nome_Status', 'Status')
            ->filtro('T005_Data_Emissao', 'Emissão', 'data')
            ->definicao();
    }

    /**
     * O campoStatus do legado (ven001/grid_func-callback.php:49-72) em SQL: o rótulo do flag e,
     * no Negado, a observação da alçada ao lado.
     */
    private static function statusDoOrcamento(): string
    {
        $caso = 'CASE T003_Flag_Status_Orcamento';
        foreach (Documentos::STATUS_ORCAMENTO as $flag => $rotulo) {
            $valor = $flag === 'N'
                ? "CONCAT('" . $rotulo . "', IF(TRIM(IFNULL(T003_Liberou_Alcada_Observacao_Nao_Liberado, '')) = '', '',"
                    . " CONCAT(' - ', TRIM(T003_Liberou_Alcada_Observacao_Nao_Liberado))))"
                : "'" . $rotulo . "'";
            $caso .= " WHEN '" . $flag . "' THEN " . $valor;
        }
        return $caso . " ELSE '' END as Status";
    }
}
