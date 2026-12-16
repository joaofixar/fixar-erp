<?php

namespace Fx\Dominio\Usuario;

use Fx\Framework\Contexto;

/**
 * A imagem da assinatura de e-mail (o logo, a foto): sobe para o bucket do ERP com o nome tirado
 * do próprio conteúdo (sha256), e o editor grava na assinatura o endereço público
 * /fx/imagem/assinaturas/{sha256}.{png|jpg} (backend/publico/imagem.php), que responde com um
 * endereço temporário do bucket. Assim a imagem aparece no Gmail e no Outlook, e também nos
 * e-mails que o legado ainda manda com a mesma assinatura.
 *
 * PNG ou JPEG (o Outlook não mostra WebP), até 1 MB e 1600 px. A janela já reduz antes de enviar.
 */
final class ImagemDeAssinatura
{
    public const COMANDO = 'imagemAssinatura';
    public const CAMPO = 'imagem';
    public const TAMANHO_MAXIMO = 1024 * 1024;
    public const LADO_MAXIMO = 1600;
    public const PASTA = 'assinaturas/';
    public const RECUSADA = 'A imagem tem de ser PNG ou JPEG, de até 1 MB e 1600 px.';
    public const NAO_GRAVOU = 'A imagem não foi gravada. Tente de novo.';
    public const INDISPONIVEL = 'Imagens não estão disponíveis neste ambiente.';

    /** O comando escondido que o editor chama. Sem armazenador, nenhum: o editor não oferece imagem. */
    public static function comandos(Contexto $contexto, ?int $permissao): array
    {
        if ($contexto->armazenador === null) {
            return array();
        }
        return array(array('nome' => self::COMANDO, 'rotulo' => 'Imagem da assinatura', 'permissao' => $permissao, 'escondido' => true, 'campos' => array(
            array('id' => self::CAMPO, 'rotulo' => 'Imagem', 'tipo' => 'arquivo', 'extensoes' => array('png', 'jpg', 'jpeg')),
        )));
    }

    /**
     * @param array<string, mixed> $dados o envio, com o arquivo {nome, origem} que a rota conferiu
     * @return array{ok: bool, chave?: string, erros?: array<string, string>, geral?: string}
     */
    public static function receber(Contexto $contexto, array $dados): array
    {
        if ($contexto->armazenador === null) {
            return array('ok' => false, 'geral' => self::INDISPONIVEL);
        }
        $arquivo = is_array($dados[self::CAMPO] ?? null) ? $dados[self::CAMPO] : array();
        $origem = (string) ($arquivo['origem'] ?? '');
        $conteudo = $origem !== '' && is_file($origem) && (int) filesize($origem) <= self::TAMANHO_MAXIMO ? file_get_contents($origem) : false;
        $medida = is_string($conteudo) ? @getimagesizefromstring($conteudo) : false;
        $tipos = array(IMAGETYPE_PNG => array('png', 'image/png'), IMAGETYPE_JPEG => array('jpg', 'image/jpeg'));
        if (!is_string($conteudo) || !is_array($medida) || !isset($tipos[$medida[2]]) || $medida[0] > self::LADO_MAXIMO || $medida[1] > self::LADO_MAXIMO) {
            return array('ok' => false, 'erros' => array(self::CAMPO => self::RECUSADA));
        }
        [$extensao, $mime] = $tipos[$medida[2]];
        $chave = self::PASTA . hash('sha256', $conteudo) . '.' . $extensao;
        if (!$contexto->armazenador->existe($chave) && !$contexto->armazenador->guardar($chave, $conteudo, $mime)) {
            return array('ok' => false, 'geral' => self::NAO_GRAVOU);
        }
        // O endereço vai na chave: é o que o editor insere na imagem.
        return array('ok' => true, 'chave' => '/fx/imagem/' . $chave);
    }

    /** A chave pedida pelo endereço público é uma imagem de assinatura? */
    public static function chaveAceita(string $chave): bool
    {
        return preg_match('#^assinaturas/[a-f0-9]{64}\.(png|jpg)$#', $chave) === 1;
    }
}
