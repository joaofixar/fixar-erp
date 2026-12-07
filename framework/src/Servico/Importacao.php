<?php

namespace Fx\Framework\Servico;

use Fx\Framework\Banco\Conexao;

/**
 * Importar CSV num comando da tela (o importarCSV* das bibliotecas do legado; o modelo é
 * CAD023::importarCSVDepartamentos, bibliotecas/classes/CAD023.php:13). A tela lê o arquivo com
 * ler(), confere cada linha do jeito dela e, sem erro nenhum, grava tudo com gravar(): ou entra
 * tudo, ou nada.
 */
final class Importacao
{
    public const FALHA_BANCO = 'Não foi possível gravar a importação na base. Nada foi importado.';

    /**
     * As linhas do CSV separado por ';', com a primeira linha de títulos conferida contra
     * $titulos (o número de colunas e cada título, na ordem). Cada linha vem pelo título da
     * coluna; a linha em branco é pulada. O arquivo fora de UTF-8 é lido como Windows-1252,
     * como o Excel grava.
     *
     * @param list<string> $titulos
     * @return array{linhas: list<array{linha: int, valores: array<string, string>}>, erros: list<array{linha: int, mensagem: string}>}
     */
    public static function ler(string $origem, array $titulos): array
    {
        $conteudo = is_file($origem) ? file_get_contents($origem) : false;
        if ($conteudo === false) {
            return array('linhas' => array(), 'erros' => array(array('linha' => 0, 'mensagem' => 'Não foi possível ler o arquivo.')));
        }
        $conteudo = preg_replace('/^\xEF\xBB\xBF/', '', $conteudo) ?? $conteudo;
        if (!mb_check_encoding($conteudo, 'UTF-8')) {
            $conteudo = mb_convert_encoding($conteudo, 'UTF-8', 'Windows-1252');
        }
        $linhas = array();
        $erros = array();
        foreach (preg_split('/\r\n|\n|\r/', $conteudo) ?: array() as $indice => $texto) {
            $numero = $indice + 1;
            if (trim($texto) === '') {
                continue;
            }
            $colunas = array_map('trim', str_getcsv($texto, ';', '"', ''));
            if ($numero === 1) {
                $erros = self::conferirTitulos($colunas, $titulos);
                if ($erros !== array()) {
                    return array('linhas' => array(), 'erros' => $erros);
                }
                continue;
            }
            if (count($colunas) !== count($titulos)) {
                $erros[] = array('linha' => $numero, 'mensagem' => 'Tem ' . count($colunas) . ' coluna(s); o esperado é ' . count($titulos) . '.');
                continue;
            }
            $linhas[] = array('linha' => $numero, 'valores' => array_combine($titulos, $colunas));
        }
        if ($linhas === array() && $erros === array()) {
            $erros[] = array('linha' => 0, 'mensagem' => 'O arquivo não tem linhas para importar.');
        }
        return array('linhas' => $linhas, 'erros' => $erros);
    }

    /**
     * Grava o SQL de todas as linhas numa transação só: um falhou, nada fica.
     *
     * @param list<string> $comandos
     */
    public static function gravar(Conexao $banco, array $comandos): ?string
    {
        if (!$banco->iniciar()) {
            return self::FALHA_BANCO;
        }
        foreach ($comandos as $sql) {
            if ($banco->executar($sql) === false) {
                $banco->desfazer();
                return self::FALHA_BANCO;
            }
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return self::FALHA_BANCO;
        }
        return null;
    }

    /**
     * A resposta do comando que não importou: o resumo e um erro por linha, na ordem do arquivo.
     *
     * @param list<array{linha: int, mensagem: string}> $erros
     */
    public static function recusa(array $erros): array
    {
        usort($erros, static fn (array $a, array $b): int => $a['linha'] <=> $b['linha']);
        $quantos = count($erros);
        return array(
            'ok' => false,
            'geral' => 'Nada foi importado: ' . ($quantos === 1 ? 'o arquivo tem 1 erro.' : "o arquivo tem {$quantos} erros."),
            'linhas' => $erros,
        );
    }

    /**
     * @param list<string> $colunas
     * @param list<string> $titulos
     * @return list<array{linha: int, mensagem: string}>
     */
    private static function conferirTitulos(array $colunas, array $titulos): array
    {
        $erros = array();
        if (count($colunas) !== count($titulos)) {
            $erros[] = array('linha' => 1, 'mensagem' => 'Deve haver ' . count($titulos) . ' coluna(s): ' . implode(';', $titulos) . '.');
        }
        foreach ($colunas as $posicao => $coluna) {
            if (!isset($titulos[$posicao])) {
                $erros[] = array('linha' => 1, 'mensagem' => 'A coluna "' . $coluna . '" passa do número de colunas esperado.');
            } elseif (strcasecmp($coluna, $titulos[$posicao]) !== 0) {
                $erros[] = array('linha' => 1, 'mensagem' => 'O título "' . $coluna . '" não confere com o título "' . $titulos[$posicao] . '" esperado.');
            }
        }
        return $erros;
    }
}
