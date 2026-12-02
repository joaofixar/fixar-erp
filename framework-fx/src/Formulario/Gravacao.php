<?php

namespace Fx\Framework\Formulario;

use Fx\Framework\Definicao;
use Fx\Framework\Literal;

final class Gravacao
{
    public static function sql(Definicao $definicao, array $enviados, ?string $acaoId): string
    {
        $pares = array();
        foreach ($definicao->campos as $id => $campo) {
            if (!is_array($campo) || !self::colunaAceita((string) $id) || !array_key_exists($id, $enviados)) {
                continue;
            }
            $tipo = isset($campo['type']) ? (string) $campo['type'] : 'text';
            if ($tipo === 'file') {
                continue;
            }
            if ($tipo !== 'text' && $tipo !== 'data' && $tipo !== 'hidden' && $tipo !== 'pesquisa' && $tipo !== 'select') {
                continue;
            }
            $pares[$id] = self::valor($tipo, $enviados[$id]);
        }
        if ($pares === array() || !self::nomeAceito($definicao->tabela)) {
            return '';
        }
        if ($acaoId === null || $acaoId === '') {
            return 'INSERT INTO ' . $definicao->tabela
                . ' (' . implode(', ', array_keys($pares)) . ')'
                . ' VALUES (' . implode(', ', array_values($pares)) . ')';
        }
        if (!self::colunaAceita($definicao->chave)) {
            return '';
        }
        $atribuicoes = array();
        foreach ($pares as $coluna => $valor) {
            $atribuicoes[] = $coluna . ' = ' . $valor;
        }
        return 'UPDATE ' . $definicao->tabela
            . ' SET ' . implode(', ', $atribuicoes)
            . ' WHERE ' . $definicao->chave . ' = ' . Literal::texto($acaoId);
    }

    private static function valor(string $tipo, mixed $enviado): string
    {
        if (is_array($enviado)) {
            return Literal::texto('');
        }
        if ($tipo === 'data') {
            $iso = Validacao::dataIso((string) $enviado);
            return Literal::texto($iso ?? '');
        }
        return Literal::texto(trim((string) $enviado));
    }

    private static function colunaAceita(string $coluna): bool
    {
        return preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $coluna) === 1;
    }

    private static function nomeAceito(string $nome): bool
    {
        return self::colunaAceita($nome);
    }
}
