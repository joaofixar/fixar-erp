<?php

namespace Fx\Prog\Cad\Gruposproduto;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D003')
            ->juntar('left join C008 on C008_Id=D003_C008_Id')
            ->juntar('left join D082 on D082_Id=D003_D082_Id')
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            ->coluna('D003_Id', 'Código', array('colunaAlinhar' => 'center', 'chavePrimaria' => true))
            ->coluna('D003_Nome_Linha', 'Grupo')
            ->coluna('D003_Codigo_Padrao', 'Código', array('colunaExibir' => false))
            // Fica de fora a coluna livre Imagem (mostrarImagemProdutosLinhas).
            ->coluna('D003_Descricao_Padrao', 'Descrição padrão', array('colunaExibir' => false))
            ->coluna('D003_C008_Id', 'IdTipo', array('colunaExibir' => false))
            ->coluna('C008_Tipo', 'Tipo', array('colunaExibir' => false))
            ->coluna('D003_D082_Id', 'IdMarca', array('colunaExibir' => false))
            ->coluna('D082_Marca', 'Marca', array('colunaExibir' => false))
            ->filtro('D003_Id', 'Código', 'numero')
            ->filtro('D003_Nome_Linha', 'Grupo')
            ->definicao();
    }
}
