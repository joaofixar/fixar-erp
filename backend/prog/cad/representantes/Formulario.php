<?php

namespace Fx\Prog\Cad\Representantes;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D021', 'D021_Id')
            ->secao('Cadastro')
            ->grupo('Identificação')
            ->escolha('D021_Flag_Pessoa_Fisica_Juridica', 'Tipo', array('' => '', 'J' => 'Jurídica', 'F' => 'Física'))
            ->cnpj('D021_Cnpj', 'CNPJ', array('length' => array(30, 40)))
            // Fica de fora buttonSearchCnpj, do tipo button.
            ->cpf('D021_Cpf', 'CPF', array('length' => array(30, 40)))
            ->texto('D021_Inscricao_Estadual', 'Insc. Estadual', array('length' => array(30, 40)))
            ->texto('D021_Nome_Empresa', 'Nome', array('length' => array(30, 40)))
            ->grupo('Endereço')
            ->cep('D021_Cep', 'Cep', array('length' => array(15, 40)))
            // Fica de fora buttonSearchCep, do tipo button.
            ->texto('D021_Endereco', 'Endereço', array('length' => array(30, 40)))
            ->texto('D021_Complemento', 'Completemento', array('length' => array(15, 40)))
            ->texto('D021_Bairro', 'Bairro', array('length' => array(30, 40)))
            ->escolhaDaBase('D021_D018_Id', 'UF', 'D018', 'D018_Id', 'D018_UF', '', true)
            ->escolhaDaBase('D021_D020_Id', 'Cidade', 'D020', 'D020_Id', 'D020_Nome_Cidade', '', true)
            ->escolhaDaBase('D021_D030_Id', 'País', 'D030', 'D030_Id', 'D030_Nome_Pais,D030_Codigo_Area', '', false)
            // D021_E_Mail: a callbackRestricao do legado não foi portada; ponha a regra em Regras::erros.
            ->grupo('Contato')
            ->texto('D021_E_Mail', 'E-mail', array('length' => array(40, 254), 'uppercase' => false))
            ->texto('D021_DDD_Telefone_1', 'Telefone', array('length' => array(2, 2)))
            ->texto('D021_Telefone_1', '', array('length' => array(15, 15)))
            ->texto('D021_DDD_Fax', 'Fax', array('length' => array(2, 2)))
            ->texto('D021_Fax', '', array('length' => array(15, 40)))
            ->grupo('Comercial')
            ->escolhaDaBase('D021_D062_Id', 'Banco', 'D062', 'D062_Id', 'D062_Numero_Banco,D062_Nome_Banco', '', true)
            ->texto('D021_Agencia', 'Agência', array('length' => array(15, 40)))
            ->texto('D021_Conta_Bancaria', 'Conta', array('length' => array(15, 40)))
            ->texto('D021_Nome_Conta', 'Nome Conta', array('length' => array(15, 40)))
            ->valor('D021_Percentual_Comissao', '% Comissão', 2, array('value' => '0,00', 'length' => array(15, 40)))
            ->escolha('D021_Ativo', 'Ativo', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'S'))
            ->definicao();
    }
}
