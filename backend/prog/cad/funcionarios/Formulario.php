<?php

namespace Fx\Prog\Cad\Funcionarios;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D109', 'D109_Id')
            ->secao('Cadastro')
            ->grupo('Identificação')
            ->texto('D109_Nome', 'Nome', array('length' => array(50, 120)))
            ->texto('D109_Funcao', 'Função', array('length' => array(50, 90)))
            ->texto('D109_Rg', 'RG', array('length' => array(10, 15)))
            ->cpf('D109_Cpf', 'CPF')
            ->data('D109_Nascimento', 'Data Nascimento', array('length' => array(10, 15)))
            ->grupo('Endereço')
            ->cep('D109_Cep', 'CEP', array('length' => array(10, 10)))
            // Fica de fora buttonSearchCep, do tipo button.
            ->texto('D109_Endereco', 'Endereço', array('length' => array(50, 120)))
            ->texto('D109_Numero', 'Numero', array('length' => array(10, 15)))
            ->escolhaDaBase('D109_D018_Id', 'UF', 'D018', 'D018_Id', 'D018_UF', '', false)
            ->escolhaDaBase('D109_D020_Id', 'Cidade', 'D020', 'D020_Id', 'D020_Nome_Cidade', '', false)
            ->escolhaDaBase('D109_D030_Id', 'País', 'D030', 'D030_Id', 'D030_Nome_Pais,D030_Codigo_Area', '', false)
            ->texto('D109_Bairro', 'Bairro', array('length' => array(50, 120)))
            ->texto('D109_DDD_Telefone', 'Telefone', array('length' => array(1, 2)))
            ->texto('D109_Telefone', '', array('length' => array(14, 14)))
            ->texto('D109_Email', 'Email', array('length' => array(50, 120)))
            ->grupo('Vínculo')
            ->data('D109_Data_Admissao', 'Admissão', array('length' => array(10, 15)))
            ->data('D109_Data_Demissao', 'Demissão', array('length' => array(10, 15)))
            ->data('D109_Data_Cadastro', 'Data Cadastro', array('value' => '04/12/2026', 'length' => array(10, 15)))
            ->texto('D109_Senha', 'Senha', array('length' => array(10, 4)))
            ->data('D109_Inicio_Ausencia', 'Início Ausência', array('length' => array(10, 15)))
            ->data('D109_Fim_Ausencia', 'Fim Ausência', array('length' => array(10, 15)))
            ->tempo('D109_Carga_Horaria', 'Carga Horária Diária', array('length' => array(10, 15)))
            ->escolha('D109_Flag_Ativo', 'Ativo', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'S'))
            ->texto('D109_Codigo_Barras', 'Código de barras', array('length' => array(50, 120)))
            // Nome e função não vazios (D109.php:5-10). CPF e senha estão comentados lá.
            ->obrigatorio('D109_Nome', 'D109_Funcao')
            ->definicao();
    }
}
