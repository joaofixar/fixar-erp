<?php

namespace Fx\Prog\Cad\Participantes;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('C043')
            // Só os da empresa atual (prog/cad/cad068/grid.php:36).
            ->onde("C043_C004_Id = '" . $contexto->empresa . "'")
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            ->coluna('C043_Id', 'Id', array('chavePrimaria' => true, 'colunaAlinhar' => 'center'))
            ->coluna('C043_C004_Id', 'C043_C004_Id', array('colunaExibir' => false))
            ->coluna('C043_Nome_Autorizado', 'Nome')
            ->coluna('C043_CNPJ', 'CNPJ')
            ->coluna('C043_CPF', 'CPF')
            ->filtro('C043_Nome_Autorizado', 'Nome')
            ->filtro('C043_CPF', 'CPF')
            ->filtro('C043_CNPJ', 'CNPJ')
            ->definicao();
    }
}
