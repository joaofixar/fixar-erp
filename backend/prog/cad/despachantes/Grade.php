<?php

namespace Fx\Prog\Cad\Despachantes;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D119')
            ->juntar('left join D020 on D020_Id=D119_D020_Id')
            ->juntar('left join D018 on D018_Id=D119_D018_Id')
            ->coluna('D119_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('D119_Nome', 'Despachante')
            ->coluna('D119_Telefone', 'Telefone')
            ->coluna('D119_Email', 'E-Mail')
            ->coluna('D119_Endereco', 'Endereço')
            ->coluna('D119_D020_Id', 'Cidade', array('colunaExibir' => false))
            ->coluna('D020_Nome_Cidade', 'Cidade')
            ->coluna('D119_D018_Id', 'Estado', array('colunaExibir' => false))
            ->coluna('D018_Estado', 'Estado')
            ->filtro('D119_Nome', 'Despachante')
            ->filtro('D119_Telefone', 'Telefone')
            ->filtro('D119_Email', 'E-Mail')
            ->filtro('D119_Endereco', 'Endereço')
            ->filtro('D020_Nome_Cidade', 'Cidade')
            ->filtro('D018_Estado', 'Estado')
            ->definicao();
    }
}
