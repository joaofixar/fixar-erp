<?php

namespace Fx\Prog\Imp\Diprodutos;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Cotacoes\Grade as DasCotacoes;

/**
 * Os itens da D.I. (imp003GridProduto, src/hardness3/prog/imp/imp003/grid.php:424-620). A D.I. vem da ficha. Ficam
 * de fora a foto, as colunas escondidas e as que abrem outra janela.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        $grade = Construtor::de('T055')
            ->juntar('JOIN T075 ON T075_Id = T055_T075_Id')
            ->juntar('LEFT JOIN T055A ON T055A_T055_Id = T055_Id')
            ->juntar('LEFT JOIN D009 ON D009_Id = T055_D009_Id')
            ->juntar('LEFT JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('LEFT JOIN D082 ON D082_Id = D049_D082_Id')
            ->juntar('LEFT JOIN D005 ON D005_Id = T055_D005_Id')
            ->juntar('LEFT JOIN T066 ON T066_Id = T055_T066_Id')
            ->juntar('LEFT JOIN D004 ON D004_Id = T066_D004_Id')
            ->juntar('LEFT JOIN T270 ON T270_Id = T055_T270_Id')
            ->onde('T075_C004_Id = ' . $contexto->empresa)
            ->ordenar('T055_Id')
            ->coluna('T055_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T055_Valor_Adicao', 'Adição', array('estreita' => true))
            ->coluna('T055_Adicao_Item', 'Item', array('estreita' => true))
            ->coluna('T270_Numero_LI', 'L.I.', array('estreita' => true))
            ->coluna('(SELECT T296_T295_Id FROM T296 WHERE T296_Id = T055_T296_Id) as PO', 'PO', array('estreita' => true))
            ->coluna('(SELECT T294_T293_Id FROM T296 JOIN T294 ON T294_Id = T296_T294_Id WHERE T296_Id = T055_T296_Id) as Quotation', 'Quotation', array('estreita' => true))
            ->coluna('T055_Codigo_Produto', 'Código', array('estreita' => true))
            ->coluna('T055_Descricao_Produto', 'Descrição', array('titulo' => true))
            // O item sem produto impede a nota; no Hardness sai em vermelho (coloreLinhaProdutos).
            ->coluna("IF(IFNULL(T055_D009_Id, 0) > 0, 'ASSOCIADO', 'SEM PRODUTO') as SituacaoProduto", 'Produto', array('estreita' => true, 'tons' => array('associado' => 'neutro', 'sem produto' => 'perigo')))
            ->coluna("CASE WHEN EXISTS (SELECT 1 FROM T310 WHERE T310_T055_Id = T055_Id) THEN 'VINCULADO' WHEN T055A_Flag_Item_Importado_XML = 'S' THEN 'DO XML' ELSE '' END as SituacaoXml", 'XML', array('estreita' => true))
            ->coluna('D082_Marca', 'Marca')
            ->coluna('D005_Classificacao_Fiscal', 'NCM', array('estreita' => true))
            ->coluna('T055_Peso_Kg_Liquido_Unitario', 'Peso Kg unit', DasCotacoes::valor(6))
            ->coluna('T055_Quantidade', 'Quantidade', DasCotacoes::total(3))
            ->coluna('T055_Valor_Custo_Unitario', 'Unitário ME', DasCotacoes::valor(7))
            ->coluna('T055_Valor_Total_Custo', 'Total ME', DasCotacoes::total())
            ->coluna('T055_Valor_Preco_Unitario_Nota_Fiscal', 'NFe unit R$', DasCotacoes::valor(4))
            ->coluna('T055_Valor_Custo_Final_Unitario', 'Custo unit R$', DasCotacoes::valor(4))
            ->coluna('D004_Local', 'Local')
            ->coluna('T055A_Data_Validade', 'Validade', array('estreita' => true));
        foreach (array(
            'T055_Valor_Total_Frete' => 'Frete R$', 'T055_Valor_Total_Seguro' => 'Seguro R$', 'T055_Valor_Total_Siscomex' => 'Siscomex R$', 'T055_Valor_Total_THC' => 'THC R$',
            'T055_Valor_Total_AFRMM' => 'AFRMM R$', 'T055_Valor_Total_Despesas' => 'Outras R$', 'T055_Valor_Total_Despesas_Aduaneira' => 'Aduaneiras R$',
            'T055_Valor_Total_Despesas_Acessorias_Nota_Fiscal' => 'Acessórias R$', 'T055_Valor_Imposto_Importacao' => 'II R$', 'T055_Valor_IPI' => 'IPI R$',
            'T055_Valor_PIS' => 'PIS R$', 'T055_Valor_COFINS' => 'COFINS R$', 'T055_Valor_ICMS' => 'ICMS R$', 'T055_Valor_ICMS_Presumido' => 'ICMS pres. R$',
            'T055_Valor_ICMS_Pagar' => 'ICMS pagar R$', 'T055_Valor_Base_Imposto_Importacao' => 'Base II R$', 'T055_Valor_Base_IPI' => 'Base IPI R$',
            'T055_Valor_Base_PIS' => 'Base PIS R$', 'T055_Valor_Base_COFINS' => 'Base COFINS R$', 'T055_Valor_Base_ICMS_Normal' => 'Base ICMS normal R$',
            'T055_Valor_Base_ICMS_Presumido' => 'Base ICMS presumido R$',
        ) as $coluna => $titulo) {
            $grade->coluna($coluna, $titulo, DasCotacoes::total(4));
        }
        foreach (array(
            'T055_Aliquota_Imposto_Importacao' => '%II', 'T055_Aliquota_IPI' => '%IPI', 'T055_Aliquota_PIS' => '%PIS', 'T055_Aliquota_COFINS' => '%COFINS',
            'T055_Aliquota_ICMS' => '%ICMS', 'T055_Aliquota_ICMS_Presumido' => '%ICMS presumido', 'T055_Percentual_Acrescimo_Impostos' => '%Acréscimo',
        ) as $coluna => $titulo) {
            $grade->coluna($coluna, $titulo, DasCotacoes::valor());
        }
        return $grade
            // grid_func-callback.php:50-62.
            ->coluna("CASE T055_Flag_Calculo_Manual WHEN 'I' THEN 'DUIMP' WHEN 'S' THEN 'MANUAL' ELSE 'NORMAL' END as TipoCalculo", 'Tipo cálculo', array('estreita' => true))
            ->coluna('T055_Flag_Frete', 'Frete', array('estreita' => true))
            ->coluna('T055_Flag_Produto_Divergencia', 'Divergência', array('estreita' => true))
            ->coluna('T055A_Observacao_Divergencia', 'Obs. divergência')
            ->coluna('T055_Valor_Total_Nota_Fiscal', 'Total NFe', DasCotacoes::total())
            ->coluna('T055A_Flag_Credita_Estoque', 'Credita estoque', array('estreita' => true))
            ->definicao();
    }
}
