<?php

namespace Fx\Prog\Est\Cotacaoprodutos;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * O produto da cotação. O legado tem um formulário para incluir (est015FormProdutos,
 * src/hardness3/prog/est/est015/form.php:823-893) e outro para editar com os impostos
 * (est015FormProdutosEditar, form.php:2205-2325); aqui é uma ficha só. Os campos fx_ são de
 * consulta, trazidos com o produto (atualizarCamposProdutos, form_func-ajax.php:91-250), e não gravam.
 * Ficam de fora o histórico do último preço de compra, o veículo e o pré-cadastro de produto.
 */
final class Formulario implements Parte
{
    private const ORIGENS = array(
        '' => '...',
        '0' => '0 - Nacional - exceto as indicadas nos códigos 3 a 5',
        '1' => '1 - Estrangeira - Importação direta, exceto a indicada no código 6',
        '2' => '2 - Estrangeira - Adquirida no mercado interno, exceto a indicada no código 7',
        '3' => '3 - Nacional - mercadoria ou bem com Conteúdo de Importação superior a 40%',
        '4' => '4 - Nacional - cuja produção tenha sido feita em conformidade com os processos produtivos básicos de que tratam as legislações citadas nos Ajustes',
        '5' => '5 - Nacional - mercadoria ou bem com Conteúdo de Importação inferior ou igual a 40%',
        '6' => '6 - Estrangeira - Importação direta, sem similar nacional, constante em lista da CAMEX',
        '7' => '7 - Estrangeira - Adquirida no mercado interno, sem similar nacional, constante em lista da CAMEX',
        '8' => '8 - Nacional - Mercadoria ou bem com Conteúdo de Importação superior a 70% (setenta por cento)',
    );

    private const ST_PIS_COFINS = array(
        '' => '...',
        '01' => 'Operação Tributável (base de cálculo = valor da operação alíquota normal (cumulativo/não cumulativo))',
        '02' => 'Operação Tributável (base de cálculo = valor a operação(alíquota diferenciada))',
        '03' => 'Operação Tributável (base de cálculo = quantidade Vendida x alíquota por unidade de produto)',
        '04' => 'Operação Tributável (tributação monofísica (alíquota zero))',
        '06' => 'Operação Tributável (alíquota zero)',
        '07' => 'Operação Isenta da Contribuição',
        '08' => 'Operação Sem Incidência da Contribuição',
        '09' => 'Operação com Suspensão da Contribuição',
        '99' => 'Outras Operações',
    );

