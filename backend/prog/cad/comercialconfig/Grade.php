<?php

namespace Fx\Prog\Cad\Comercialconfig;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D201')
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            ->coluna('D201_Id', 'Id', array('chavePrimaria' => true, 'colunaAlinhar' => 'center'))
            ->coluna('D201_Descricao', 'Descrição')
            ->coluna('D201_Chave_Sistema', 'Chave do sistema', array('colunaExibir' => false))
            ->filtro('D201_Descricao', 'Descrição')
            ->filtro('D201_Chave_Sistema', 'Chave do sistema')
            ->definicao();
    }
}
