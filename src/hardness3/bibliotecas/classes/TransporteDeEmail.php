<?php

/**
 * O provedor de e-mail do Hardness: o das FX_EMAIL_* do ambiente (ADR 0070), o mesmo do framework.
 * Entra em dois pontos por onde tudo passa: a conexão SMTP (phpmailer/class.phpmailer.php,
 * SmtpConnect) e a leitura IMAP (sistema/comunicacaoEmail.php). O servidor gravado no usuário (C007)
 * ou na configuração (C031) não conta.
 */
final class TransporteDeEmail
{
    // As contas do fornecedor (suporte e remetente reserva), com senha e servidor fixos no código do
    // Hardness. Ficam no servidor delas: a senha não pode ir para o nosso provedor.
    const CONTA_DO_FORNECEDOR = '/@(hardness1?|chasistemas)\.com\.br$/i';

    /**
     * A mesma leitura de Fx\Dominio\Email\Provedor, que o Hardness não carrega;
     * backend/testes/email-provedor.php confere os dois lados.
     *
     * @param array $ambiente o getenv()
     * @return array{servidor: string, porta: int, seguranca: string, imapServidor: string, imapPorta: int}
     */
    public static function provedor(array $ambiente)
    {
        $segurancas = array('ssl' => 'ssl', 'tls' => 'tls', 'nenhuma' => '');
        $seguranca = strtolower(trim((string) ($ambiente['FX_EMAIL_SMTP_SEGURANCA'] ?? '')));
        return array(
            'servidor' => self::servidor($ambiente['FX_EMAIL_SMTP_SERVIDOR'] ?? '', 'smtp.hostinger.com'),
            'porta' => self::porta($ambiente['FX_EMAIL_SMTP_PORTA'] ?? '', 465),
            'seguranca' => $segurancas[$seguranca] ?? 'ssl',
            'imapServidor' => self::servidor($ambiente['FX_EMAIL_IMAP_SERVIDOR'] ?? '', 'imap.hostinger.com'),
            'imapPorta' => self::porta($ambiente['FX_EMAIL_IMAP_PORTA'] ?? '', 993),
        );
    }

    /**
     * Põe o provedor no mailer ($mail, o phpmailer) antes de conectar. A caixa com senha e sem usuário
     * (a da NF-e, que pede só endereço e senha) entra com o próprio endereço.
     */
    public static function aplicar($mail)
    {
        if (self::doFornecedor($mail->Username)) {
            return;
        }
        $provedor = self::provedor(getenv());
        $mail->Host = $provedor['servidor'];
        $mail->Port = $provedor['porta'];
        $mail->SMTPSecure = $provedor['seguranca'];
        if (trim((string) $mail->Username) === '' && (string) $mail->Password !== '') {
            $mail->Username = $mail->From;
            $mail->SMTPAuth = true;
        }
    }

    /**
     * O servidor e a porta da leitura. Sem servidor gravado, o recebimento está desligado e segue assim.
     *
     * @return array{0: mixed, 1: mixed}
     */
    public static function imap($servidor, $porta, $usuario)
    {
        if (trim((string) $servidor) === '' || self::doFornecedor($usuario)) {
            return array($servidor, $porta);
        }
        $provedor = self::provedor(getenv());
        return array($provedor['imapServidor'], $provedor['imapPorta']);
    }

    private static function doFornecedor($usuario)
    {
        return preg_match(self::CONTA_DO_FORNECEDOR, trim((string) $usuario)) === 1;
    }

    private static function servidor($valor, $padrao)
    {
        $servidor = strtolower(trim((string) $valor));
        return filter_var($servidor, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false ? $padrao : $servidor;
    }

    private static function porta($valor, $padrao)
    {
        return filter_var($valor, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1, 'max_range' => 65535))) ?: $padrao;
    }
}
