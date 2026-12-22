<?php

namespace Fx\Prog\Fis\Ncm;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** Os campos da regra que a lista edita na célula (fis003FormNCMAlterar, form.php:261-296). */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D149', 'D149_Id')
            ->texto('D149_Codigo_CEST', 'CEST', array('length' => array(10, 10)))
            ->escolha('D149_Flag_ST', 'Possui ST?', array('' => '...', 'S' => 'Sim', 'N' => 'Não'))
            ->valor('D149_Valor_VA', 'Margem valor agregado')
            ->valor('D149_Aliquota_IPI', 'IPI')
            ->valor('D149_Aliquota_PIS', 'PIS')
            ->valor('D149_Aliquota_COFINS', 'COFINS')
            ->valor('D149_Aliquota_IRPJ', 'IRPJ')
            ->valor('D149_Aliquota_CSLL', 'CSLL')
            ->valor('D149_Percentual_Trib_Transparencia', 'Percentual tributos (Lei transp.)')
            ->valor('D149_Imposto_Importacao', 'II importação')
            ->valor('D149_Importacao_IPI', 'IPI importação')
            ->valor('D149_Importacao_PIS', 'PIS importação')
            ->valor('D149_Importacao_COFINS', 'COFINS importação')
            ->escolha('D149_Indicador_Escala', 'Indicador de escala', array('' => '...', 'S' => 'Relevante', 'N' => 'Não Relevante'))
            ->areaDeTexto('D149_Regras_MVA', 'Exceções ICM/IPI/MVA vendas')
            ->areaDeTexto('D149_Regras_MVA_Compra', 'Exceções ICM/IPI/MVA compras')
            ->areaDeTexto('D149_UF_ST', 'UF ST venda')
            ->areaDeTexto('D149_UF_ST_Compras', 'UF ST compra')
            ->areaDeTexto('D149_Observacao', 'Observação')
            // src/hardness3/configuracoes/D149.php:9: restricaoIncluirUpdate de D149_Flag_ST.
            ->validar('D149_Flag_ST', 'naoSelecionado')
            ->definicao();
    }
}
