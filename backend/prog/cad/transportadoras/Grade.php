<?php

namespace Fx\Prog\Cad\Transportadoras;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D022')
            ->juntar('left join D020 on D020_Id=D022_D020_Id')
            ->juntar('left join D018 on D018_Id=D022_D018_Id')
            ->juntar('left join D084 on D084_Id=D020_D084_Id')
            ->juntar('left join D022A on D022_Id=D022A_D022_Id')
            ->onde('IFNULL(D022A_Flag_Ativo,\'S\') = \'S\'')
            // Fica de fora a coluna livre campoExclusao (gExcluirLinha).
            ->coluna('D022_Id', 'Código', array('chavePrimaria' => true))
            // D022_Nome_Empresa: o legado formatava com nomeEmpresa(); aqui vai o valor da coluna.
            ->coluna('D022_Nome_Empresa', 'Nome empresa')
            // D022_Bairro: o legado formatava com nomeBairro(); aqui vai o valor da coluna.
            ->coluna('D022_Bairro', 'Bairro')
            // D020_Nome_Cidade: o legado formatava com nomeCidade(); aqui vai o valor da coluna.
            ->coluna('D020_Nome_Cidade', 'Cidade')
            ->coluna('D018_UF', 'UF')
            ->coluna('D022_CNPJ', 'CNPJ')
            ->coluna('D022_Telefone_1', 'Contato Direto')
            ->coluna('D022_Telefone_2', 'Contato Coleta')
            ->coluna('D022_Fax', 'Email')
            ->coluna('D022_Complemento', 'Contato')
            ->coluna('D022_Taxa_Frete', 'Taxa Frete', array('colunaAlinhar' => 'right'))
            ->coluna('D022_Descricao_Ecommerce', 'Ecommerce', array('colunaExibir' => false))
            ->coluna('D022A_Id', 'D022A_Id', array('colunaExibir' => false))
            ->coluna('D022A_Prioridade', 'Prioridade', array('colunaAlinhar' => 'center'))
            ->filtro('D022_Nome_Empresa', 'Nome empresa')
            ->filtro('D022_Bairro', 'Bairro')
            ->filtro('D020_Nome_Cidade', 'Cidade')
            ->filtro('D018_UF', 'UF')
            ->filtro('D022_CNPJ', 'CNPJ')
            ->filtro('D022_CPF', 'CPF')
            ->definicao();
    }
}
