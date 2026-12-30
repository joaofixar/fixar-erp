<?php

declare(strict_types=1);

namespace Fx\Dominio\Email;

/**
 * A caixa de entrada no servidor de e-mail, já conectada. Só lê: quem implementa não apaga, não move e não
 * marca como lida (BODY.PEEK, o FT_PEEK de src/hardness3/sistema/comunicacaoEmail.php:548 e 1241).
 * O texto sai em UTF-8, com os cabeçalhos já decodificados. A falha é uma \RuntimeException com o motivo
 * que a pessoa lê, sem a senha.
 * shortcut: não há implementação, porque a imagem não tem extensão nem biblioteca de IMAP; escolhida uma, ela
 * entra em Fx\Prog\Est\Emails\Recebimento::$servidor.
 */
interface CaixaRemota
{
    /** @return list<int> o UID das $quantas mensagens mais novas, da mais nova para a mais velha */
    public function recentes(int $quantas): array;

    /**
     * null se a mensagem não está mais lá. data é o cabeçalho Date; parte é o número da parte MIME ('2', '1.2').
     *
     * @return array{assunto: string, de: string, para: string, data: string, html: string, texto: string,
     *     anexos: list<array{parte: string, nome: string}>, message_id: string, references: string, in_reply_to: string}|null
     */
    public function mensagem(int $uid): ?array;

    /** O conteúdo da parte, já sem o base64 ou o quoted-printable; null se ela não existe. */
    public function anexo(int $uid, string $parte): ?string;
}
