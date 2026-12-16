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
            // Um formulário só, em blocos com o rótulo ao lado (modelo F, ADR 0057), na ordem do cadastro
            // do legado (cad002 form2Comum): à esquerda o que identifica, à direita o que classifica.
            // Os quadros de estoque, custos e preço (só leitura) e o histórico vêm do inspetor da
            // tela (Inspecao); aqui fica só o que grava. Dos preços, só o 1: é o único que a Fixar usa.
            ->secao('Cadastro')
            ->grupo('Identificação')
            ->texto('D001_Codigo_Produto', 'Código', array('length' => array(30, 20)))
            ->texto('D001_Codigo_Barras', 'EAN', array('length' => array(13, 13)))
            ->texto('D001_Descricao_Produto', 'Descrição', array('length' => array(64, 120)))
            ->texto('D001_Codigo_Barras_Tributavel', 'EAN tributável', array('length' => array(13, 13)))
            ->texto('D001_Descricao_Ingles', 'Descrição inglês', array('length' => array(64, 60)))
            ->escolha('D001_Flag_Pre_Cadastro', 'Pré-cadastro', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'S'))
            ->campo('D049_Id', 'hidden', '')
            ->escolhaDaBase('D049_D082_Id', 'Marca', 'D082', 'D082_Id', 'D082_Marca', 'order by D082_Marca', true)
            ->escolha('D001_Flag_Ativo', 'Item ativo', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'S'))
            ->grupo('Classificação e fiscal')
            // Os rótulos do legado: Depto (C008), Setor (D003), Grupo (D060), Sub-grupo (D002).
            ->escolhaDaBase('D001_C008_Id', 'Depto', 'C008', 'C008_Id', 'C008_Tipo', 'order by C008_Id', true)
            ->escolha('D049_Flag_Tipo', 'Tipo', array('' => '', 'CP' => 'COMPRADO', 'PD' => 'PRODUZIDO', 'MT' => 'MONTADO', 'MD' => 'MODIFICADO', 'IN' => 'INDUSTRIALIZAÇÃO'), array('value' => 'CP'))
            ->escolhaDaBase('D001_D003_Id', 'Setor', 'D003', 'D003_Id', 'D003_Nome_Linha', 'order by D003_Nome_Linha', true)
            ->escolhaDaBase('D001_D037_Id', 'Unidade', 'D037', 'D037_Id', 'D037_Descricao_Unidade', 'order by D037_Unidade', true)
            ->escolhaDaBase('D001_D060_Id', 'Grupo', 'D060', 'D060_Id', 'D060_Descricao_Grupo', ' order by D060_Descricao_Grupo ', true)
            ->escolha('D001_Flag_Tipo_Item', 'Categoria', array('00' => '00-Mercadoria para Revenda', '01' => '01-Matéria-Prima', '02' => '02-Embalagem', '03' => '03-Produto em Processo', '04' => '04-Produto Acabado', '05' => '05-Subproduto', '06' => '06-Produto Intermediário', '07' => '07-Material de Uso e Consumo', '08' => '08-Ativo Imobilizado', '09' => '09-Serviços', 10 => '10-Outros insumos', 99 => '99-Outras'), array('value' => '00'))
            ->escolhaDaBase('D001_D002_Id', 'Sub-grupo', 'D002', 'D002_Id', 'D002_Descricao_Produto, D002_Codigo_Padrao', ' order by D002_Descricao_Produto', true)
            ->escolhaDaBase('D001_D005_Id', 'NCM', 'D149', 'D005_Id', 'D005_Classificacao_Fiscal, D005_Flag_Aplicacao, LEFT(D005_Observacao[[virgula]] 60) AS descricaoCurta, D149_Aliquota_IPI', "LEFT JOIN D005 ON D149_D005_Id=D005_Id AND D149_C004_Id='" . $contexto->empresa . "' WHERE D005_Flag_Ativo='S' ORDER BY D005_Classificacao_Fiscal, D005_Observacao", true)
            ->escolha('D049_Origem_Mercadoria', 'Origem', array('' => '', 0 => '0 - Nacional - exceto as indicadas nos códigos 3 a 5', 1 => '1 - Estrangeira - Importação direta, exceto a indicada no código 6', 2 => '2 - Estrangeira - Adquirida no mercado interno, exceto a indicada no código 7', 3 => '3 - Nacional - mercadoria ou bem com Conteúdo de Importação superior a 40%', 4 => '4 - Nacional - cuja produção tenha sido feita em conformidade com os processos produtivos básicos de que tratam as legislações citadas nos Ajustes', 5 => '5 - Nacional - mercadoria ou bem com Conteúdo de Importação inferior ou igual a 40%', 6 => '6 - Estrangeira - Importação direta, sem similar nacional, constante em lista da CAMEX', 7 => '7 - Estrangeira - Adquirida no mercado interno, sem similar nacional, constante em lista da CAMEX', 8 => '8 - Nacional - Mercadoria ou bem com Conteúdo de Importação superior a 70% (setenta por cento)'), array())
            ->escolha('D009A_Flag_Pertence_Empresa', 'Pertence à empresa', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->grupo('Preço de venda')
            ->valor('D009_Preco_1', 'Preço 1', 4, array('length' => array(10, 15)))
            ->valor('D009_IPV_1', 'Índice (IPV 1)', 6, array('length' => array(10, 15)))
            ->valor('D009_ICF_1', 'ICF', 4, array('length' => array(10, 15)))
            ->grupo('Embalagem e medidas')
            ->valor('D001_Peso_Unitario_Kg', 'Peso líquido kg', 3, array('value' => '0,000', 'length' => array(20, 30)))
            ->valor('D001_Qte_Embalagem', 'Embalagem venda', 3, array('value' => '0,000', 'length' => array(15, 30)))
            ->valor('D001_Peso_Unitario_Bruto', 'Peso bruto kg', 3, array('value' => '0,000', 'length' => array(20, 30)))
            ->valor('D049_Quantidade_Embalagem_Compra', 'Embalagem compra', 2, array('length' => array(10, 15)))
            ->valor('D001_Cubagem_Unitaria', 'Cubagem', 6, array('value' => '0,000000', 'length' => array(20, 30)))
            ->valor('D001_Quantidade_Tributavel', 'Qtde tributável', 3, array('value' => '0,000', 'length' => array(20, 30)))
            ->grupo('Compra e controle')
            ->escolha('D049_Flag_Nao_Comprar', 'Comprar', array('N' => 'Sim', 'S' => 'Não'), array('value' => 'N'))
            ->escolha('D001_Flag_Etiqueta_Pedido', 'Etiqueta pedido', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'S'))
            // prog/cad/cad002/form.php:1059-1076, na D001A.
            ->escolha('D001A_Flag_Validade', 'Tem validade', array('N' => 'Não', 'S' => 'Sim'), array('value' => 'N'))
            ->escolha('D001A_Flag_Produto_Emite_Certificado', 'Envia certificado', array('N' => 'Não', 'S' => 'Sim'), array('value' => 'N'))
            ->texto('D001A_Codigo_IMPA', 'Código IMPA', array('length' => array(20, 20)))
            ->escolhaDaBase('D001A_D187_Id', 'Tipo produto', 'D187', 'D187_Id', 'D187_Codigo, D187_Descricao', 'order by D187_Codigo', true)
            // Fica de fora D049_D024_Id (fornecedor), do tipo pesquisa.
            ->data('D049_Data_Cadastro', 'Data cadastro', array('length' => array(10, 15)))
            ->grupo('Textos')
            ->areaDeTexto('D001_Especificacoes', 'Especificações', array('length' => array(3, 61), 'largura' => 6))
            ->areaDeTexto('D001_Observacao_Compra', 'Observação venda', array('length' => array(3, 61), 'largura' => 6))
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
            ->somenteLeitura('D049_Id')
            ->definicao();
    }
}
