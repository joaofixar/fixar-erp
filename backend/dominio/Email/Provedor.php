<?php

declare(strict_types=1);

namespace Fx\Dominio\Email;

/**
 * O provedor de e-mail do sistema inteiro (ADR 0070): o servidor de envio (SMTP) e o de leitura
 * (IMAP), das FX_EMAIL_* do ambiente. Em branco ou inválida, cada variável vale a da Hostinger. O
 * Hardness lê as mesmas em TransporteDeEmail; backend/testes/email-provedor.php confere os dois.
 */
final class Provedor
{
    private function __construct(
        public readonly string $smtpServidor,
        public readonly int $smtpPorta,
        /** 'ssl', 'tls' ou '' (sem criptografia), como o PHPMailer lê. */
        public readonly string $smtpSeguranca,
        public readonly string $imapServidor,
        public readonly int $imapPorta,
    ) {
    }

    /** @param array<string, string|false> $ambiente o getenv() */
    public static function doAmbiente(array $ambiente): self
    {
        $seguranca = strtolower(trim((string) ($ambiente['FX_EMAIL_SMTP_SEGURANCA'] ?? '')));
        return new self(
            self::servidor($ambiente['FX_EMAIL_SMTP_SERVIDOR'] ?? '', 'smtp.hostinger.com'),
            self::porta($ambiente['FX_EMAIL_SMTP_PORTA'] ?? '', 465),
            array('ssl' => 'ssl', 'tls' => 'tls', 'nenhuma' => '')[$seguranca] ?? 'ssl',
            self::servidor($ambiente['FX_EMAIL_IMAP_SERVIDOR'] ?? '', 'imap.hostinger.com'),
            self::porta($ambiente['FX_EMAIL_IMAP_PORTA'] ?? '', 993),
        );
    }

    private static function servidor(string|false $valor, string $padrao): string
    {
        $servidor = strtolower(trim((string) $valor));
        return filter_var($servidor, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false ? $padrao : $servidor;
    }

    private static function porta(string|false $valor, int $padrao): int
    {
        return filter_var($valor, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1, 'max_range' => 65535))) ?: $padrao;
    }
}
