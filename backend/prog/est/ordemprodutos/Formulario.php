<?php

namespace Fx\Prog\Est\Ordemprodutos;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Cotacaoprodutos\Formulario as DaCotacao;
use Fx\Prog\Est\Cotacoes\Formulario as CabecalhoDaCotacao;

/**
 * O produto da OC. O legado tem um formulário para incluir (est016form02, src/hardness3/prog/est/est016/form.php:441-689)
 * e outro para editar com os impostos (est016FormProdutosEditar, form.php:1201-1519); aqui é uma ficha só,
 * como na cotação. Os campos fx_ são de consulta, trazidos com o produto (atualizarCamposProdutos,
 * form_func-ajax.php:309-433), e não gravam.
 *
 * O preço digitado é o T225_Valor_Preco_Unitario, o que a totalização multiplica: o legado mostra o sem
 * desconto, que na edição não chega ao total (os gatilhos que sincronizam rodam com mysqli_query sem
 * conexão). Ficam de fora o desconto da inclusão (ticket 22, parte 4), o histórico do último preço, o
 * dólar da importação e o pré-cadastro de produto.
 */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        $simNao = array('S' => 'Sim', 'N' => 'Não');
        $consulta = array('readonly' => true, 'largura' => 2);
        return Construtor::de('T225', 'T225_Id')
            ->secao('Produto')
            ->busca('T225_D009_Id', 'Produto', 'est/produtosdacompra', array('largura' => 6, 'calcula' => true))
            ->texto('fx_Marca', 'Marca', array('readonly' => true, 'largura' => 3))
            ->escolhaDaBase('T225_D005_Id', 'NCM', 'D005', 'D005_Id', 'D005_Classificacao_Fiscal,D005_Flag_Aplicacao', "WHERE D005_Flag_Ativo = 'S' ORDER BY D005_Classificacao_Fiscal", true, array('largura' => 3))
            ->texto('T225_Descricao_Produto', 'Descrição', array('maximo' => 120, 'largura' => 8))
            ->texto('T225_Codigo_Substituto', 'Código forn.', array('maximo' => 120, 'largura' => 4))
            ->valor('T225_Quantidade', 'Quantidade', 3, array('largura' => 3))
            ->escolhaDaBase('T225_D037_Id', 'Unidade', 'D037', 'D037_Id', 'D037_Unidade', '', true, array('largura' => 2))
            ->valor('T225_Valor_Preco_Unitario', 'Preço unitário', 4, array('largura' => 3))
            ->escolha('T225_Flag_Origem_Produto', 'Origem', DaCotacao::ORIGENS, array('largura' => 4))
            ->escolha('T225_Flag_Destino_Produto', 'Destino', CabecalhoDaCotacao::DESTINOS, array('largura' => 4))
            ->texto('T225_Observacao_Entrega', 'Entrega dias', array('maximo' => 50, 'largura' => 2))
            ->data('T225A_Data_Entrega', 'Data entrega', array('largura' => 3))
            ->texto('T225_Observacao', 'Observação', array('maximo' => 120, 'largura' => 6))
            ->valor('fx_estoqueLiquido', 'Est. líq.', 2, $consulta)
            ->valor('fx_estoqueLoja', 'Est. loja', 2, $consulta)
            ->valor('fx_estoqueTotal', 'Est. total', 2, $consulta)
            ->valor('fx_ordemCompra', 'OC', 2, $consulta)
            ->valor('fx_estoqueFora', 'Est. fora', 2, $consulta)
            ->campo('T225_Codigo_Produto', 'hidden', 'Código produto')
            // A OC do item: a carga do produto lê o fornecedor dela; a gravação usa a da rota.
            ->campo('T225_T224_Id', 'hidden', 'Ordem de compra')
            ->secao('Compra')
            ->valor('T225_Valor_Custo_Unitario', 'Custo unitário', 4)
            ->valor('T225_IPV', 'IPV', 4)
            // form.php:1345-1347.
            ->escolhaDaBase('T225_D006_Id', 'CFOP', 'D006', 'D006_Id', 'D006_Codigo_CFOP,D006_Descricao', "WHERE D006_Flag_Inativo != 'S' AND D006_Flag_Departamento = 'COMERCIAL' ORDER BY D006_Codigo_CFOP", true, array('largura' => 6))
            ->escolhaDaBase('T225_D022_Id', 'Transportador', 'D022', 'D022_Id', 'D022_Nome_Empresa', '', true, array('largura' => 4))
            ->escolhaDaBase('T225_T208_Id', 'Rota', 'T208', 'T208_Id', 'T208_Rota', '', true)
            ->tempo('T225_Hora_Entrega', 'Hora entrega')
            ->secao('Impostos')
            ->grupo('IPI')
            ->valor('T225_Aliquota_IPI', 'IPI %')
            ->escolhaDaBase('T225_Situacao_Tributaria_IPI', 'Situação tributária IPI', 'D088', 'D088_Codigo_ST', 'D088_Codigo_ST,D088_Descricao', '', true, array('largura' => 6))
            ->grupo('ICMS')
            ->valor('T225_Aliquota_ICMS', 'Alíquota ICMS')
            ->valor('T225_Percentual_Reducao_ICMS', '% Redução')
            ->escolhaDaBase('T225_D059_Id', 'Situação tributária', 'D059', 'D059_Id', 'D059_Codigo_ST,D059_Descricao_Origem', '', true, array('largura' => 6))
            ->escolha('T225_Flag_ST', 'Substituição tributária', $simNao, array('value' => 'N'))
            ->valor('T225_ST_ICMS_Interno', 'ICMS interno')
            ->valor('T225_ST_ICMS_Interno_MVA', 'ICMS interno MVA')
            ->valor('T225_ICMS_Inter_Estadual', 'ICMS interestadual')
            ->valor('T225_ICMS_Inter_Estadual_MVA', 'ICMS interestadual MVA')
            ->valor('T225_ST_VA', 'MVA')
            ->grupo('PIS e COFINS')
            ->valor('T225_Aliquota_PIS', 'PIS %')
            ->escolha('T225_Flag_Isento_PIS', 'Isento PIS', $simNao, array('value' => 'N'))
            ->escolha('T225_Situacao_Tributaria_PIS', 'Situação tributária PIS', DaCotacao::ST_PIS_COFINS, array('largura' => 6))
            ->valor('T225_Aliquota_COFINS', 'COFINS %')
            ->escolha('T225_Flag_Isento_COFINS', 'Isento COFINS', $simNao, array('value' => 'N'))
            ->escolha('T225_Situacao_Tributaria_COFINS', 'Situação tributária COFINS', DaCotacao::ST_PIS_COFINS, array('largura' => 6))
            // configuracoes/T225.php:11-41.
            ->obrigatorio('T225_D009_Id', 'T225_Descricao_Produto', 'T225_Flag_Origem_Produto')
            ->existe('T225_D009_Id', 'D009_Id')
            ->existe('T225_D005_Id', 'D005_Id')
            ->validar('T225_Valor_Preco_Unitario', 'maiorQueZero')
            ->validar('T225_Quantidade', 'maiorQueZero')
            ->validar('T225_D037_Id', 'naoSelecionado')
            ->validar('T225_D006_Id', 'naoSelecionado')
            ->definicao();
    }
}
