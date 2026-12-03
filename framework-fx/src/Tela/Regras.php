<?php

namespace Fx\Framework\Tela;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;

/**
 * Regras.php da pasta da tela: o que o legado espalha entre o case do form.php e a configuracoes/<T>.php.
 * Cada gancho tem um padrão que não faz nada; a tela sobrescreve só o que usa.
 */
class Regras
{
    public const FALHA_ARQUIVO = 'Não foi possível realizar o upload, selecione o arquivo e tente novamente';

    /** Recusa além da C029 da tela (ex.: pré-cadastro). Texto = não grava. */
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return null;
    }

    /**
     * SQL que roda na mesma transação, depois do INSERT (o insertAfter da configuracoes/<T>.php).
     *
     * @return list<string>
     */
    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return array();
    }

    /**
     * SQL que roda na mesma transação, depois do UPDATE (o updateAfter da configuracoes/<T>.php).
     *
     * @return list<string>
     */
    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        return array();
    }

    /** Coluna que recebe o nome do arquivo enviado; '' = a tela não recebe arquivo. */
    public function campoArquivo(): string
    {
        return '';
    }

    /** Recusa do arquivo enviado (extensão, conflito com outro campo). */
    public function recusaArquivo(string $nome, array $campos): ?string
    {
        return null;
    }

    /** Caminho onde o arquivo do registro $id fica guardado. */
    public function destinoArquivo(string $diretorio, string $id, string $nome): string
    {
        $extensao = pathinfo($nome, PATHINFO_EXTENSION);
        return rtrim($diretorio, "/\\") . DIRECTORY_SEPARATOR . $id . '.' . ($extensao !== '' ? $extensao : 'tmp');
    }
}
