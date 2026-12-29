<?php

namespace Fx\Prog\Imp\Gerarpo;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Cotacoes\Grade as DasCotacoes;

/** O Hardness mostrava só os itens do fornecedor da Quotation aberta; aqui se filtra, e fornecedores diferentes são recusados. */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T294')
            ->juntar('JOIN T293 ON T293_Id = T294_T293_Id')
            ->juntar('LEFT JOIN D024 ON D024_Id = T293_D024_Id')
            ->juntar('LEFT JOIN D044 ON D044_Id = T293_D044_Id')
            ->juntar('LEFT JOIN D009 ON D009_Id = T294_D009_Id')
            ->juntar('LEFT JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('LEFT JOIN D001 ON D001_Id = D049_D001_Id')
            ->onde('T293_C004_Id = ' . $contexto->empresa)
            ->onde("IFNULL(T294_Flag_Finalizar_Compra, 'N') != 'S'")
            ->onde('T294_Quantidade_Saldo > 0')
            ->ordenar('D024_Nome_Empresa, T293_Id, T294_Id')
            ->coluna('T294_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T293_Id', 'Quotation', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T293_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Fornecedor')
            ->coluna('T294_Codigo_Produto', 'Código', array('estreita' => true))
            ->coluna('D001_Descricao_Produto', 'Descrição', array('titulo' => true))
            ->coluna('T294_Descricao_Produto', 'Descrição inglês')
            ->coluna('T294_Quantidade', 'Qtde Quotation', DasCotacoes::valor(3))
            ->coluna('T294_Quantidade_Saldo', 'Saldo', DasCotacoes::valor(3))
            ->coluna('T294_Quantidade_PO', 'Qtde nova PO', DasCotacoes::valor(0) + array('colunaEditar' => true))
            ->coluna('D044_Simbolo', 'Moeda', array('estreita' => true))
            ->coluna('T294_Valor_Custo_Unitario', 'Unitário ME', DasCotacoes::valor(7))
            ->coluna('T294_Valor_Custo_Final_Unitario', 'Custo unit R$', DasCotacoes::valor(4))
            ->coluna('T294_Valor_Custo_Unitario*T294_Quantidade_PO as Total_PO', 'Total PO ME', DasCotacoes::total())
            ->filtro('T293_Id', 'Quotation', 'numero', rapida: true)
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia', 'Fornecedor', rapida: true, coluna: 'D024_Nome_Empresa')
            ->filtro('T294_Codigo_Produto', 'Código', rapida: true)
            ->filtro('T294_Descricao_Produto, D001_Descricao_Produto', 'Descrição')
            ->definicao();
    }
}
