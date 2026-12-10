<?php

namespace Fx\Prog\Cad\Usuario;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * Os campos do cad030FormCadastroUsuarioSimples (prog/cad/cad030/form.php:1060-1098), sem o botão
 * Alterar senha (ticket 04). C007_Senha e o histórico não entram aqui.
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
            ->texto('C007_Complemento', 'Complemento', array('length' => array(33, 20)))
            ->grupo('Dados de Email')
            ->texto('C007_Email', 'Email', array('length' => array(50, 60)) + $semMaiusculas)
            ->texto('C007_Email_SMTP_Servidor', 'Servidor SMTP', array('length' => array(50, 60)) + $semMaiusculas)
            ->texto('C007_Email_SMTP_Porta', 'Porta SMTP', array('length' => array(50, 60)))
            ->texto('C007_Email_SMTP_Autenticacao', 'Autenticação', array('length' => array(50, 60)) + $semMaiusculas)
            ->texto('C007_Email_SMTP_Usuario', 'Usuário', array('length' => array(50, 60)) + $semMaiusculas)
            // Ticket 03: vira campo segredo, que não volta ao navegador.
            ->texto('C007_Email_SMTP_Senha', 'Senha', array('length' => array(50, 60)) + $semMaiusculas)
            ->escolha('C007_Email_SMTP_Seguranca', 'Segurança SMTP', array('0' => 'Automático', '1' => 'SSL', '2' => 'TLS'));
        // form.php:1096-1099: o IMAP só aparece com o recebimento de e-mail ligado na C031.
        if ($contexto->configuracao('recebimentoEmail') === 'S') {
            $formulario
                ->texto('C007_Email_POP_Servidor', 'Servidor IMAP', array('length' => array(50, 60)) + $semMaiusculas)
                ->texto('C007_Email_POP_Porta', 'Porta IMAP', array('length' => array(6, 6), 'value' => '993'));
        }
        return $formulario
            // O legado edita a assinatura em HTML (nicEditor); aqui o texto vai como está.
            ->areaDeTexto('C007_Email_Assinatura', 'Assinatura do Email', array('length' => array(7, 65)) + $semMaiusculas)
            // configuracoes/C007.php:12-14 e 20-34.
            ->obrigatorio('C007_Nome')
            ->validar('C007_Cpf', 'cpf')
            ->validar('C007_Cnpj', 'cnpj')
            ->definicao();
    }
}
