<?php

namespace Fx\Framework\Formulario;

use Fx\Framework\Banco\Conexao;

/**
 * O que a base diz das colunas da tabela que a ficha grava (SHOW COLUMNS), para a gravação passar
 * no modo estrito do MariaDB: o campo vazio de coluna de data ou de número vira NULL (ou o padrão
 * da coluna, ou 0, quando ela não aceita NULL), e a inclusão leva 0 ou '' na coluna obrigatória
 * sem padrão que a ficha não tem (D024_Flag_Tipo_Origem). O legado gravava '' e a base sem modo
 * estrito engolia. Sem as colunas lidas, nada muda.
 */
final class Colunas
{
    /** @var array<string, array<string, array{tipo: string, nulo: bool, padrao: ?string, auto: bool}>> */
    private static array $daTabela = array();

    public static function carregar(?Conexao $banco, string $tabela): void
    {
        if ($banco === null || preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $tabela) !== 1 || isset(self::$daTabela[$tabela])) {
            return;
        }
        $linhas = $banco->consultar('SHOW COLUMNS FROM ' . $tabela);
        if (!is_array($linhas) || $linhas === array()) {
            return;
        }
        $colunas = array();
        foreach ($linhas as $linha) {
            $nome = (string) ($linha['Field'] ?? '');
            if ($nome === '') {
                continue;
            }
            $colunas[$nome] = array(
                'tipo' => strtolower((string) ($linha['Type'] ?? '')),
                'nulo' => strtoupper((string) ($linha['Null'] ?? '')) === 'YES',
                'padrao' => isset($linha['Default']) ? (string) $linha['Default'] : null,
                'auto' => str_contains(strtolower((string) ($linha['Extra'] ?? '')), 'auto_increment'),
            );
        }
        self::$daTabela[$tabela] = $colunas;
    }

    /** Para os testes: esquece o que leu. */
    public static function esquecer(): void
    {
        self::$daTabela = array();
    }

    /**
     * @param array<string, string> $pares coluna => valor já em SQL
     * @return array<string, string>
     */
    public static function ajustar(string $tabela, array $pares, bool $inserindo): array
    {
        $colunas = self::$daTabela[$tabela] ?? null;
        if ($colunas === null) {
            return $pares;
        }
        foreach ($pares as $coluna => $valor) {
            $info = $colunas[$coluna] ?? null;
            if ($info === null || $valor !== "''" || !self::semTexto($info['tipo'])) {
                continue;
            }
            $pares[$coluna] = self::vazio($info);
        }
        if ($inserindo) {
            foreach ($colunas as $coluna => $info) {
                if (isset($pares[$coluna]) || $info['nulo'] || $info['padrao'] !== null || $info['auto']) {
                    continue;
                }
                $pares[$coluna] = self::semTexto($info['tipo']) ? (self::ehData($info['tipo']) ? "'0000-00-00'" : '0') : "''";
            }
        }
        return $pares;
    }

    private static function vazio(array $info): string
    {
        if ($info['nulo']) {
            return 'NULL';
        }
        if ($info['padrao'] !== null && is_numeric($info['padrao'])) {
            return $info['padrao'];
        }
        return self::ehData($info['tipo']) ? "'0000-00-00'" : '0';
    }

    private static function semTexto(string $tipo): bool
    {
        return preg_match('/^(tinyint|smallint|mediumint|int|integer|bigint|decimal|numeric|float|double|date|datetime|timestamp|time|year)\b/', $tipo) === 1;
    }

    private static function ehData(string $tipo): bool
    {
        return preg_match('/^(date|datetime|timestamp)\b/', $tipo) === 1;
    }
}
