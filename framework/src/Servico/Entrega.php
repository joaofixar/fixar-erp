<?php

namespace Fx\Framework\Servico;

/**
 * O arquivo que um comando devolve (PDF, impressão, planilha): guardado na pasta da pessoa com
 * uma chave aleatória e servido uma vez só pela rota da tela, em GET arquivo/{chave}/. A pasta é
 * por usuário: a chave de um não abre na sessão de outro.
 */
final class Entrega
{
    /** O que se serve com o próprio tipo; o resto sai como download genérico. */
    private const TIPOS = array(
        'application/pdf',
        'text/csv',
        'text/plain',
        'application/xml',
        'application/zip',
        'image/png',
        'image/jpeg',
        'image/gif',
        'image/webp',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    );
    private const GENERICO = 'application/octet-stream';
    /** O arquivo não buscado em uma hora some na próxima entrega. */
    private const VALIDADE = 3600;

    /**
     * Guarda o arquivo e devolve a chave; null se não há pasta ou ela não aceita escrita.
     * shortcut: o conteúdo vem inteiro na memória; o PDF grande pede um caminho já gravado.
     */
    public static function guardar(string $diretorio, string $nome, string $tipo, string $conteudo): ?string
    {
        if ($diretorio === '' || (!is_dir($diretorio) && !@mkdir($diretorio, 0770, true))) {
            return null;
        }
        self::limpar($diretorio);
        $chave = bin2hex(random_bytes(16));
        $meta = json_encode(array('nome' => self::nome($nome), 'tipo' => self::tipo($tipo)), JSON_UNESCAPED_UNICODE);
        if ($meta === false || file_put_contents($diretorio . '/' . $chave, $conteudo) === false
            || file_put_contents($diretorio . '/' . $chave . '.json', $meta) === false) {
            @unlink($diretorio . '/' . $chave);
            return null;
        }
        return $chave;
    }

    /**
     * Lê e apaga: a segunda vez dá null.
     *
     * @return array{nome: string, tipo: string, conteudo: string}|null
     */
    public static function tirar(string $diretorio, string $chave): ?array
    {
        if ($diretorio === '' || preg_match('/^[a-f0-9]{32}$/', $chave) !== 1) {
            return null;
        }
        $caminho = $diretorio . '/' . $chave;
        $meta = is_file($caminho . '.json') ? json_decode((string) file_get_contents($caminho . '.json'), true) : null;
        $conteudo = is_file($caminho) ? file_get_contents($caminho) : false;
        @unlink($caminho);
        @unlink($caminho . '.json');
        if (!is_array($meta) || $conteudo === false) {
            return null;
        }
        return array('nome' => (string) $meta['nome'], 'tipo' => (string) $meta['tipo'], 'conteudo' => $conteudo);
    }

    /** O PDF abre no navegador; o resto baixa. */
    public static function disposicao(string $nome, string $tipo): string
    {
        $ascii = preg_replace('/[^A-Za-z0-9._-]/u', '_', $nome) ?? 'arquivo';
        return ($tipo === 'application/pdf' ? 'inline' : 'attachment') . '; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($nome);
    }

    private static function tipo(string $tipo): string
    {
        return in_array($tipo, self::TIPOS, true) ? $tipo : self::GENERICO;
    }

    /** Sem pasta nem caractere de controle: o nome vai para o cabeçalho da resposta. */
    private static function nome(string $nome): string
    {
        $limpo = trim(preg_replace('/[\x00-\x1F\x7F"\\\\\/]/', '', $nome) ?? '');
        return $limpo === '' ? 'arquivo' : $limpo;
    }

    private static function limpar(string $diretorio): void
    {
        foreach (glob($diretorio . '/*.json') ?: array() as $meta) {
            if (filemtime($meta) < time() - self::VALIDADE) {
                @unlink(substr($meta, 0, -5));
                @unlink($meta);
            }
        }
    }
}
