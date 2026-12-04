<?php

namespace Fx\Prog\Cad\D024;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Literal;

/**
 * CNPJ e CPF da D024: a conta dos dígitos verificadores e a procura de quem já usa o documento.
 * A conta é a do legado (src/hardness3/bibliotecas/restricoes.php:101-148 para o CNPJ, que já
 * aceita letras nas doze primeiras posições, e 156-213 para o CPF).
 */
final class Documento
{
    public const CNPJ_INVALIDO = 'O CNPJ é inválido.';
    public const CPF_INVALIDO = 'O CPF é inválido.';

    /** Só letras e números, em maiúsculas: o documento sem a pontuação. */
    public static function limpo(string $valor): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $valor));
    }

    /** null = válido; texto = o que há de errado. */
    public static function cnpj(string $valor): ?string
    {
        $limpo = self::limpo($valor);
        if (strlen($limpo) !== 14) {
            return 'O CNPJ tem 14 posições: 00.000.000/0000-00.';
        }
        if (preg_match('/^[A-Z0-9]{12}[0-9]{2}$/', $limpo) !== 1) {
            return 'No CNPJ, os dois últimos caracteres são números.';
        }
        if ($limpo === '00000000000000') {
            return self::CNPJ_INVALIDO;
        }
        $pesos = array(6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2);
        $soma1 = 0;
        $soma2 = 0;
        for ($i = 0; $i < 12; $i++) {
            // Letra vale o código ASCII menos 48, como o dígito (restricoes.php:101-104).
            $posicao = ord($limpo[$i]) - 48;
            $soma1 += $posicao * $pesos[$i + 1];
            $soma2 += $posicao * $pesos[$i];
        }
        $resto = $soma1 % 11;
        $digito1 = $resto < 2 ? 0 : 11 - $resto;
        $resto = ($soma2 + $digito1 * $pesos[12]) % 11;
        $digito2 = $resto < 2 ? 0 : 11 - $resto;
        return (int) $limpo[12] === $digito1 && (int) $limpo[13] === $digito2 ? null : self::CNPJ_INVALIDO;
    }

    /** null = válido; texto = o que há de errado. */
    public static function cpf(string $valor): ?string
    {
        $limpo = (string) preg_replace('/\D/', '', $valor);
        if (strlen($limpo) !== 11) {
            return 'O CPF tem 11 números: 000.000.000-00.';
        }
        // Os que passam na conta e o legado recusa (restricoes.php:171-173).
        if ($limpo === '12345678909' || preg_match('/^(\d)\1{10}$/', $limpo) === 1) {
            return self::CPF_INVALIDO;
        }
        for ($digito = 9; $digito <= 10; $digito++) {
            $soma = 0;
            for ($i = 0; $i < $digito; $i++) {
                $soma += (int) $limpo[$i] * ($digito + 1 - $i);
            }
            $resto = $soma % 11;
            if ((int) $limpo[$digito] !== ($resto > 1 ? 11 - $resto : 0)) {
                return self::CPF_INVALIDO;
            }
        }
        return null;
    }

    /**
     * Quem já usa o documento, fora o próprio registro. O legado compara o texto exato na tabela
     * inteira, sem olhar flag nem ativo (rDuplicidade, restricoes.php:74-94); aqui a pontuação não
     * conta, para "12.345.678/0001-95" e "12345678000195" serem o mesmo documento.
     * O ativo vem primeiro: havendo um ativo e um inativo, a pessoa é levada ao ativo.
     *
     * @return array<string, mixed>|null
     */
    public static function dono(?Conexao $banco, string $coluna, string $valor, ?string $acaoId): ?array
    {
        $limpo = self::limpo($valor);
        if ($banco === null || $limpo === '' || !in_array($coluna, array('D024_Cnpj', 'D024_Cpf'), true)) {
            return null;
        }
        $sql = 'SELECT D024_Id, D024_Nome_Empresa, D024_Flag_Cliente, D024_Flag_Fornecedor, D024_Flag_Ativo'
            . ' FROM D024'
            . " WHERE REPLACE(REPLACE(REPLACE(UPPER(" . $coluna . "), '.', ''), '/', ''), '-', '') = " . Literal::texto($limpo);
        if ($acaoId !== null && ctype_digit($acaoId)) {
            $sql .= ' AND D024_Id <> ' . $acaoId;
        }
        $linhas = $banco->consultar($sql . " ORDER BY (D024_Flag_Ativo = 'S') DESC, D024_Id LIMIT 1");
        return is_array($linhas) && isset($linhas[0]) && is_array($linhas[0]) ? $linhas[0] : null;
    }
}
