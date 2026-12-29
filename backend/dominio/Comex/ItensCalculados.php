<?php

namespace Fx\Dominio\Comex;

use Closure;
use Fx\Framework\Banco\Conexao;

/** Grava nos itens da D.I. (T055) ou da PO (T296) o que a conta (CustoDaImportacao) devolveu, e diz se o gravado ainda vale. */
final class ItensCalculados
{
    /**
     * @param Closure(): (array{itens: array<int|string, array<string, float>>, totais: array<string, float>}|string) $calcular lê com trava; texto = o motivo da recusa
     * @return array{itens: array<int|string, array<string, float>>, totais: array<string, float>}|string|false false: falhou e desfez
     */
    public static function gravar(Conexao $banco, string $tabela, string $colunaDoPai, string $pai, Closure $calcular): array|string|false
    {
        if (!$banco->iniciar()) {
            return false;
        }
        $calculado = $calcular();
        if (is_string($calculado)) {
            $banco->desfazer();
            return $calculado;
        }
        // O gatilho da tabela refaz a OC do produto a cada item; o cálculo não muda a quantidade.
        $gravou = $banco->executar('SET @disable_trigger = 1') !== false;
        foreach ($calculado['itens'] as $id => $colunas) {
            $gravou = $gravou && $banco->executar(
                'UPDATE ' . $tabela . ' SET ' . implode(' = ?, ', array_keys($colunas)) . ' = ? WHERE ' . $tabela . '_Id = ? AND ' . $colunaDoPai . ' = ?',
                array(...array_values($colunas), $id, $pai)
            ) !== false;
        }
        $religou = $banco->executar('SET @disable_trigger = NULL') !== false;
        if (!$gravou || !$religou || !$banco->confirmar()) {
            $banco->desfazer();
            return false;
        }
        return $calculado;
    }

    /**
     * @param list<array<string, mixed>> $gravados as linhas do banco
     * @param array<int|string, array<string, float>> $calculados por id do item
     */
    public static function emDia(array $gravados, array $calculados, string $chave): bool
    {
        foreach ($gravados as $item) {
            foreach ($calculados[$item[$chave]] as $coluna => $valor) {
                if (abs((float) ($item[$coluna] ?? 0) - $valor) > 0.01) {
                    return false;
                }
            }
        }
        return true;
    }

    /** @param array{itens: array<mixed>, totais: array<string, float>} $calculado */
    public static function mensagem(array $calculado, string $tabela): string
    {
        $reais = static fn (string $coluna): string => number_format($calculado['totais'][$tabela . $coluna] ?? 0, 2, ',', '.');
        return 'Cálculo concluído: ' . count($calculado['itens']) . ' itens, nota R$ ' . $reais('_Valor_Total_Preco_Nota_Fiscal') . ', custo R$ ' . $reais('_Valor_Total_Custo_Final') . '.';
    }
}
