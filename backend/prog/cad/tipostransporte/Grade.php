<?php

namespace Fx\Prog\Cad\Tipostransporte;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D036')
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            ->coluna('D036_Id', 'Id', array('chavePrimaria' => true, 'colunaAlinhar' => 'center'))
            ->coluna('D036_Tipo_Transporte', 'Descrição')
            ->coluna('D036_Flag_Correios', 'Correios', array('colunaAlinhar' => 'center'))
            ->coluna('D036_Descricao_Ecommerce', 'Ecommerce', array('colunaExibir' => false))
            ->filtro('D036_Tipo_Transporte', 'Descrição')
            ->definicao();
    }
}
