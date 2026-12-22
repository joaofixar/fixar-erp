<?php

namespace Fx\Dominio\Usuario;

use Fx\Dominio\Email\Provedor;
use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Literal;

/**
 * A caixa de e-mail do usuário (C007), no provedor do ambiente (ADR 0070). A ficha pede endereço,
 * senha e assinatura; a gravação escreve o servidor, que não aparece. Vale para a janela de quem está na
 * sessão (cad/usuario) e para a ficha de Usuários/Perfis (cad/usuarios).
 */
final class CaixaDeEmail
{
    public const ENDERECO = 'C007_Email';
    public const SENHA = 'C007_Email_SMTP_Senha';
    public const SENHA_OBRIGATORIA = 'Informe a senha da caixa de e-mail.';

    /** O grupo da caixa na ficha. A senha é segredo: não volta ao navegador, e vazia mantém a gravada. */
    public static function campos(Construtor $formulario): Construtor
    {
        $semMaiusculas = array('uppercase' => false);
        return $formulario
            ->grupo('Caixa de e-mail')
            ->texto(self::ENDERECO, 'E-mail', array('length' => array(50, 60)) + $semMaiusculas)
            ->segredo(self::SENHA, 'Senha do e-mail', array('length' => array(50, 60)))
            // HTML, como o nicEditor do legado gravava: o editor de texto formatado do desktop, com
            // imagem (ImagemDeAssinatura). Formulario\Html limpa antes de gravar; o envio cola o valor.
            ->html('C007_Email_Assinatura', 'Assinatura do e-mail', array('imagens' => ImagemDeAssinatura::COMANDO));
    }

    /**
     * O endereço grava em minúsculas, na coluna e no usuário SMTP: é o Regras::calcular da gravação
     * ($campo ''). Sem o endereço no envio, nada.
     *
     * @return array{valores?: array<string, string>}
     */
    public static function calculo(array $valores, string $campo): array
    {
        if ($campo !== '' || !array_key_exists(self::ENDERECO, $valores)) {
            return array();
        }
        return array('valores' => array(self::ENDERECO => self::endereco($valores[self::ENDERECO])));
    }

    /** O endereço e a senha gravados no usuário $id, para o erros(). Na inclusão, nada. */
    public static function gravada(Contexto $contexto, string $id): array
    {
        if ($id === '' || $contexto->banco === null) {
            return array();
        }
        $linhas = $contexto->banco->consultar('SELECT ' . self::ENDERECO . ', ' . self::SENHA . ' FROM C007 WHERE C007_Id = ?', array($id));
        return is_array($linhas) && isset($linhas[0]) && is_array($linhas[0]) ? $linhas[0] : array();
    }

    /**
     * O endereço preenchido pede senha quando mudou ou quando ainda não há senha gravada. $gravada é
     * a linha da C007 (C007_Email e C007_Email_SMTP_Senha); vazia na inclusão. $campos é o envio:
     * sem o endereço nele, a gravação não mexe na caixa.
     *
     * @return array<string, string> campo => mensagem
     */
    public static function erros(array $gravada, array $campos): array
    {
        if (!array_key_exists(self::ENDERECO, $campos)) {
            return array();
        }
        $endereco = self::endereco($campos[self::ENDERECO]);
        if ($endereco === '' || self::texto($campos[self::SENHA] ?? '') !== '') {
            return array();
        }
        // O que já está gravado pode ter maiúsculas: só a grafia não troca o endereço.
        $mesmo = $endereco === self::endereco($gravada[self::ENDERECO] ?? '');
        $temSenha = self::texto($gravada[self::SENHA] ?? '') !== '';
        return $mesmo && $temSenha ? array() : array(self::SENHA => self::SENHA_OBRIGATORIA);
    }

    /**
     * O SQL que escreve o provedor do ambiente no usuário $id, depois da gravação da ficha (que já
     * gravou o endereço e a senha digitada). O envio não lê o servidor daqui; as colunas ficam
     * preenchidas porque o Hardness recusa a caixa sem servidor. Sem endereço, apaga o servidor, a
     * porta, o usuário SMTP, a senha e o IMAP. Sem o endereço no envio, não mexe na caixa.
     *
     * @return list<string>
     */
    public static function gravacao(string $id, array $campos): array
    {
        if (!array_key_exists(self::ENDERECO, $campos)) {
            return array();
        }
        $endereco = self::endereco($campos[self::ENDERECO]);
        $onde = ' WHERE C007_Id = ' . Literal::texto($id);
        if ($endereco === '') {
            return array('UPDATE C007 SET C007_Email_SMTP_Servidor = NULL, C007_Email_SMTP_Porta = NULL, C007_Email_SMTP_Usuario = NULL, '
                . self::SENHA . ' = NULL, C007_Email_POP_Servidor = NULL, C007_Email_POP_Porta = NULL' . $onde);
        }
        $provedor = Provedor::doAmbiente(getenv());
        // As portas no tipo da coluna (infra/banco/fotografia.sql): a do SMTP é varchar, a do IMAP é int.
        return array('UPDATE C007 SET C007_Email_SMTP_Servidor = ' . Literal::texto($provedor->smtpServidor)
            . ', C007_Email_SMTP_Porta = ' . Literal::texto((string) $provedor->smtpPorta)
            // O Hardness lê a autenticação como texto ('true', como o FIN005) e a segurança 1 SSL, 2 TLS.
            . ", C007_Email_SMTP_Autenticacao = 'true', C007_Email_SMTP_Seguranca = " . array('ssl' => 1, 'tls' => 2, '' => 0)[$provedor->smtpSeguranca]
            . ', C007_Email_SMTP_Usuario = ' . Literal::texto($endereco)
            . ', C007_Email_POP_Servidor = ' . Literal::texto($provedor->imapServidor)
            . ', C007_Email_POP_Porta = ' . $provedor->imapPorta . $onde);
    }

    private static function endereco(mixed $valor): string
    {
        return mb_strtolower(self::texto($valor), 'UTF-8');
    }

    private static function texto(mixed $valor): string
    {
        return is_array($valor) ? '' : trim((string) $valor);
    }
}
