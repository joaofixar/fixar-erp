<?php

namespace Fx\Prog\Cad\D024;

use Fx\Framework\Banco\Conexao;

/**
 * Juntar dois cadastros da D024: o gJuntarCodigos do legado (bibliotecas/funcoesGerais.php:317),
 * chamado pelo cad001 com as tabelas de restrição T241 e D024A (prog/cad/cad001/form.php:2879).
 * Toda coluna que aponta para o antigo passa a apontar para o novo, e o antigo é apagado.
 *
 * shortcut: o legado roda os gatilhos PHP de cada tabela atualizada (mysql_query com
 * $executarTriggersPHP); aqui não roda. Portar quando uma tabela que aponta para a D024 ganhar
 * gatilho no framework.
 */
final class Juntar
{
    /** Se o UPDATE falha numa destas (chave única), as linhas do antigo são apagadas. */
    private const RESTRICAO = array('T241', 'D024A');

    /** As colunas que apontam para a tabela (gReferenciasJuntarCodigos). */
    public static function referencias(Conexao $banco, string $tabela): ?array
    {
        $colunas = $banco->consultar(
            'SELECT C.TABLE_NAME, C.COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS C'
            . ' INNER JOIN INFORMATION_SCHEMA.TABLES T ON T.TABLE_SCHEMA = C.TABLE_SCHEMA AND T.TABLE_NAME = C.TABLE_NAME'
            . " AND T.TABLE_TYPE = 'BASE TABLE'"
            . ' WHERE C.TABLE_SCHEMA = DATABASE() ORDER BY C.TABLE_NAME, C.ORDINAL_POSITION'
        );
        if (!is_array($colunas)) {
            return null;
        }
        $referencias = array();
        foreach ($colunas as $coluna) {
            $nomeTabela = strtoupper((string) $coluna['TABLE_NAME']);
            $nomeColuna = (string) $coluna['COLUMN_NAME'];
            if (in_array($nomeTabela, array('JUN001', 'JUN002', 'JUN003', 'JUN004'), true)
                || str_contains($nomeTabela, 'DIM0') || str_contains($nomeTabela, 'FAC0')) {
                continue;
            }
            if (stripos($nomeColuna, $tabela . '_Id') !== false && $nomeColuna !== $tabela . '_Id') {
                $referencias[] = array($nomeTabela, $nomeColuna);
            }
        }
        return $referencias;
    }

    /**
     * Troca $antigo por $novo em toda referência e apaga o antigo. Quem chama abre e fecha a
     * transação. Devolve o erro, ou null; $passos recebe o SQL que gravou, para a auditoria.
     */
    public static function executar(Conexao $banco, int $antigo, int $novo, array &$passos = array()): ?string
    {
        $referencias = self::referencias($banco, 'D024');
        if ($referencias === null) {
            return 'Não foi possível ler as tabelas da base.';
        }
        foreach ($referencias as [$tabela, $coluna]) {
            $sql = "UPDATE {$tabela} SET {$coluna} = '{$novo}' WHERE {$coluna} = '{$antigo}'";
            if ($banco->executar($sql) !== false) {
                $passos[] = $sql;
                continue;
            }
            if (!in_array($tabela, self::RESTRICAO, true)) {
                return 'Não foi possível juntar em ' . $tabela . ': ' . $banco->erro();
            }
            // O legado não confere este DELETE.
            $sql = "DELETE FROM {$tabela} WHERE {$coluna} = '{$antigo}'";
            $banco->executar($sql);
            $passos[] = $sql;
        }
        $sql = 'DELETE FROM D024 WHERE D024_Id = ' . $antigo;
        if ($banco->executar($sql) === false) {
            return 'Não foi possível apagar o cadastro antigo: ' . $banco->erro();
        }
        $passos[] = $sql;
        return null;
    }
}
