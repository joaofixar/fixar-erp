<?php

namespace Fx\Prog\Fis\Ncm;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Literal;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        // fis003/grid.php:6-185. A NCM, a EX e a descrição são da D005, de todas as empresas: não se editam aqui.
        $edita = array('colunaEditar' => true, 'colunaEditarTodos' => true);
        $aliquota = $edita + array('colunaCasasDecimais' => 2);
        $simNao = array('S' => 'Sim', 'N' => 'Não');
        return Construtor::de('D149')
            ->juntar('LEFT JOIN D005 ON D005_Id = D149_D005_Id')
            ->onde('D149_C004_Id = ' . Literal::texto((string) $contexto->empresa))
            ->onde("D005_Flag_Ativo != 'N'")
            ->ordenar('D005_Classificacao_Fiscal')
            ->coluna('D149_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D005_Classificacao_Fiscal', 'NCM')
            ->coluna('D005_Flag_Aplicacao', 'EX', array('estreita' => true))
            ->coluna('D149_Codigo_CEST', 'CEST', $edita)
            ->coluna('D149_Aliquota_IPI', '%IPI', $aliquota)
            ->coluna('D149_Aliquota_PIS', '%PIS', $aliquota)
            ->coluna('D149_Aliquota_COFINS', '%COFINS', $aliquota)
            ->coluna('D149_Valor_VA', 'MVA', $aliquota)
            ->coluna('D149_Flag_ST', 'ST?', $edita)
            ->coluna('D149_Aliquota_IRPJ', '%IRPJ', $aliquota)
            ->coluna('D149_Aliquota_CSLL', '%CSLL', $aliquota)
            ->coluna('D149_Percentual_Trib_Transparencia', '% Aprox. Trib.', $aliquota)
            ->coluna('D149_Imposto_Importacao', '%II', $aliquota)
            ->coluna('D149_Importacao_IPI', '%IPI Imp', $aliquota)
            ->coluna('D149_Importacao_PIS', '%PIS Imp', $aliquota)
            ->coluna('D149_Importacao_COFINS', '%COFINS Imp', $aliquota)
            ->coluna('D005_Observacao', 'Descrição')
            ->coluna('D149_Observacao', 'Observação', $edita)
            ->coluna('D149_Regras_MVA', 'Exceções venda', $edita)
            ->coluna('D149_Regras_MVA_Compra', 'Exceções compra', $edita)
            ->coluna('D149_UF_ST', 'UF ST Venda', $edita)
            ->coluna('D149_UF_ST_Compras', 'UF ST Compra', $edita)
            ->coluna('D149_Indicador_Escala', 'Ind. de Escala', $edita)
            ->filtro('D005_Classificacao_Fiscal', 'NCM', rapida: true)
            ->filtro('D005_Flag_Aplicacao', 'EX')
            ->filtro('D005_Observacao', 'Descrição', rapida: true)
            ->filtro('D149_Observacao', 'Observação')
            ->filtro('D149_Aliquota_IPI', 'IPI', 'numero')
            ->filtro('D149_Aliquota_PIS', 'PIS', 'numero')
            ->filtro('D149_Aliquota_COFINS', 'COFINS', 'numero')
            ->filtro('D149_Valor_VA', 'MVA', 'numero')
            ->filtro('D149_Regras_MVA', 'Ex.Venda')
            ->filtro('D149_Regras_MVA_Compra', 'Ex.Compra')
            ->filtro('D149_UF_ST', 'UF ST Ven')
            ->filtro('D149_UF_ST_Compras', 'UF ST Com')
            ->filtroEscolha('D005_Flag_Ativo', 'Ativo', $simNao)
            ->filtro('D149_Percentual_Trib_Transparencia', '% Aprox. Trib.', 'numero')
            ->filtro('D149_Codigo_CEST', 'CEST')
            ->filtroEscolha('D149_Flag_ST', 'ST', $simNao)
            ->definicao();
    }
}
