<?php

namespace Fx\Prog\Est\Notasdofornecedor;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * O srm001GridNotasRecebidasFornecedor (src/hardness3/prog/srm/srm001/grid.php:559-804). Difere da lista
 * do est004: não tem o filtro de vendedor, o comprador é o da OC e o CFOP junta os dos itens.
 * Ficam de fora as colunas de ação (Estoque, Cancelar, DANFE, XML) e a cor da linha.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T013')
            ->juntar('left join T014 on T014_T013_Id=T013_Id')
            ->juntar('left join T225 on T225_Id=T014_T225_Id')
            ->juntar('left join T224 on T224_Id=T225_T224_Id')
            ->juntar('left join D024 on D024_Id=T013_D024_Id')
            ->juntar('left join D018 on D018_Id=D024_D018_Id')
            ->juntar('left join D006 on D006_Id=T014_D006_Id')
            ->juntar('left join C007 on C007_Id=T224_C007_Id_Vendedor_Interno')
            // grid.php:615. O fornecedor entra pela lista filha (T013_D024_Id = o do S.R.M.).
            ->onde('T013_C004_Id = ' . $contexto->empresa)
            ->agrupar('T013_Id')
            ->ordenar('T013_Id DESC')
            ->coluna('T013_Id', 'Id', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T013_Flag_Estoque_Finalizado', 'Recebido', array('estreita' => true))
            ->coluna('T013_Numero_Controle', 'Contr', array('estreita' => true))
            ->coluna('T013_Numero_Nota_Fiscal', 'N.F.', array('estreita' => true))
            ->coluna('group_concat(distinct T225_T224_Id) as OC', 'OC', array('estreita' => true))
            ->coluna('group_concat(distinct C007_Primeiro_Nome) as Comprador', 'Comprador')
            ->coluna('T013_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('T013_Data_Entrada', 'Entrada', array('estreita' => true))
            ->coluna('T013_Data_Entrada_Estoque', 'Estoque', array('estreita' => true))
            ->coluna('T013_Data_Financeiro', 'Financeiro', array('estreita' => true))
            ->coluna('D024_Id', 'Código', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Fornecedor', array('titulo' => true))
            ->coluna('D018_UF', 'UF', array('estreita' => true))
            // grid.php:575, como está: 1 NF, 2 ACP, 3 NF Consumidor, 4 NFe, o resto CF.
            ->coluna("if(T013_Tipo='1','NF',if(T013_Tipo='2','ACP',if(T013_Tipo='3','NF Consumidor',if(T013_Tipo='4','NFe','CF')))) as Tipo_Documento", 'Doc', array('estreita' => true))
            ->coluna("group_concat(distinct D006_Codigo_CFOP separator ',') as CFOP", 'CFOP', array('estreita' => true))
            ->coluna('T013_Valor_Total', 'Total', self::total())
            ->coluna('T013_Valor_Total_Produtos', 'Produtos', self::total())
            ->coluna('T013_Valor_ICMS_Substituicao', 'ICMS ST', self::total())
            ->coluna('T013_Valor_Frete', 'Frete', self::total())
            ->coluna('T013_Valor_Total_IPI', 'IPI', self::total())
            ->coluna('T013_Valor_Total_ICMS', 'ICMS', self::total())
            ->coluna('T013_Chave_Acesso_Nfe', 'Chave acesso')
            ->coluna('T013_Numero_Protocolo_Nfe', 'Protocolo NF-e')
            ->coluna('T013_Retorno_Nfe', 'Retorno SEFAZ')
            ->filtro('T013_Numero_Nota_Fiscal', 'N.F.')
            ->filtro('T013_Data_Emissao', 'Emissão', 'data')
            ->filtro('C007_Primeiro_Nome', 'Comprador')
            ->filtro('T013_Numero_Controle', 'Controle')
            ->filtro('D006_Descricao, D006_Tipo_CFOP, D006_Codigo_CFOP', 'CFOP')
            ->filtro('T013_Data_Entrada', 'Entrada', 'data')
            ->filtro('T013_Data_Entrada_Estoque', 'Estoque', 'data')
            ->filtro('T013_Data_Financeiro', 'Financeiro', 'data')
            ->filtro('T013_Numero_Protocolo_Nfe', 'Protocolo NF-e')
            ->filtro('T013_Chave_Acesso_Nfe', 'Chave NF-e')
            ->filtroEscolha('T013_Flag_Cancelada', 'NF cancelada', array('S' => 'Sim', 'N' => 'Não'), 'Todas')
            ->filtro('T224_Id', 'OC', 'numero')
            ->filtro('T013_Valor_ICMS_Substituicao', 'ICMS ST', 'numero')
            ->filtro('T013_Valor_Frete', 'Frete', 'numero')
            ->filtro('T013_Valor_Total_IPI', 'IPI', 'numero')
            ->filtro('T013_Valor_Total_ICMS', 'ICMS', 'numero')
            // O filtro obrigatório do legado (grid.php:561) não entra: o framework conta o fornecedor
            // da lista filha como filtro (framework/src/Tela.php:27).
            ->definicao();
    }

    /** Valor com duas casas que o rodapé soma (os $totais do legado). */
    private static function total(): array
    {
        return array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => '2', 'colunaTotal' => true);
    }
}
