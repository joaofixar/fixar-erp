<?php

namespace Fx\Prog\Cad\Produtos;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        // A marca (D049) e o preço da empresa atual (D009) gravam pela ficha (ADR 0026), como o
        // CAD002::atualizarMarca: em todas as marcas do produto e em todas as D009 dele na empresa.
        return Construtor::de('D001', 'D001_Id')
            ->ligada('D049', 'D049_D001_Id = {chave}')
            ->ligada('D009', 'D009_D049_Id = D049_Id AND D009_C004_Id = {empresa}')
            ->secao('Cadastro')
            ->grupo('Identificação')
            ->texto('D001_Codigo_Produto', 'Código Produto', array('length' => array(30, 20)))
            ->escolha('D001_Flag_Pre_Cadastro', 'Pré-cadastro', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'S'))
            ->texto('D001_Descricao_Produto', 'Descrição', array('length' => array(64, 120), 'largura' => 8))
            ->texto('D001_Descricao_Ingles', 'Descrição Inglês', array('length' => array(64, 60), 'largura' => 6))
            ->texto('D001_Codigo_Barras', 'EAN', array('length' => array(13, 13)))
            ->escolhaDaBase('D001_C008_Id', 'Tipo', 'C008', 'C008_Id', 'C008_Tipo', 'order by C008_Id', true)
            ->escolha('D009A_Flag_Pertence_Empresa', 'Pertence à empresa', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->escolhaDaBase('D001_D003_Id', 'Linha', 'D003', 'D003_Id', 'D003_Nome_Linha', 'order by D003_Nome_Linha', true)
            ->escolhaDaBase('D001_D060_Id', 'Grupo', 'D060', 'D060_Id', 'D060_Descricao_Grupo', ' order by D060_Descricao_Grupo ', true)
            ->escolhaDaBase('D001_D002_Id', 'Sub-Grupo', 'D002', 'D002_Id', 'D002_Descricao_Produto, D002_Codigo_Padrao', ' order by D002_Descricao_Produto', true)
            ->escolhaDaBase('D001_D037_Id', 'Unidades', 'D037', 'D037_Id', 'D037_Descricao_Unidade', 'order by D037_Unidade', true)
            ->escolhaDaBase('D001_D005_Id', 'NCM', 'D149', 'D005_Id', 'D005_Classificacao_Fiscal, D005_Flag_Aplicacao, LEFT(D005_Observacao[[virgula]] 60) AS descricaoCurta, D149_Aliquota_IPI', "LEFT JOIN D005 ON D149_D005_Id=D005_Id AND D149_C004_Id='" . $contexto->empresa . "' WHERE D005_Flag_Ativo='S' ORDER BY D005_Classificacao_Fiscal, D005_Observacao", true)
            ->escolha('D001_Flag_Tipo_Item', 'Categoria', array('00' => '00-Mercadoria para Revenda', '01' => '01-Matéria-Prima', '02' => '02-Embalagem', '03' => '03-Produto em Processo', '04' => '04-Produto Acabado', '05' => '05-Subproduto', '06' => '06-Produto Intermediário', '07' => '07-Material de Uso e Consumo', '08' => '08-Ativo Imobilizado', '09' => '09-Serviços', 10 => '10-Outros insumos', 99 => '99-Outras'), array('value' => '00', 'largura' => 8))
            ->escolha('D001_Flag_Ativo', 'Item ativo', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'S'))
            ->escolha('D001_Flag_Etiqueta_Pedido', 'Etiqueta pedido', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'S'))
            ->grupo('Medidas')
            ->valor('D001_Peso_Unitario_Kg', 'Peso Unitário Liquido Kg', 3, array('value' => '0,000', 'length' => array(20, 30)))
            ->valor('D001_Peso_Unitario_Bruto', 'Peso Unitário Bruto Kg', 3, array('value' => '0,000', 'length' => array(20, 30)))
            ->valor('D001_Qte_Embalagem', 'Qtd embalagem venda', 3, array('value' => '0,000', 'length' => array(15, 30)))
            ->valor('D001_Cubagem_Unitaria', 'Cubagem', 6, array('value' => '0,000000', 'length' => array(20, 30)))
            ->texto('D001_Codigo_Barras_Tributavel', 'EAN Tributável', array('length' => array(13, 13)))
            ->valor('D001_Quantidade_Tributavel', 'Quantidade Tributável ??', 3, array('value' => '0,000', 'length' => array(20, 30)))
            ->grupo('Marca')
            ->campo('D049_Id', 'hidden', '')
            ->escolhaDaBase('D049_D082_Id', 'Marca', 'D082', 'D082_Id', 'D082_Marca', 'order by D082_Marca', true)
            ->escolha('D049_Flag_Tipo', 'Tipo', array('' => '', 'CP' => 'COMPRADO', 'PD' => 'PRODUZIDO', 'MT' => 'MONTADO', 'MD' => 'MODIFICADO', 'IN' => 'INDUSTRIALIZAÇÃO'), array('value' => 'CP'))
            ->escolha('D049_Origem_Mercadoria', 'Origem mecadoria', array('' => '', 0 => '0 - Nacional - exceto as indicadas nos códigos 3 a 5', 1 => '1 - Estrangeira - Importação direta, exceto a indicada no código 6', 2 => '2 - Estrangeira - Adquirida no mercado interno, exceto a indicada no código 7', 3 => '3 - Nacional - mercadoria ou bem com Conteúdo de Importação superior a 40%', 4 => '4 - Nacional - cuja produção tenha sido feita em conformidade com os processos produtivos básicos de que tratam as legislações citadas nos Ajustes', 5 => '5 - Nacional - mercadoria ou bem com Conteúdo de Importação inferior ou igual a 40%', 6 => '6 - Estrangeira - Importação direta, sem similar nacional, constante em lista da CAMEX', 7 => '7 - Estrangeira - Adquirida no mercado interno, sem similar nacional, constante em lista da CAMEX', 8 => '8 - Nacional - Mercadoria ou bem com Conteúdo de Importação superior a 70% (setenta por cento)'), array('largura' => 12))
            // Fica de fora D049_D024_Id, do tipo pesquisa.
            ->data('D049_Data_Cadastro', 'Data Cadastro', array('length' => array(10, 15)))
            ->escolha('D049_Flag_Nao_Comprar', 'Comprar', array('N' => 'Sim', 'S' => 'Não'), array('value' => 'N'))
            ->valor('D049_Quantidade_Embalagem_Compra', 'Qtd embalagem compra', 2, array('length' => array(10, 15)))
            ->grupo('Outros')
            // prog/cad/cad002/form.php:1059-1076, na D001A.
            ->escolha('D001A_Flag_Validade', 'Tem validade', array('N' => 'Não', 'S' => 'Sim'), array('value' => 'N'))
            ->escolha('D001A_Flag_Produto_Emite_Certificado', 'Envia Certificado', array('N' => 'Não', 'S' => 'Sim'), array('value' => 'N'))
            ->texto('D001A_Codigo_IMPA', 'Código IMPA', array('length' => array(20, 20)))
            ->escolhaDaBase('D001A_D187_Id', 'Tipo Produto', 'D187', 'D187_Id', 'D187_Codigo, D187_Descricao', 'order by D187_Codigo', true)
            ->grupo('Textos')
            ->areaDeTexto('D001_Especificacoes', 'Especificações', array('length' => array(3, 61)))
            ->areaDeTexto('D001_Observacao_Compra', 'Observação Venda', array('length' => array(3, 61)))
            ->secao('Preço')
            ->grupo('Custos')
            ->data('D009_Data_Ultima_Entrada', 'Data entrada', array('length' => array(10, 15)))
            ->data('D009_Data_Atualizacao_Custo_Fornecedor', 'Data alt. tabela', array('length' => array(10, 15)))
            ->valor('D009_Valor_Custo_Unitario', 'Custo x ICF', 2, array('value' => '0,00', 'length' => array(10, 15)))
            ->valor('D009_Valor_Custo_Medio_Unitario', 'Custo médio', 2, array('value' => '0,00', 'length' => array(10, 15)))
            ->valor('D009_Valor_Custo_Ultima_Compra', 'Custo compra', 2, array('value' => '0,00', 'length' => array(10, 15)))
            ->valor('D009_Valor_Custo_Tabela', 'Custo tabela', 2, array('value' => '0,00', 'length' => array(10, 15)))
            ->campo('D009_Valor_Custo_Importado', 'hidden', 'Custo ME', array('value' => '0,00', 'length' => array(10, 15)))
            ->grupo('Tabelas')
            ->valor('D009_Preco_Loja', 'Preço Loja', 2, array('value' => '0,00', 'length' => array(10, 15)))
            ->valor('D009_Preco_Loja_Real', 'Preço Loja Real', 2, array('value' => '0,00', 'length' => array(10, 15)))
            ->valor('D009_Preco_1', 'Preço 1', 2, array('length' => array(10, 15)))
            ->valor('D009_Preco_2', 'Preço 2', 2, array('length' => array(10, 15)))
            ->valor('D009_Preco_3', 'Preço 3', 2, array('length' => array(10, 15)))
            ->valor('D009_Preco_4', 'Preço 4', 2, array('length' => array(10, 15)))
            ->valor('D009A_Preco_5', 'Preço 5', 2, array('length' => array(10, 15)))
            ->valor('D009_ICF_1', 'ICF 1', 2, array('length' => array(10, 15)))
            ->valor('D009_IPV_1', 'IPV 1', 4, array('length' => array(10, 15)))
            ->valor('D009_IPV_2', 'IPV 2', 4, array('length' => array(10, 15)))
            ->valor('D009_IPV_3', 'IPV 3', 4, array('length' => array(10, 15)))
            ->valor('D009_IPV_4', 'IPV 4', 4, array('length' => array(10, 15)))
            ->valor('D009A_IPV_5', 'IPV 5', 4, array('length' => array(10, 15)))
            ->valor('D009_IPT_1', '', 4, array('length' => array(10, 15)))
            ->valor('D009_IPT_2', '', 4, array('length' => array(10, 15)))
            ->valor('D009_IPT_3', '', 4, array('length' => array(10, 15)))
            ->valor('D009_IPT_4', '', 4, array('length' => array(10, 15)))
            ->valor('D009A_IPT_5', '', 4, array('length' => array(10, 15)))
            ->valor('D009_Valor_Preco_Tabela', 'Custo manual', 2, array('value' => '0,00', 'length' => array(10, 15)))
            ->data('D009_Data_Atualizacao_Preco_Tabela', 'Data alt. custo', array('length' => array(10, 15)))
            ->secao('Estoque')
            ->grupo('Movimento')
            ->data('D009_Data_Ultima_Venda', 'Última venda', array('length' => array(10, 15)))
            ->valor('D009_Quantidade_Estoque_Liquido', 'Estoque Liquido', 2, array('value' => '0,00', 'length' => array(10, 15)))
            ->valor('D009_Quantidade_Estoque_Loja', 'Loja', 2, array('value' => '0,00', 'length' => array(10, 15)))
            ->valor('D009_Quantidade_Estoque_Fora', 'Fora', 2, array('value' => '0,00', 'length' => array(10, 15)))
            ->valor('D009_Quantidade_Estoque_Similar', 'Similares', 2, array('value' => '0,00', 'length' => array(10, 15)))
            ->valor('D009_Quantidade_Estoque', 'Estoque', 2, array('value' => '0,00', 'length' => array(10, 15)))
            ->valor('D009_Quantidade_OC', 'OC', 2)
            ->valor('Pedido', 'Pedidos', 2, array('value' => '0', 'length' => array(10, 15)))
            // Fica de fora Separado, do tipo texto.
            // Fica de fora infoCustoVendaProduto, do tipo titulo.
            ->campo('T139_Id', 'hidden', '')
            ->campo('C007_Id', 'hidden', '')
            ->campo('file', 'hidden', '')
            ->campo('divId', 'hidden', '', array('value' => 'fx-div'))
            // O que a D001.php exige sempre (5-16, 22-24, 43-45, 57-62). Tipo e sub-itens não estão nesta ficha.
            ->obrigatorio(
                'D001_Codigo_Produto',
                'D001_Descricao_Produto',
                'D001_C008_Id',
                'D001_D037_Id',
                'D001_Flag_Tipo_Item',
                'D001_Flag_Ativo',
                'D001_Flag_Pre_Cadastro',
            )
            // O que o CAD002::atualizarMarca não grava: custos, estoque e datas vêm de outras rotinas.
            ->somenteLeitura(
                'D049_Id',
                'D009_Data_Ultima_Entrada',
                'D009_Data_Atualizacao_Custo_Fornecedor',
                'D009_Valor_Custo_Unitario',
                'D009_Valor_Custo_Medio_Unitario',
                'D009_Valor_Custo_Ultima_Compra',
                'D009_Valor_Custo_Tabela',
                'D009_Valor_Custo_Importado',
                'D009_Preco_Loja_Real',
                'D009_Data_Atualizacao_Preco_Tabela',
                'D009_Data_Ultima_Venda',
                'D009_Quantidade_Estoque_Liquido',
                'D009_Quantidade_Estoque_Loja',
                'D009_Quantidade_Estoque_Fora',
                'D009_Quantidade_Estoque_Similar',
                'D009_Quantidade_Estoque',
                'D009_Quantidade_OC',
                'Pedido',
            )
            ->definicao();
    }
}
