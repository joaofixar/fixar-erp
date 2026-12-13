<?php

namespace Fx\Dominio\Usuario;

use Fx\Framework\Contexto;

/**
 * O avatar do usuário (ADR 0032): a imagem dele no shell, privada no bucket do ERP. Só a própria
 * pessoa troca ou remove, na janela do usuário (cad/usuario), cada uma num comando que grava na
 * hora, separado do Gravar do cadastro. A imagem é do usuário, a mesma em qualquer empresa.
 *
 * A janela recusa o que não for JPEG, PNG ou WebP de até 2 MB, recorta o quadrado e converte para
 * o WebP de 256 px. A rota confere de novo o que chega: só esse WebP entra.
 */
final class Avatar
{
    public const TAMANHO_MAXIMO = 2 * 1024 * 1024;
    public const LADO = 256;
    public const TIPO = 'image/webp';
    /** A validade, em segundos, do endereço que a sessão entrega. */
    public const VALIDADE = 3600;
    /** O campo arquivo do comando avatar. */
    public const CAMPO = 'imagem';
    public const RECUSADO = 'O avatar tem de ser um WebP quadrado de 256 px, de até 2 MB.';
    public const NAO_GRAVOU = 'O avatar não foi gravado. A imagem anterior continua.';
    public const NAO_REMOVEU = 'O avatar não foi removido. Tente de novo.';
    public const INDISPONIVEL = 'O avatar não está disponível neste ambiente.';

    /** O arquivo do usuário $id no bucket: um só, que o novo envio substitui. */
    public static function chave(int $id): string
    {
        return 'usuarios/' . $id . '/avatar.webp';
    }

    /** Os comandos da janela. Sem armazenador no ambiente, nenhum: a janela não oferece a troca. */
    public static function comandos(Contexto $contexto): array
    {
        if ($contexto->armazenador === null) {
            return array();
        }
        return array(
            array('nome' => 'avatar', 'rotulo' => 'Trocar avatar', 'permissao' => null, 'campos' => array(
                array('id' => self::CAMPO, 'rotulo' => 'Imagem', 'tipo' => 'arquivo', 'extensoes' => array('webp')),
            )),
            array('nome' => 'semAvatar', 'rotulo' => 'Remover avatar', 'permissao' => null),
        );
    }

    /**
     * Grava o avatar do usuário $id. $imagem é o {nome, origem} que a rota já conferiu.
     *
     * @return array{ok: bool, chave?: string, erros?: array<string, string>, geral?: string}
     */
    public static function trocar(Contexto $contexto, int $id, array $imagem): array
    {
        if ($contexto->armazenador === null) {
            return array('ok' => false, 'geral' => self::INDISPONIVEL);
        }
        $conteudo = self::webpConferido((string) ($imagem['origem'] ?? ''));
        if ($conteudo === null) {
            return array('ok' => false, 'erros' => array(self::CAMPO => self::RECUSADO));
        }
        if (!$contexto->armazenador->guardar(self::chave($id), $conteudo, self::TIPO)) {
            return array('ok' => false, 'geral' => self::NAO_GRAVOU);
        }
        return array('ok' => true, 'chave' => (string) $id);
    }

    /** @return array{ok: bool, chave?: string, geral?: string} */
    public static function remover(Contexto $contexto, int $id): array
    {
        if ($contexto->armazenador === null) {
            return array('ok' => false, 'geral' => self::INDISPONIVEL);
        }
        return $contexto->armazenador->apagar(self::chave($id)) ? array('ok' => true, 'chave' => (string) $id) : array('ok' => false, 'geral' => self::NAO_REMOVEU);
    }

    /** O endereço temporário do avatar do usuário $id; null sem imagem, ou sem armazenador. */
    public static function endereco(Contexto $contexto, int $id): ?string
    {
        $armazenador = $contexto->armazenador;
        if ($armazenador === null || !$armazenador->existe(self::chave($id))) {
            return null;
        }
        return $armazenador->endereco(self::chave($id), self::VALIDADE);
    }

    /**
     * O conteúdo do arquivo, se for o WebP quadrado de 256 px de até 2 MB; senão, null. Confere
     * pelo cabeçalho do conteúdo, não pelo nome. Sem o GD com WebP, a imagem não se decodifica.
     */
    private static function webpConferido(string $origem): ?string
    {
        if ($origem === '' || !is_file($origem)) {
            return null;
        }
        $tamanho = filesize($origem);
        if ($tamanho === false || $tamanho === 0 || $tamanho > self::TAMANHO_MAXIMO) {
            return null;
        }
        $conteudo = file_get_contents($origem);
        if ($conteudo === false) {
            return null;
        }
        $medida = @getimagesizefromstring($conteudo);
        if (!is_array($medida) || $medida[2] !== IMAGETYPE_WEBP || $medida[0] !== self::LADO || $medida[1] !== self::LADO) {
            return null;
        }
        return $conteudo;
    }
}
