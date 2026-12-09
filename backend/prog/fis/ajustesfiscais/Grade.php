<?php

namespace Fx\Prog\Fis\Ajustesfiscais;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D189')
            ->juntar('LEFT JOIN D018 ON D018_Id = D189_D018_Id')
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            ->coluna('D189_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D189_D018_Id', 'D189_D018_Id', array('colunaExibir' => false))
            ->coluna('D018_UF', 'UF')
            ->coluna('D189_Codigo_Ajuste', 'Código do Ajuste', array('titulo' => true))
            ->coluna('D189_Descricao_Ajuste', 'Descrição')
            ->filtro('D189_Codigo_Ajuste', 'Código')
            ->filtro('D018_UF', 'UF')
            ->filtro('D018_Estado', 'Estado')
            ->definicao();
    }
}
