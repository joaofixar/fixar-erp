<?php

namespace Fx\Prog\Est\Ordemdocumentos;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * Os documentos da ordem de compra (T227): est016GridDocumentos (grid.php:1218) e
 * est016FormDocumentos (form.php:2326). Abre como filha de est/ordens.
 */
final class Tela extends Base
{
    public const ABRIR = 'abrir';
    public const SEM_ARQUIVO = 'Arquivo não encontrado. Por favor, contate o suporte tecnico.';

    public function permissao(): ?int
    {
        return 171;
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
        return true;
    }

    /** campoAbrirDocumento (grid.php:1231), na barra do registro. */
    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        return array(array('nome' => self::ABRIR, 'rotulo' => 'Abrir arquivo', 'arquivo' => true));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome !== self::ABRIR) {
            return null;
        }
        $id = (string) ($dados['chave'] ?? '');
        $linhas = $this->regras()->pertence($contexto, $id) ? $contexto->banco?->consultar('SELECT T227_Nome_Arquivo FROM T227 WHERE T227_Id = ' . $id) : null;
        $nomeDoArquivo = trim((string) (is_array($linhas) ? ($linhas[0]['T227_Nome_Arquivo'] ?? '') : ''));
        $caminho = $nomeDoArquivo === '' || $contexto->dados === '' ? '' : $this->regras()->destinoArquivo($contexto->dados, $id, $nomeDoArquivo);
        $conteudo = $caminho !== '' && is_file($caminho) ? file_get_contents($caminho) : false;
        if ($conteudo === false) {
            return array('ok' => false, 'geral' => self::SEM_ARQUIVO);
        }
        return array('ok' => true, 'chave' => $id, 'arquivo' => array('nome' => $nomeDoArquivo, 'tipo' => 'application/octet-stream', 'conteudo' => $conteudo));
    }
}
