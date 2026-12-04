<?php

namespace Fx\Prog\Cad\D024;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Formulario\Documento as Conta;
use Fx\Framework\Literal;

/** A procura de quem já usa o CNPJ ou o CPF na D024. A conta dos dígitos é do framework. */
final class Documento
{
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
        $limpo = Conta::limpo($valor);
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
