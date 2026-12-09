<?php

namespace Fx\Prog\Fis\Tiposproduto;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D187')
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            ->coluna('D187_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D187_Codigo', 'Código')
            ->coluna('D187_Descricao', 'Descrição')
            ->coluna('D187_Codigo_Plano_Conta_Contabil', 'Código Plano De Contas Contábeis')
            ->filtro('D187_Codigo', 'Código')
            ->filtro('D187_Descricao', 'Descrição')
            ->definicao();
    }
}
