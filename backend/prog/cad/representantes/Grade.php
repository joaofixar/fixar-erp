<?php

namespace Fx\Prog\Cad\Representantes;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D021')
            ->juntar('left join D020 on D020_Id=D021_D020_Id')
            ->juntar('left join D018 on D018_Id=D021_D018_Id')
            ->juntar('left join D084 on D084_Id=D020_D084_Id')
            ->juntar('left join C007 on C007_Id=D021_C007_Id')
            ->onde('D021_Ativo = \'S\'')
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            ->coluna('D021_Id', 'Código', array('chavePrimaria' => true))
            ->coluna('D021_Nome_Empresa', 'Nome Empresa')
            ->coluna('D021_Nome_Fantasia', 'Fantasia', array('colunaExibir' => false))
            ->coluna('D021_Bairro', 'Bairro')
            ->coluna('D020_Nome_Cidade', 'Cidade')
            ->coluna('D018_UF', 'UF')
            ->coluna('D021_Cnpj', 'CNPJ')
            ->coluna('D021_CPF', 'CPF')
            ->coluna('C007_Primeiro_Nome', 'Vendedor')
            ->filtro('D021_Nome_Empresa', 'Nome')
            ->filtro('D021_Bairro', 'Bairro')
            ->filtro('D020_Nome_Cidade', 'Cidade')
            ->filtro('D018_UF', 'UF')
            ->filtro('D021_Cnpj', 'CNPJ')
            ->filtro('D021_CPF', 'CPF')
            ->filtro('C007_Primeiro_Nome', 'Vendedor')
            ->definicao();
    }
}
