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
            if (self::bloqueado($campo)) {
                continue;
            }
            // Campos <tabela>A_ vão para a tabela auxiliar no legado; o fx ainda não grava nela.
            if (str_starts_with(strtoupper((string) $id), strtoupper($definicao->tabela) . 'A_')) {
                continue;
            }
            $tipo = isset($campo['type']) ? (string) $campo['type'] : 'text';
            if (!in_array($tipo, self::TIPOS, true)) {
                continue;
            }
            $pares[$id] = self::valor($tipo, $enviados[$id], !array_key_exists('uppercase', $campo));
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

    private const TIPOS = array('text', 'data', 'hidden', 'pesquisa', 'select', 'textarea', 'cep', 'cnpj', 'cpf');

    /**
     * reject é botão ou campo de apoio; disabled e readonly a tela não deixa editar.
     */
    public static function bloqueado(array $campo): bool
    {
        return !empty($campo['reject']) || !empty($campo['disabled']) || !empty($campo['readonly']);
    }

    private static function valor(string $tipo, mixed $enviado, bool $maiusculas): string
    {
        if (is_array($enviado)) {
            return Literal::texto('');
        }
        if ($tipo === 'data') {
            $iso = Validacao::dataIso((string) $enviado);
            return Literal::texto($iso ?? '');
        }
        $texto = trim((string) $enviado);
        if ($tipo === 'cep') {
            $texto = str_replace('-', '', $texto);
        }
        // Como o gerarSQLInsert/Update do legado: maiúsculas, salvo campo que declara 'uppercase'.
        return Literal::texto($maiusculas ? mb_strtoupper($texto, 'UTF-8') : $texto);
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
