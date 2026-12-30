<?php

declare(strict_types=1);

namespace Fx\Dominio\Email;

use PHPMailer\PHPMailer\PHPMailer;

/**
 * Leva a mensagem pelo SMTP da caixa (PHPMailer). Devolve null quando o servidor aceitou, ou o
 * motivo da recusa. Os testes trocam o carteiro por uma função com a mesma assinatura.
 */
final class Carteiro
{
    /**
     * @param array{endereco: string, nome: string, usuario: string, senha: string, servidor: string, porta: int, seguranca: string} $caixa
     * @param array{para: list<string>, cc: list<string>, cco: list<string>, assunto: string, html: string, texto: string,
     *     anexos: list<array{nome: string, conteudo: string, tipo: string}>, cabecalhos?: array<string, string>} $mensagem
     */
    public static function smtp(array $caixa, array $mensagem): ?string
    {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = $caixa['servidor'];
            $mail->Port = $caixa['porta'];
            $mail->SMTPAuth = true;
            $mail->Username = $caixa['usuario'];
            $mail->Password = $caixa['senha'];
            $mail->SMTPSecure = $caixa['seguranca'];
            $mail->SMTPAutoTLS = $caixa['seguranca'] !== 'ssl';
            $mail->Timeout = 20;
            $mail->CharSet = PHPMailer::CHARSET_UTF8;
            $mail->setFrom($caixa['endereco'], $caixa['nome']);
            foreach ($mensagem['para'] as $endereco) {
                $mail->addAddress($endereco);
            }
            foreach ($mensagem['cc'] as $endereco) {
                $mail->addCC($endereco);
            }
            foreach ($mensagem['cco'] as $endereco) {
                $mail->addBCC($endereco);
            }
            $mail->isHTML(true);
            $mail->Subject = $mensagem['assunto'];
            $mail->Body = $mensagem['html'];
            $mail->AltBody = $mensagem['texto'];
            foreach ($mensagem['anexos'] as $anexo) {
                $mail->addStringAttachment($anexo['conteudo'], $anexo['nome'], PHPMailer::ENCODING_BASE64, $anexo['tipo']);
            }
            foreach ($mensagem['cabecalhos'] ?? array() as $nome => $valor) {
                $mail->addCustomHeader($nome, $valor);
            }
            $mail->send();
            return null;
        } catch (\Throwable $erro) {
            return $mail->ErrorInfo !== '' ? $mail->ErrorInfo : $erro->getMessage();
        }
    }
}
