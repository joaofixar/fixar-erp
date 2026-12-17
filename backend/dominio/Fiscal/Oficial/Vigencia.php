<?php

declare(strict_types=1);

namespace Fx\Dominio\Fiscal\Oficial;

use Fx\Framework\Banco\Conexao;

/**
 * Aplica uma lista nova sobre uma tabela com vigência (inicio, fim; fim NULL = vigente) sem
 * apagar o passado: chave nova entra; chave com valor diferente encerra a linha vigente no dia
 * anterior à vigência nova e abre outra; chave que sumiu da lista é encerrada. Quando a linha
 * nova começa no mesmo dia ou antes da vigente, é correção: troca no lugar. Sem gravar, só conta
 * (o impacto que o importador mostra antes de aplicar).
 */
final class Vigencia
{
    /**
     * @param list<string> $chave colunas que identificam a linha (ex.: codigo)
     * @param list<string> $valores colunas comparadas (ex.: descricao)
     * @param list<array<string, string>> $linhas a lista nova; cada linha pode trazer o próprio 'inicio'
     * @param string $vigencia data (AAAA-MM-DD) em que a lista nova passa a valer
     * @param array<string, string|int> $filtro colunas fixas do recorte (ex.: empresa 0), gravadas nas novas
     * @return array{novas: int, mudadas: int, encerradas: int, iguais: int, exemplos: list<string>}|string
     */
    public static function aplicar(Conexao $banco, string $tabela, array $chave, array $valores, array $linhas, string $vigencia, array $filtro = array(), bool $gravar = false, int $importacao = 0): array|string
    {
        $onde = 'fim IS NULL';
        $parametros = array();
        foreach ($filtro as $coluna => $valor) {
            $onde .= ' AND ' . $coluna . ' = ?';
            $parametros[] = $valor;
        }
        $atuais = $banco->consultar('SELECT id, inicio, ' . implode(', ', array_merge($chave, $valores)) . ' FROM ' . $tabela . ' WHERE ' . $onde, $parametros);
        if ($atuais === false) {
            return 'não leu ' . $tabela . ': ' . $banco->erro();
        }
        $vigentes = array();
        foreach ($atuais as $atual) {
            $vigentes[self::chave($atual, $chave)] = $atual;
        }
        $r = array('novas' => 0, 'mudadas' => 0, 'encerradas' => 0, 'iguais' => 0, 'exemplos' => array());
        $vistas = array();
        foreach ($linhas as $linha) {
            $k = self::chave($linha, $chave);
            if (isset($vistas[$k])) {
                continue;
            }
            $vistas[$k] = true;
            $inicio = (string) ($linha['inicio'] ?? '') !== '' ? (string) $linha['inicio'] : $vigencia;
            $atual = $vigentes[$k] ?? null;
            if ($atual === null) {
                $r['novas']++;
                self::exemplo($r, 'nova ' . $k . ': ' . self::texto($linha, $valores));
                if ($gravar && !self::inserir($banco, $tabela, $chave, $valores, $linha, $filtro, $inicio, $importacao)) {
                    return 'não gravou ' . $tabela . ': ' . $banco->erro();
                }
                continue;
            }
            if (self::texto($atual, $valores) === self::texto($linha, $valores)) {
                $r['iguais']++;
                continue;
            }
            $r['mudadas']++;
            self::exemplo($r, 'mudou ' . $k . ': ' . self::texto($atual, $valores) . ' → ' . self::texto($linha, $valores));
            if (!$gravar) {
                continue;
            }
            if ($inicio <= (string) $atual['inicio']) {
                $sets = implode(', ', array_map(static fn (string $c): string => $c . ' = ?', $valores));
                $novo = array_map(static fn (string $c): string => (string) ($linha[$c] ?? ''), $valores);
                if ($banco->executar('UPDATE ' . $tabela . ' SET ' . $sets . ', importacao = ? WHERE id = ?', array_merge($novo, array($importacao, $atual['id']))) === false) {
                    return 'não gravou ' . $tabela . ': ' . $banco->erro();
                }
                continue;
            }
            if (!self::encerrar($banco, $tabela, $atual, $inicio)
                || !self::inserir($banco, $tabela, $chave, $valores, $linha, $filtro, $inicio, $importacao)) {
                return 'não gravou ' . $tabela . ': ' . $banco->erro();
            }
        }
        foreach ($vigentes as $k => $atual) {
            if (isset($vistas[$k])) {
                continue;
            }
            $r['encerradas']++;
            self::exemplo($r, 'saiu ' . $k . ': ' . self::texto($atual, $valores));
            if ($gravar && !self::encerrar($banco, $tabela, $atual, $vigencia)) {
                return 'não gravou ' . $tabela . ': ' . $banco->erro();
            }
        }
        return $r;
    }

    /** A linha vale até o dia anterior a $novoInicio (nunca antes do próprio início). */
    private static function encerrar(Conexao $banco, string $tabela, array $atual, string $novoInicio): bool
    {
        $fim = date('Y-m-d', (int) strtotime($novoInicio . ' -1 day'));
        if ($fim < (string) $atual['inicio']) {
            $fim = (string) $atual['inicio'];
        }
        return $banco->executar('UPDATE ' . $tabela . ' SET fim = ? WHERE id = ?', array($fim, $atual['id'])) !== false;
    }

    /**
     * @param list<string> $chave
     * @param list<string> $valores
     * @param array<string, string> $linha
     * @param array<string, string|int> $filtro
     */
    private static function inserir(Conexao $banco, string $tabela, array $chave, array $valores, array $linha, array $filtro, string $inicio, int $importacao): bool
    {
        $colunas = array_merge(array_keys($filtro), $chave, $valores, array('inicio', 'importacao'));
        $dados = array_merge(
            array_values($filtro),
            array_map(static fn (string $c): string => (string) ($linha[$c] ?? ''), array_merge($chave, $valores)),
            array($inicio, $importacao),
        );
        return $banco->executar('INSERT INTO ' . $tabela . ' (' . implode(', ', $colunas) . ') VALUES (' . implode(', ', array_fill(0, count($colunas), '?')) . ')', $dados) !== false;
    }

    /** @param array<string, mixed> $linha @param list<string> $colunas */
    private static function chave(array $linha, array $colunas): string
    {
        return implode('/', array_filter(array_map(static fn (string $c): string => (string) ($linha[$c] ?? ''), $colunas), static fn (string $v): bool => $v !== ''));
    }

    /** @param array<string, mixed> $linha @param list<string> $colunas */
    private static function texto(array $linha, array $colunas): string
    {
        return implode(' | ', array_map(static fn (string $c): string => trim((string) ($linha[$c] ?? '')), $colunas));
    }

    /** @param array{novas: int, mudadas: int, encerradas: int, iguais: int, exemplos: list<string>} $r */
    private static function exemplo(array &$r, string $texto): void
    {
        if (count($r['exemplos']) < 15) {
            $r['exemplos'][] = mb_strimwidth($texto, 0, 160, '…');
        }
    }
}
