<?php

namespace Fx\Prog\Est\Ordens;

use Fx\Framework\Contexto;

/** O histórico de status de uma OC na T228 (est016GridHistorico, est016/grid.php:1405-1513). */
final class Historico
{
    private const FALHA = 'Não foi possível ler o histórico da ordem de compra.';

    /** @return array{historico: list<array<string, string>>}|array{erro: string}|null */
    public static function daOrdem(Contexto $contexto, array $dados): ?array
    {
        $id = (string) ($dados['id'] ?? '');
        if (!ctype_digit($id)) {
            return null;
        }
        if ($contexto->banco === null) {
            return array('erro' => self::FALHA);
        }
        $linhas = $contexto->banco->consultar(
            'SELECT T228_Data, C007_Primeiro_Nome, T228_Descricao, T228_Observacao FROM T228'
            . ' JOIN T224 ON T224_Id = T228_T224_Id LEFT JOIN C007 ON C007_Id = T228_C007_Id'
            // O legado abre o histórico só de dentro da OC; a rota JSON não, então a OC tem de ser da empresa.
            . ' WHERE T228_T224_Id = ? AND T224_C004_Id = ? ORDER BY T228_Data, T228_Id DESC',
            array($id, (int) $contexto->empresa)
        );
        if (!is_array($linhas)) {
            return array('erro' => self::FALHA);
        }
        return array('historico' => array_map(static fn (array $linha): array => array(
            'data' => (string) ($linha['T228_Data'] ?? ''),
            'usuario' => (string) ($linha['C007_Primeiro_Nome'] ?? ''),
            'descricao' => (string) ($linha['T228_Descricao'] ?? ''),
            'observacao' => (string) ($linha['T228_Observacao'] ?? ''),
        ), $linhas));
    }
}
