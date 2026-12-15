<?php

namespace Fx\Prog\Cad\Documentos;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * Os documentos guardados de um cliente ou fornecedor (D087): a aba Documentos da ficha do cad001
 * (cad001ContentDocumentos, src/hardness3/prog/cad/cad001/content.php:252-272), com o formulário
 * em cima e a lista embaixo. Abre como lista filha da ficha (d024\TelaDoPapel::filhas).
 */
final class Tela extends Base
{
    public const ABRIR = 'abrir';
    public const SEM_ARQUIVO = 'Arquivo não encontrado. Por favor, contate o suporte tecnico.';

    public function permissao(): ?int
    {
        return null;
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

    /** O abreDocumento do legado (grid_func-ajax.php:17-37), na barra do registro. */
    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        return array(array('nome' => self::ABRIR, 'rotulo' => 'Abrir arquivo', 'permissao' => null, 'arquivo' => true));
    }

    /** O legado sempre baixa o arquivo (Content-Disposition: attachment). */
    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome !== self::ABRIR) {
            return null;
        }
        $id = (string) ($dados['chave'] ?? '');
        $linhas = ctype_digit($id) && $contexto->banco !== null
            ? $contexto->banco->consultar('SELECT D087_D024_Id, D087_Nome_Arquivo FROM D087 WHERE D087_Id = ' . $id . ' LIMIT 1')
            : array();
        $registro = is_array($linhas) && isset($linhas[0]) && is_array($linhas[0]) ? $linhas[0] : array();
        $nomeDoArquivo = trim((string) ($registro['D087_Nome_Arquivo'] ?? ''));
        $caminho = $nomeDoArquivo === '' || $contexto->dados === ''
            ? ''
            : $this->regras()->destinoArquivo($contexto->dados, $id, $nomeDoArquivo, $registro);
        $conteudo = $caminho !== '' && is_file($caminho) ? file_get_contents($caminho) : false;
        if ($conteudo === false) {
            return array('ok' => false, 'geral' => self::SEM_ARQUIVO);
        }
        return array('ok' => true, 'chave' => $id, 'arquivo' => array(
            'nome' => $nomeDoArquivo,
            'tipo' => 'application/octet-stream',
            'conteudo' => $conteudo,
        ));
    }
}
