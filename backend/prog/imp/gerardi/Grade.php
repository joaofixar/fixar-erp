<?php

namespace Fx\Prog\Imp\Gerardi;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Cotacoes\Grade as DasCotacoes;

/** Só a PO aprovada (3) ou com saldo parcial (4); no Hardness, a cancelada com saldo também aparecia (grid.php:1626-1630). */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T296')
            ->juntar('JOIN T295 ON T295_Id = T296_T295_Id')
            ->juntar('LEFT JOIN D024 ON D024_Id = T295_D024_Id')
            ->juntar('LEFT JOIN D044 ON D044_Id = T295_D044_Id')
            ->juntar('LEFT JOIN D009 ON D009_Id = T296_D009_Id')
            ->juntar('LEFT JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('LEFT JOIN D001 ON D001_Id = D049_D001_Id')
            ->onde('T295_C004_Id = ' . $contexto->empresa)
            ->onde('T295_Flag_Status IN (3, 4)')
            ->onde("IFNULL(T296_Flag_Finalizar_Compra, 'N') != 'S'")
            ->onde('T296_Quantidade_Saldo > 0')
            ->ordenar('D024_Nome_Empresa, T295_Id, T296_Id')
            ->coluna('T296_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T295_Id', 'Id PO', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T295_Ordem_Compra', 'Purchase Order', array('estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Fornecedor')
            ->coluna('T296_Codigo_Produto', 'Código', array('estreita' => true))
            ->coluna('D001_Descricao_Produto', 'Descrição', array('titulo' => true))
            ->coluna('T296_Descricao_Produto', 'Descrição inglês')
            ->coluna('T296_Quantidade', 'Qtde PO', DasCotacoes::valor(3))
            ->coluna('T296_Quantidade_Saldo', 'Saldo', DasCotacoes::valor(3))
            ->coluna('T296_Quantidade_DI', 'Qtde nova D.I.', DasCotacoes::valor(0) + array('colunaEditar' => true))
            ->coluna('D044_Simbolo', 'Moeda', array('estreita' => true))
            ->coluna('T296_Valor_Custo_Unitario', 'Unitário ME', DasCotacoes::valor(7))
            ->coluna('T296_Valor_Total_Custo', 'Total ME', DasCotacoes::valor())
            ->coluna('T296_Valor_Custo_Unitario*T296_Quantidade_DI as Total_DI', 'Total D.I. ME', DasCotacoes::total())
            ->filtro('T295_Ordem_Compra', 'Purchase Order', rapida: true)
            ->filtro('T295_Id', 'Id PO', 'numero')
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia', 'Fornecedor', rapida: true, coluna: 'D024_Nome_Empresa')
            ->filtro('T296_Codigo_Produto', 'Código', rapida: true)
            ->filtro('T296_Descricao_Produto, D001_Descricao_Produto', 'Descrição')
            ->definicao();
    }
}
