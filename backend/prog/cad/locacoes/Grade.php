<?php

namespace Fx\Prog\Cad\Locacoes;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        $empresa = (int) $contexto->empresa;
        return Construtor::de('D004')
            ->juntar('LEFT JOIN D146 ON D146_Id = D004_D146_Id')
            ->juntar('LEFT JOIN T066 on T066_D004_Id=D004_Id')
            ->juntar('LEFT JOIN D009 on D009_Id=T066_D009_Id')
            ->juntar('LEFT JOIN D049 on D049_Id=D009_D049_Id')
            ->juntar('LEFT JOIN D001 on D001_Id=D049_D001_Id')
            // grid.php:43-44: só as locações da empresa, e dos produtos só o estoque dela.
            ->onde("IFNULL(D009_C004_Id, '" . $empresa . "') = '" . $empresa . "' AND D004_C004_Id = '" . $empresa . "'")
            ->agrupar('D004_Id')
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            // As etiquetas (impressaoEtiqueta, D004_Flag_Imprimir_Etiqueta) estão desligadas no legado (ticket 42).
            ->coluna('D004_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('D004_Local', 'Local')
            ->coluna('D004_Flag_Somar_Estoque_Fisico', 'Somar Estoque')
            ->coluna('D004_Descricao', 'Descrição', array('colunaEditar' => true, 'colunaEditarTodos' => true))
            // D004_Flag_Tipo: o legado formatava com tipoLocacao(); aqui vai o valor da coluna.
            ->coluna('D004_Flag_Tipo', 'Tipo', array('colunaExibir' => false))
            ->coluna('D146_Descricao', 'Armazém')
            ->coluna('group_concat(concat(D001_Codigo_Produto,\' - \',D001_Descricao_Produto,\' - Qte: \',T066.T066_Quantidade_Estoque) SEPARATOR \'; \') as produtos', 'Produtos')
            ->filtro('D004_Id', 'ID', 'numero')
            ->filtro('D004_Local', 'Local')
            ->filtroEscolha('D004_Flag_Somar_Estoque_Fisico', 'Somar Estoque', array('' => 'TODOS', 'S' => 'Sim', 'N' => 'Não'))
            ->filtro('D004_Descricao', 'Descrição')
            ->filtro('D146_Descricao', 'Armazém')
            ->filtro('D001_Codigo_Produto,D001_Descricao_Produto', 'Produto')
            ->filtro('T066_Quantidade_Estoque', 'Estoque', 'numero')
            ->definicao();
    }
}
