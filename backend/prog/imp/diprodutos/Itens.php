<?php

namespace Fx\Prog\Imp\Diprodutos;

use DomainException;
use Fx\Framework\Banco\Conexao;
use Fx\Prog\Imp\Gerardi\Gerar;

/** O que o XML e o CSV têm em comum ao incluir os itens da D.I. */
final class Itens
{
    /**
     * Inclui o item com os totais dele, dentro da transação de quem chama.
     *
     * @param array<string, mixed> $campos coluna da T055 => valor
     * @return string|null o id, ou null se o banco recusou
     */
    public static function incluir(Conexao $banco, array $campos): ?string
    {
        // T055_D024_Id sai certo dos totais; aqui, só porque a coluna não tem padrão.
        $campos += array_fill_keys(array('T055_D024_Id', ...Gerar::ZERADAS), 0);
        $id = $banco->executar('INSERT INTO T055 (' . implode(', ', array_keys($campos)) . ') VALUES (' . implode(', ', array_fill(0, count($campos), '?')) . ')', array_values($campos));
        return $id !== false && (int) $id > 0 && $banco->executar(Regras::totais((string) (int) $id)) !== false ? (string) $id : null;
    }

    /** O D005_Id da NCM, com ou sem pontos, ou null. */
    public static function ncm(Conexao $banco, string $ncm): ?int
    {
        $linhas = self::linhas(
            $banco,
            "SELECT 'fx_di_ncm' AS fx_origem, D005_Id FROM D005 WHERE REPLACE(REPLACE(D005_Classificacao_Fiscal, '.', ''), ' ', '') = ? ORDER BY D005_Id LIMIT 1",
            array(str_replace(array('.', ' '), '', $ncm))
        );
        return isset($linhas[0]) ? (int) $linhas[0]['D005_Id'] : null;
    }

    /** A consulta que falhou não pode passar por "não está no cadastro". @return list<array<string, mixed>> */
    public static function linhas(Conexao $banco, string $sql, array $valores): array
    {
        $linhas = $banco->consultar($sql, $valores);
        if (!is_array($linhas)) {
            throw new DomainException('Não foi possível consultar o cadastro. Nada foi importado.');
        }
        return $linhas;
    }
}
