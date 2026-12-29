<?php

namespace Fx\Prog\Imp\Cotando;

use Fx\Dominio\Comex\VinculoDaQuotation;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Comprasemergencia\Grade as DosPedidos;
use Fx\Prog\Est\Comprasestoque\Grade as Estoque;
use Fx\Prog\Est\Cotacoes\Grade as DasCotacoes;

/** Os pedidos que ainda pedem compra, pelo item da Quotation em que estão. */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return DosPedidos::base($contexto)
            ->juntar('JOIN (' . VinculoDaQuotation::ITENS . ') AS vinculo ON fx_pedido = T006_Id')
            ->juntar('JOIN T294 ON T294_Id = fx_item')
            ->juntar('JOIN T293 ON T293_Id = T294_T293_Id')
            ->juntar('LEFT JOIN D024 AS Cotado ON Cotado.D024_Id = T293_D024_Id')
            ->juntar('LEFT JOIN D044 ON D044_Id = T293_D044_Id')
            ->onde('T293_C004_Id = ' . $contexto->empresa)
            ->onde('T294_Quantidade_Saldo > 0')
            ->onde("IFNULL(T294_Flag_Finalizar_Compra, 'N') != 'S'")
            // Sempre só os importados (est019/grid.php:2361): a C031 não vale aqui.
            ->onde(Estoque::IMPORTADOS)
            ->agrupar('T294_Id')
            ->ordenar('Cotado.D024_Nome_Empresa, T293_Id, T294_Id')
            ->coluna('T294_Id', 'Item', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T293_Id', 'Quotation', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('Cotado.D024_Nome_Empresa as Fornecedor_Cotado', 'Fornecedor')
            ->coluna('T294_Codigo_Produto', 'Código', array('estreita' => true))
            ->coluna('D001_Descricao_Produto', 'Descrição', array('titulo' => true))
            ->coluna('T294_Descricao_Produto', 'Descrição inglês')
            ->coluna('substr(D082_Marca,1,12) as Marca', 'Marca', array('estreita' => true))
            ->coluna('T294_Quantidade', 'Qtde Quotation', DasCotacoes::valor(3))
            ->coluna('T294_Quantidade_Saldo', 'Saldo', DasCotacoes::valor(3))
            ->coluna('T294_Quantidade_PO', 'Qtde nova PO', DasCotacoes::valor(0) + array('colunaEditar' => true))
            ->coluna('D044_Simbolo', 'Moeda', array('estreita' => true))
            ->coluna('T294_Valor_Custo_Unitario', 'Unitário ME', DasCotacoes::valor(7))
            ->coluna("GROUP_CONCAT(DISTINCT T005_Id ORDER BY T005_Id SEPARATOR ', ') as Pedidos", 'Pedidos')
            ->coluna("GROUP_CONCAT(DISTINCT substr(Cliente.D024_Nome_Empresa,1,25) SEPARATOR ', ') as Clientes", 'Clientes')
            ->coluna('MIN(T005_Data_Emissao) as Pedido_Data', 'Pedido desde', array('estreita' => true))
            ->coluna('substr(comprador.C007_Primeiro_Nome,1,10) as Comprador', 'Comprador', array('estreita' => true))
            ->coluna('D009_Quantidade_Estoque', 'Estq. físico', Estoque::numero(2))
            ->coluna('D009_Quantidade_Estoque_Liquido', 'Estq. líquido', Estoque::numero(2))
            ->coluna('D009_Quantidade_OC', 'Qtde OC', Estoque::numero(2))
            ->filtro('T293_Id', 'Quotation', 'numero', rapida: true)
            ->filtro('Cotado.D024_Nome_Empresa, Cotado.D024_Nome_Fantasia', 'Fornecedor', rapida: true)
            ->filtro('T294_Codigo_Produto', 'Código', rapida: true)
            ->filtro('T294_Descricao_Produto, D001_Descricao_Produto', 'Descrição')
            ->filtro('T005_Id', 'Pedido', 'numero')
            ->filtro('comprador.C007_Primeiro_Nome', 'Comprador')
            ->filtro('vendedor.C007_Primeiro_Nome', 'Vendedor')
            ->definicao();
    }
}
