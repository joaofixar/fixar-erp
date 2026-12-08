<?php

namespace Fx\Prog\Cad\Agenda;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D117')
            ->juntar('left join D020 on D020_Id=D117_D020_Id')
            ->juntar('left join D018 on D018_Id=D117_D018_Id')
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            ->coluna('D117_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('D117_Nome', 'Nome')
            ->coluna('D117_Telefone', 'Telefone')
            ->coluna('D117_Email', 'E-mail')
            ->coluna('D117_Endereco', 'Endereço')
            ->coluna('D117_D020_Id', 'Cidade', array('colunaExibir' => false))
            ->coluna('D018_Estado', 'Estado')
            ->coluna('D020_Nome_Cidade', 'Cidade')
            ->coluna('D117_D018_Id', 'Estado', array('colunaExibir' => false))
            ->coluna('D117_Cep', 'CEP')
            ->coluna('D117_Observacao', 'Observacao')
            ->filtro('D117_Nome', 'Nome')
            ->filtro('D117_Telefone', 'Telefone')
            ->filtro('D117_Email', 'Email')
            ->filtro('D117_Endereco', 'Endereço')
            ->filtro('D018_Estado', 'Estado')
            ->filtro('D020_Nome_Cidade', 'Cidade')
            ->filtro('D117_Cep', 'CEP')
            ->filtro('D117_Observacao', 'Observacao')
            ->filtroObrigatorio()
            ->definicao();
    }
}
