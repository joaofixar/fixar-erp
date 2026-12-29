<?php

namespace Fx\Prog\Imp\Didocumentos;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * Os documentos da D.I. (T155, imp003GridDocumentos, src/hardness3/prog/imp/imp003/grid.php:839-930, e
 * imp003FormDocumentos, form.php:1204-1365): lista filha de imp/di, com os das despesas. Os de uma despesa só ficam em
 * imp/didespesadocumentos.
 */
class Tela extends Base
{
    public const SEM_ARQUIVO = 'Arquivo não encontrado.';

    public function permissao(): ?int
    {
        return 49;
    }

    public function nome(): string
    {
        return 'Documentos';
    }

    public function titulo(): string
    {
        return 'Documento';
    }

    public function exclui(): bool
    {
        return true;
    }

    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        return array(array('nome' => 'abrir', 'rotulo' => 'Abrir arquivo', 'arquivo' => true));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome !== 'abrir') {
            return null;
        }
        $id = (string) ($dados['chave'] ?? '');
        $linhas = $this->regras()->pertence($contexto, $id) ? $contexto->banco?->consultar("SELECT 'fx_di_documento' AS fx_origem, T155_Nome_Arquivo FROM T155 WHERE T155_Id = ?", array($id)) : null;
        $arquivo = trim((string) (is_array($linhas) ? ($linhas[0]['T155_Nome_Arquivo'] ?? '') : ''));
        $caminho = $arquivo === '' || $contexto->dados === '' ? '' : $this->regras()->destinoArquivo($contexto->dados, $id, $arquivo);
        $conteudo = $caminho !== '' && is_file($caminho) ? file_get_contents($caminho) : false;
        return $conteudo === false
            ? array('ok' => false, 'geral' => self::SEM_ARQUIVO)
            : array('ok' => true, 'chave' => $id, 'arquivo' => array('nome' => $arquivo, 'tipo' => 'application/octet-stream', 'conteudo' => $conteudo));
    }
}
