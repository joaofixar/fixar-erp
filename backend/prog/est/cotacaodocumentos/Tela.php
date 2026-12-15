<?php

namespace Fx\Prog\Est\Cotacaodocumentos;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * Os documentos da cotação (T221): a aba Documentos da ficha do est015 (est015ContentDocumentos,
 * src/hardness3/prog/est/est015/content.php:1073-1090, tab.php:92), com o formulário e a lista.
 * Abre como filha da cotação (est/cotacoes, Tela::filhas).
 */
final class Tela extends Base
{
    public const ABRIR = 'abrir';
    public const SEM_ARQUIVO = 'Arquivo não encontrado. Por favor, contate o suporte tecnico.';

    public function permissao(): ?int
    {
        return 170;
    }

    public function titulo(): string
    {
        return 'Documento';
    }

    public function nome(): string
    {
        return 'Documentos';
    }

    public function exclui(): bool
    {
        // A coluna de exclusão da lista (grid.php:1515).
        return true;
    }

    /** O abreDocumento do legado (grid_func-ajax.php:276-295), na barra do registro. */
    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        return array(array('nome' => self::ABRIR, 'rotulo' => 'Abrir arquivo', 'arquivo' => true));
    }

    /** O legado sempre baixa o arquivo (Content-Disposition: attachment). */
    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome !== self::ABRIR) {
            return null;
        }
        $id = (string) ($dados['chave'] ?? '');
        $linhas = $this->regras()->pertence($contexto, $id) ? $contexto->banco?->consultar('SELECT T221_Nome_Arquivo FROM T221 WHERE T221_Id = ' . $id) : null;
        $nomeDoArquivo = trim((string) (is_array($linhas) ? ($linhas[0]['T221_Nome_Arquivo'] ?? '') : ''));
        $caminho = $nomeDoArquivo === '' || $contexto->dados === '' ? '' : $this->regras()->destinoArquivo($contexto->dados, $id, $nomeDoArquivo);
        $conteudo = $caminho !== '' && is_file($caminho) ? file_get_contents($caminho) : false;
        if ($conteudo === false) {
            return array('ok' => false, 'geral' => self::SEM_ARQUIVO);
        }
        return array('ok' => true, 'chave' => $id, 'arquivo' => array('nome' => $nomeDoArquivo, 'tipo' => 'application/octet-stream', 'conteudo' => $conteudo));
    }
}
