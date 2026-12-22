<?php

namespace Fx\Prog\Fis\Ncm;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** A regra da NCM na empresa (fis003FormNCMAlterar, form.php:228-390). A lista edita parte destes campos na célula. */
final class Formulario implements Parte
{
    /** As situações de PIS e de COFINS (form.php:304-341 e 349-386), as mesmas nas duas. */
    private const CST = array(
        '' => '',
        '01' => '01 - Operação Tributável com Alíquota Básica',
        '02' => '02 - Operação Tributável com Alíquota Diferenciada',
        '03' => '03 - Operação Tributável com Alíquota por Unidade de Medida de Produto',
        '04' => '04 - Operação Tributável Monofásica - Revenda a Alíquota Zero',
        '05' => '05 - Operação Tributável por Substituição Tributária',
        '06' => '06 - Operação Tributável a Alíquota Zero',
        '07' => '07 - Operação Isenta da Contribuição',
        '08' => '08 - Operação sem Incidência da Contribuição',
        '09' => '09 - Operação com Suspensão da Contribuição',
        '49' => '49 - Outras Operações de Saída',
        '50' => '50 - Operação com Direito a Crédito - Vinculada Exclusivamente a Receita Tributada no Mercado Interno',
        '51' => '51 - Operação com Direito a Crédito – Vinculada Exclusivamente a Receita Não Tributada no Mercado Interno',
        '52' => '52 - Operação com Direito a Crédito - Vinculada Exclusivamente a Receita de Exportação',
        '53' => '53 - Operação com Direito a Crédito - Vinculada a Receitas Tributadas e Não-Tributadas no Mercado Interno',
        '54' => '54 - Operação com Direito a Crédito - Vinculada a Receitas Tributadas no Mercado Interno e de Exportação',
        '55' => '55 - Operação com Direito a Crédito - Vinculada a Receitas Não-Tributadas no Mercado Interno e de Exportação',
        '56' => '56 - Operação com Direito a Crédito - Vinculada a Receitas Tributadas e Não-Tributadas no Mercado Interno, e de Exportação',
        '60' => '60 - Crédito Presumido - Operação de Aquisição Vinculada Exclusivamente a Receita Tributada no Mercado Interno',
        '61' => '61 - Crédito Presumido - Operação de Aquisição Vinculada Exclusivamente a Receita Não-Tributada no Mercado Interno',
        '62' => '62 - Crédito Presumido - Operação de Aquisição Vinculada Exclusivamente a Receita de Exportação',
        '63' => '63 - Crédito Presumido - Operação de Aquisição Vinculada a Receitas Tributadas e Não-Tributadas no Mercado Interno',
        '64' => '64 - Crédito Presumido - Operação de Aquisição Vinculada a Receitas Tributadas no Mercado Interno e de Exportação',
        '65' => '65 - Crédito Presumido - Operação de Aquisição Vinculada a Receitas Não-Tributadas no Mercado Interno e de Exportação',
        '66' => '66 - Crédito Presumido - Operação de Aquisição Vinculada a Receitas Tributadas e Não-Tributadas no Mercado Interno, e de Exportação',
        '67' => '67 - Crédito Presumido - Outras Operações',
        '70' => '70 - Operação de Aquisição sem Direito a Crédito',
        '71' => '71 - Operação de Aquisição com Isenção',
        '72' => '72 - Operação de Aquisição com Suspensão',
        '73' => '73 - Operação de Aquisição a Alíquota Zero',
        '74' => '74 - Operação de Aquisição sem Incidência da Contribuição',
        '75' => '75 - Operação de Aquisição por Substituição Tributária',
        '98' => '98 - Outras Operações de Entrada',
        '99' => '99 - Outras Operações',
    );

    public function definicao(Contexto $contexto): Definicao
    {
        $simNao = array('' => '', 'S' => 'Sim', 'N' => 'Não');
        return Construtor::de('D149', 'D149_Id')
            ->secao('Geral')
            ->texto('D149_Codigo_CEST', 'CEST', array('length' => array(10, 10)))
            ->escolha('D149_Flag_ST', 'Possui ST?', $simNao)
            ->valor('D149_Valor_VA', 'Margem valor agregado')
            ->valor('D149_Aliquota_IPI', 'IPI')
            ->valor('D149_Aliquota_PIS', 'PIS')
            ->valor('D149_Aliquota_COFINS', 'COFINS')
            ->valor('D149_Aliquota_IRPJ', 'IRPJ')
            ->valor('D149_Aliquota_CSLL', 'CSLL')
            ->valor('D149_Aliquota_ICMS_Interno_Compra', 'ICMS interno compra')
            ->valor('D149_Percentual_Trib_Transparencia', 'Percentual tributos (Lei transp.)')
            ->escolha('D149_Indicador_Escala', 'Indicador de escala', array('' => '', 'S' => 'Relevante', 'N' => 'Não Relevante'))
            ->areaDeTexto('D149_Observacao', 'Observação')
            // Aliquotas.php (domínio fiscal): vazio usa a situação da CFOP.
            ->grupo('Situação tributária do IPI de venda (vazio usa a da CFOP)')
            ->escolhaDaBase('D149_D088_Id', 'Situação', 'D088', 'D088_Id', 'D088_Codigo_ST,D088_Descricao', 'order by D088_Codigo_ST,D088_Descricao', true)
            ->secao('PIS e COFINS')
            ->escolha('D149_Flag_Isento_PIS', 'Isento PIS', $simNao)
            ->escolha('D149_Situacao_Tributaria_PIS', 'Situação tributária PIS', self::CST)
            ->escolha('D149_Flag_Isento_COFINS', 'Isento COFINS', $simNao)
            ->escolha('D149_Situacao_Tributaria_COFINS', 'Situação tributária COFINS', self::CST)
            ->secao('Importação')
            ->valor('D149_Imposto_Importacao', 'II importação')
            ->valor('D149_Importacao_IPI', 'IPI importação')
            ->valor('D149_Importacao_PIS', 'PIS importação')
            ->valor('D149_Importacao_COFINS', 'COFINS importação')
            ->secao('Exceções por UF')
            ->areaDeTexto('D149_Regras_MVA', 'Exceções ICM/IPI/MVA vendas')
            ->areaDeTexto('D149_Regras_MVA_Compra', 'Exceções ICM/IPI/MVA compras')
            ->areaDeTexto('D149_UF_ST', 'UF ST venda')
            ->areaDeTexto('D149_UF_ST_Compras', 'UF ST compra')
            // src/hardness3/configuracoes/D149.php:9: restricaoIncluirUpdate de D149_Flag_ST.
            ->validar('D149_Flag_ST', 'naoSelecionado')
            ->definicao();
    }
}
