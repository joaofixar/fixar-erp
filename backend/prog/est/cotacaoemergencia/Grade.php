<?php

namespace Fx\Prog\Est\Cotacaoemergencia;

use Fx\Dominio\Comex\VinculoDaQuotation;
use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Comprasestoque\Grade as Estoque;

/**
 * Os itens de orçamento pendente que pedem compra e ainda não foram cotados nem viraram pedido
 * (est009GridCotacaoEmergencia, src/hardness3/prog/est/est009/grid.php:1096-1479). Ficam de fora a
 * foto, a coluna de fornecedores e o ícone de custo (callbacks) e a edição de embalagem e quantidade
 * mínima.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return self::montar($contexto, internacional: false)
            ->filtro('T004_Flag_Gerar_Cotacao', 'Cotar? (S/N)')
            ->definicao();
    }

    /** A internacional (est019GridCotacaoEmergencia, est019/grid.php:1059-1250): os importados que não estão em Quotation. */
    public static function internacional(Contexto $contexto): Definicao
    {
        return Estoque::importados(self::montar($contexto, internacional: true), $contexto)
            ->onde('T004_Id NOT IN (' . VinculoDaQuotation::ORCAMENTOS . ')')
            ->definicao();
    }

    private static function montar(Contexto $contexto, bool $internacional): Construtor
    {
        $grade = Construtor::de('T004')
            ->juntar('LEFT JOIN D009 on D009_Id=T004_D009_Id')
            ->juntar('LEFT JOIN D049 on D049_Id=D009_D049_Id')
            ->juntar('LEFT JOIN D001 on D001_Id=D049_D001_Id')
            ->juntar('LEFT JOIN D082 on D082_Id=D049_D082_Id')
            ->juntar('LEFT JOIN D037 on D037_Id=T004_D037_Id')
            ->juntar('LEFT JOIN D006 on D006_Id=T004_D006_Id')
            ->juntar('LEFT JOIN T006 on T006_T004_Id=T004_Id')
            ->juntar('LEFT JOIN T003 ON T003_Id=T004_T003_Id')
            ->juntar('LEFT JOIN D024 as Cliente ON Cliente.D024_Id=T003_D024_Id')
            ->juntar('LEFT JOIN C007 AS vendedor ON vendedor.C007_Id=T003_C007_Id_Vendedor_Interno')
            ->juntar('LEFT JOIN C007 AS comprador ON comprador.C007_Id=D009_C007_Id_Comprador')
            ->juntar('LEFT JOIN T241 ON T241_D001_Id=D001_Id')
            ->juntar('LEFT JOIN D024 as Fornecedor ON Fornecedor.D024_Id=T241_D024_Id')
            ->juntar('LEFT JOIN T004A ON T004_Id=T004A_T004_Id')
            // grid.php:1167-1175.
            ->onde('D009_C004_Id = ' . $contexto->empresa)
            ->onde("(T004_Flag_Comprar = 'S' OR T004A_Flag_Solicitar_Prazo_Compras = 'S')")
            ->onde('T006_Id IS NULL')
            ->onde("T003_Flag_Status_Orcamento = 'P'")
            ->onde("(D049_Flag_Tipo = 'CP' OR D049_Flag_Tipo IN ('PD', 'IN'))")
            ->onde("D006_Flag_Estoque = 'D'")
            ->agrupar('T004_Id')
            ->ordenar('T004_Id DESC')
            ->coluna('T004_Id', 'Item', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T003_Data_Emissao', 'Data', array('estreita' => true))
            ->coluna('substr(vendedor.C007_Primeiro_Nome,1,10) as Vendedor', 'Vendedor', array('estreita' => true))
            ->coluna('T004_Codigo_Produto', 'Código', array('estreita' => true))
            ->coluna('D001_Descricao_Produto', 'Descrição', array('titulo' => true))
            ->coluna('substr(D082_Marca,1,12) as Marca', 'Marca', array('estreita' => true))
            ->coluna('T004_Quantidade', 'Qtde', Estoque::numero(2))
            ->coluna('IF(T004_Quantidade>D009_Quantidade_Estoque_Liquido, T004_Quantidade-if(D009_Quantidade_Estoque_Liquido>0,D009_Quantidade_Estoque_Liquido,0), T004_Quantidade) as Falta', 'Falta', Estoque::numero(2));
        if (!$internacional) {
            $grade->juntar('LEFT JOIN T219 ON T219_T004_Id=T004_Id')
                ->onde('T219_Id IS NULL')
                ->coluna("IF(T004_Flag_Gerar_Cotacao = 'S', 'Sim', '') as Cotar", 'Cotar', array('estreita' => true));
        }
        return $grade
            ->coluna('D009_Quantidade_Estoque', 'Estq. físico', Estoque::numero(2))
            ->coluna('D009_Quantidade_Estoque_Liquido', 'Estq. líquido', Estoque::numero(2))
            ->coluna('D009_Quantidade_Estoque_Loja', 'Estq. loja', Estoque::numero(2))
            ->coluna('D009_Quantidade_OC', 'OC', Estoque::numero(2))
            ->coluna('D009_Quantidade_Estoque_Fora', 'Estq. fora', Estoque::numero(2))
            ->coluna('D009_Quantidade_Estoque_Tabela(D009_Id) as Estoque_Tabela', 'Estq. tabela', Estoque::numero(2))
            ->coluna('T004_Observacao_Compra', 'Observação')
            ->coluna('D049_Quantidade_Embalagem_Compra', 'Embalagem', Estoque::numero(2))
            ->coluna('D049_Quantidade_Minima_Compra', 'Qtde mín.', Estoque::numero(2))
            ->coluna('substr(comprador.C007_Primeiro_Nome,1,10) as Comprador', 'Comprador', array('estreita' => true))
            ->coluna('D037_Unidade', 'UN', array('estreita' => true))
            ->coluna('T004_Valor_Preco_Unitario', 'Preço', Estoque::numero(4))
            // O legado repete aqui o estoque líquido (grid.php:1139).
            ->coluna('D009_Quantidade_Estoque_Liquido as Estoque', 'Estoque', Estoque::numero(2))
            ->coluna('T003_Id', 'Orç.', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('substr(Cliente.D024_Nome_Empresa,1,25) as Cliente', 'Cliente')
            // A busca da barra (F3) procura no comprador, no código e na descrição.
            ->filtro('comprador.C007_Primeiro_Nome', 'Comprador', 'texto', true)
            ->filtro('D001_Codigo_Produto', 'Código', 'texto', true)
            ->filtro('D001_Descricao_Produto', 'Descrição', 'texto', true)
            ->filtro('D082_Marca', 'Marca')
            ->filtro('vendedor.C007_Primeiro_Nome', 'Vendedor')
            ->filtro('T003_Data_Emissao', 'Emissão orçam.', 'data')
            ->filtro('Fornecedor.D024_Nome_Empresa, Fornecedor.D024_Nome_Fantasia', 'Fornecedor')
            ->filtroEscolha('Fornecedor.D024_Flag_Contribuinte', 'Tipo fornecedor', Estoque::TIPOS_DE_FORNECEDOR, 'Todos');
    }
}
