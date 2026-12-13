<?php

/**
 * O transporte do envio a partir da caixa gravada no usuário (linha da C007), sem abrir conexão.
 * A caixa da Fixar é sempre da Hostinger (ADR 0031): smtp.hostinger.com sai em SSL na porta 465.
 * Para outro servidor a decisão não opina, e o envio segue com a lista de hosts que já tinha: a
 * linha gravada com outro servidor só muda na próxima gravação da caixa.
 */
final class TransporteDeEmail
{
    const SERVIDOR_HOSTINGER = 'smtp.hostinger.com';

    /**
     * @return array{seguranca: string, porta: string}|null
     */
    public static function decidir(array $caixa)
    {
        $servidor = strtolower(trim((string) ($caixa['C007_Email_SMTP_Servidor'] ?? '')));
        if ($servidor === self::SERVIDOR_HOSTINGER) {
            return array('seguranca' => 'ssl', 'porta' => '465');
        }
        return null;
    }

    /**
     * Põe a decisão no mailer ($mail, o phpmailer do envio). Vai depois da lista de hosts e da
     * porta da caixa, para vencê-las; sem decisão, o mailer fica como estava. Não toca no corpo, no
     * anexo nem no destinatário.
     */
    public static function aplicar($mail, array $caixa)
    {
        $transporte = self::decidir($caixa);
        if ($transporte === null) {
            return;
        }
        $mail->SMTPSecure = $transporte['seguranca'];
        $mail->Port = $transporte['porta'];
    }
}
