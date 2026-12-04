<?php

namespace Fx\Prog\Cad\Funcionarios;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D109')
            ->juntar('LEFT JOIN D018 ON D018_Id=D109_D018_Id')
            ->juntar('LEFT JOIN D020 ON D020_Id=D109_D020_Id')
            // Fica de fora a coluna livre campoExclusao (campoExclusao).
            ->coluna('D109_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('D109_Nome', 'Nome')
            ->coluna('D109_Funcao', 'Função')
            ->coluna('D109_Cpf', 'CPF')
            // D109_Data_Admissao: o legado formatava com gCorrigeData(); aqui vai o valor da coluna.
            ->coluna('D109_Data_Admissao', 'Admissão')
            // D109_Data_Demissao: o legado formatava com gCorrigeData(); aqui vai o valor da coluna.
            ->coluna('D109_Data_Demissao', 'Demissão')
            ->coluna('D109_DDD_Telefone', 'DDDTelefone', array('colunaExibir' => false))
            ->coluna('D109_Telefone', 'Telefone', array('colunaExibir' => false))
            // Fica de fora a coluna livre Telefone (campoTelefone).
            ->coluna('D109_D018_Id', 'consultaCidade', array('colunaExibir' => false))
            ->coluna('D109_D020_Id', 'consultaUF', array('colunaExibir' => false))
            // Fica de fora a coluna livre D110_Titulo (validaCampoCompetencia).
            ->coluna('D020_Nome_Cidade', 'Cidade')
            ->coluna('D018_UF', 'UF')
            // D109_Flag_Ativo: o legado formatava com validaCampoStatus(); aqui vai o valor da coluna.
            ->coluna('D109_Flag_Ativo', 'Status')
            // Fica de fora a coluna livre D109_Flag_ImpDigital (impDigital).
            ->filtro('D109_Nome', 'Nome')
            ->filtro('D109_Funcao', 'Função')
            ->filtro('D109_Rg', 'RG')
            ->filtro('D109_Cpf', 'CPF')
            ->filtro('D109_Data_Admissao', 'Admissão', 'data')
            ->filtro('D109_Data_Demissao', 'Demissão', 'data')
            ->filtro('D109_Telefone', 'Telefone')
            ->filtro('D109_Email', 'E-mail')
            ->filtro('D109_Bairro', 'Bairro')
            ->filtro('D020_Nome_Cidade', 'Cidade')
            ->filtro('D018_UF', 'UF')
            ->definicao();
    }
}