    public function definicao(Contexto $contexto): Definicao
    {
        $simNao = array('S' => 'Sim', 'N' => 'Não');
        $consulta = array('readonly' => true, 'largura' => 2);
        return Construtor::de('T219', 'T219_Id')
            ->secao('Produto')
            ->busca('T219_D009_Id', 'Produto', 'est/produtosdacompra', array('largura' => 6, 'calcula' => true))
            ->texto('fx_Marca', 'Marca', array('readonly' => true, 'largura' => 3))
            ->escolhaDaBase('T219_D005_Id', 'NCM', 'D005', 'D005_Id', 'D005_Classificacao_Fiscal,D005_Flag_Aplicacao', "WHERE D005_Flag_Ativo = 'S' ORDER BY D005_Classificacao_Fiscal", true, array('largura' => 3))
            ->texto('T219_Descricao_Produto', 'Descrição', array('maximo' => 120, 'largura' => 8))
            ->texto('T219_Codigo_Substituto', 'Código forn.', array('maximo' => 120, 'largura' => 4))
            ->valor('T219_Quantidade', 'Quantidade', 3, array('largura' => 3))
            ->escolhaDaBase('T219_D037_Id', 'Unidade', 'D037', 'D037_Id', 'D037_Unidade', '', true, array('largura' => 2))
            ->valor('T219_Valor_Preco_Unitario', 'Preço unitário', 4, array('largura' => 3))
            ->escolha('T219_Flag_Origem_Produto', 'Origem', self::ORIGENS, array('largura' => 4))
            ->escolha('T219_Flag_Destino_Produto', 'Destino', \Fx\Prog\Est\Cotacoes\Formulario::DESTINOS, array('largura' => 4))
            ->texto('T219_Observacao_Entrega', 'Entrega dias', array('maximo' => 50, 'largura' => 2))
            ->texto('T219_Observacao', 'Observação', array('maximo' => 120, 'largura' => 6))
            ->valor('fx_estoqueLiquido', 'Est. líq.', 2, $consulta)
            ->valor('fx_estoqueLoja', 'Est. loja', 2, $consulta)
            ->valor('fx_estoqueTotal', 'Est. total', 2, $consulta)
            ->valor('fx_ordemCompra', 'OC', 2, $consulta)
            ->valor('fx_estoqueFora', 'Est. fora', 2, $consulta)
            ->campo('T219_Codigo_Produto', 'hidden', 'Código produto')
            // A cotação do item: a carga do produto lê o fornecedor dela; a gravação usa a da rota.
            ->campo('T219_T218_Id', 'hidden', 'Cotação')
            ->secao('Compra')
            ->valor('T219_Valor_Custo_Unitario', 'Custo unitário', 4)
            ->valor('T219_Valor_Preco_Original', 'Preço original', 4)
            ->texto('T219_Numero_Pedido_Compra', 'Número OC', array('maximo' => 120))
            ->texto('T219_Item_Pedido_Compra', 'Item OC', array('maximo' => 120))
            // form.php:2226-2228.
            ->escolhaDaBase('T219_D006_Id', 'CFOP', 'D006', 'D006_Id', 'D006_Codigo_CFOP,D006_Descricao', "WHERE D006_Flag_Inativo != 'S' AND D006_Flag_Departamento = 'COMERCIAL' ORDER BY D006_Codigo_CFOP", true, array('largura' => 6))
            ->secao('Impostos')
            ->grupo('IPI')
            ->valor('T219_Aliquota_IPI', 'IPI %')
            ->escolhaDaBase('T219_Situacao_Tributaria_IPI', 'Situação tributária IPI', 'D088', 'D088_Codigo_ST', 'D088_Codigo_ST,D088_Descricao', '', true, array('largura' => 6))
            ->grupo('ICMS')
            ->valor('T219_Aliquota_ICMS', 'Alíquota ICMS')
            ->valor('T219_Percentual_Reducao_ICMS', '% Redução')
            ->valor('T219_Percentual_Reducao_ICMS_ST', '% Redução ST')
            ->escolhaDaBase('T219_D059_Id', 'Situação tributária', 'D059', 'D059_Id', 'D059_Codigo_ST,D059_Descricao_Origem', '', true, array('largura' => 6))
            ->escolha('T219_Flag_ST', 'Substituição tributária', $simNao, array('value' => 'N'))
            ->valor('T219_ST_ICMS_Interno', 'ICMS interno')
            ->valor('T219_ST_ICMS_Interno_MVA', 'ICMS interno MVA')
            ->valor('T219_ICMS_Inter_Estadual', 'ICMS interestadual')
            ->valor('T219_ICMS_Inter_Estadual_MVA', 'ICMS interestadual MVA')
            ->valor('T219_ST_VA', 'MVA')
            ->grupo('PIS e COFINS')
            ->valor('T219_Aliquota_PIS', 'PIS %')
            ->escolha('T219_Flag_Isento_PIS', 'Isento PIS', $simNao, array('value' => 'N'))
            ->escolha('T219_Situacao_Tributaria_PIS', 'Situação tributária PIS', self::ST_PIS_COFINS, array('largura' => 6))
            ->valor('T219_Aliquota_COFINS', 'COFINS %')
            ->escolha('T219_Flag_Isento_COFINS', 'Isento COFINS', $simNao, array('value' => 'N'))
            ->escolha('T219_Situacao_Tributaria_COFINS', 'Situação tributária COFINS', self::ST_PIS_COFINS, array('largura' => 6))
            // configuracoes/T219.php:9-41.
            ->obrigatorio('T219_D009_Id', 'T219_Descricao_Produto')
            ->existe('T219_D009_Id', 'D009_Id')
            ->existe('T219_D005_Id', 'D005_Id')
            ->validar('T219_Quantidade', 'maiorQueZero')
            ->validar('T219_D037_Id', 'naoSelecionado')
            ->definicao();
    }
}
