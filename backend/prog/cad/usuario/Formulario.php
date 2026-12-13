<?php

namespace Fx\Prog\Cad\Usuario;

use Fx\Dominio\Usuario\CaixaDeEmail;
use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * Os campos do cad030FormCadastroUsuarioSimples (prog/cad/cad030/form.php:1060-1098), sem o botão
 * Alterar senha (ticket 04). C007_Senha e o histórico não entram aqui. A caixa de e-mail é a do
 * CaixaDeEmail.
 */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        $semMaiusculas = array('uppercase' => false);
        $formulario = Construtor::de('C007', 'C007_Id')
            ->secao('Usuário')
            ->grupo('Cadastro')
            // form.php:1062: o login aparece, mas não se troca por aqui.
            ->texto('C007_Login', 'Login', array('length' => array(33, 60), 'readonly' => true) + $semMaiusculas)
            ->texto('C007_Nome', 'Nome', array('length' => array(33, 60)))
            ->texto('C007_DDD_Telefone', 'Telefone', array('length' => array(33, 60)))
            ->texto('C007_Telefone', '', array('length' => array(33, 60)))
            ->texto('C007_Cpf', 'CPF', array('length' => array(33, 20)))
            ->texto('C007_Cnpj', 'CNPJ', array('length' => array(33, 20)))
            ->texto('C007_Endereco', 'Endereço', array('length' => array(33, 60)))
            ->texto('C007_Numero', 'Número', array('length' => array(33, 20)))
            ->texto('C007_Complemento', 'Complemento', array('length' => array(33, 20)));
        // ADR 0031: a caixa é sempre da Hostinger, e a ficha não mostra o servidor nem o IMAP.
        return CaixaDeEmail::campos($formulario)
            // configuracoes/C007.php:12-14 e 20-34.
            ->obrigatorio('C007_Nome')
            ->validar('C007_Cpf', 'cpf')
            ->validar('C007_Cnpj', 'cnpj')
            ->definicao();
    }
}
