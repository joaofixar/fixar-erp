<?php

namespace Fx\Framework\Formulario;

use Fx\Framework\Literal;

/**
 * Registro na T162 no formato do mysql_query do legado: campo => [antes, depois], serializado e comprimido.
 */
final class Auditoria
{
    public static function alterados(array $antes, array $depois): array
    {
        $alterados = array();
        foreach ($depois as $campo => $valor) {
            $anterior = $antes[$campo] ?? null;
            if ($anterior != $valor) {
                $alterados[$campo] = array($anterior, $valor);
            }
        }
        return $alterados;
    }

    public static function sql(
        string $acao,
        string $tabela,
        string $id,
        array $alterados,
        string $query,
        int $usuario,
        string $ip,
        array $segredos = array(),
    ): string {
        // O campo segredo (Construtor\Formulario::segredo) não vai para a T162: nem no antes/depois,
        // nem no texto do SQL. $segredos: coluna => o literal SQL gravado ('' quando não veio).
        foreach ($segredos as $coluna => $literal) {
            if (isset($alterados[$coluna])) {
                $alterados[$coluna] = array_map(static fn (mixed $valor): ?string => $valor === null ? null : '***', $alterados[$coluna]);
            }
            if ($literal !== '') {
                $query = str_replace($literal, "'***'", $query);
            }
        }
        if (!in_array($acao, array('I', 'U', 'D'), true) || preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $tabela) !== 1) {
            return '';
        }
        return 'INSERT INTO T162 (T162_C007_Id, T162_Acao, T162_Query, T162_DataHora, T162_Tabela,'
            . ' T162_TempoExecucao, T162_Registro_Id, T162_Registro, T162_IP) VALUES ('
            . $usuario . ', '
            . Literal::texto($acao) . ', '
            . Literal::texto($query . ' | fx') . ', '
            . Literal::texto(date('Y-m-d H:i:s')) . ', '
            . Literal::texto($tabela) . ', '
            . '0, '
            . (ctype_digit($id) ? $id : '0') . ', '
            . 'COMPRESS(' . Literal::texto(serialize($alterados)) . '), '
            . Literal::texto(substr($ip, 0, 15)) . ')';
    }
}
