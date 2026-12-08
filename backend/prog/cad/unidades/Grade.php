<?php

namespace Fx\Prog\Cad\Unidades;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D037')
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            ->coluna('D037_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D037_Unidade', 'Unidade')
            ->coluna('D037_Descricao_Unidade', 'Descrição')
            ->coluna('D037_Variacao_Unidade', 'Variação Unidade')
            ->filtro('D037_Unidade', 'Unidade')
            ->definicao();
    }
}
