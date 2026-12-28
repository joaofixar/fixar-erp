<?php

namespace Fx\Prog\Imp\Di;

use Fx\Dominio\Comex\CustoDaImportacao;
use Fx\Framework\Contexto;

/** O Calcular da D.I. (IMP003.php:113-127): lê, faz a conta (Dominio\Comex\CustoDaImportacao) e grava nos itens. */
final class Calculo
{
    public const FALHA = 'Não foi possível calcular a D.I. Tente de novo.';

    /** O que muda quando o cálculo ficou velho: o custo e o preço da nota. */
    private const CONFERIR = array('T055_Valor_Total_Custo_Final', 'T055_Valor_Total_Preco_Nota_Fiscal');

    public static function gravar(Contexto $contexto, string $di): array
    {
        $banco = $contexto->banco;
        if ($banco === null || !(new Regras())->pertence($contexto, $di)) {
            return array('ok' => false, 'geral' => Regras::SEM_DI);
        }
        if (!$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $calculado = self::calcular($contexto, $di, ' FOR UPDATE');
        if (is_string($calculado)) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => $calculado);
        }
        // O gatilho da T055 refaz a OC do produto a cada item; o cálculo não muda a quantidade.
        $gravou = $banco->executar('SET @disable_trigger = 1') !== false;
        foreach ($calculado['itens'] as $id => $colunas) {
            $gravou = $gravou && $banco->executar(
                'UPDATE T055 SET ' . implode(' = ?, ', array_keys($colunas)) . ' = ? WHERE T055_Id = ? AND T055_T075_Id = ?',
                array(...array_values($colunas), $id, $di)
            ) !== false;
        }
        $religou = $banco->executar('SET @disable_trigger = NULL') !== false;
        if (!$gravou || !$religou || !$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $reais = static fn (string $coluna): string => number_format($calculado['totais'][$coluna] ?? 0, 2, ',', '.');
        return array('ok' => true, 'chave' => $di, 'mensagem' => 'Cálculo concluído: ' . count($calculado['itens']) . ' itens, nota R$ '
            . $reais('T055_Valor_Total_Preco_Nota_Fiscal') . ', custo R$ ' . $reais('T055_Valor_Total_Custo_Final') . '.');
    }

    /** O que está gravado nos itens ainda é o resultado da conta? null = não dá para calcular. */
    public static function emDia(Contexto $contexto, string $di): ?bool
    {
        $gravados = $contexto->banco?->consultar('SELECT T055_Id, ' . implode(', ', self::CONFERIR) . ' FROM T055 WHERE T055_T075_Id = ?', array($di));
        $calculado = self::calcular($contexto, $di);
        if (!is_array($gravados) || is_string($calculado)) {
            return null;
        }
        foreach ($gravados as $item) {
            foreach (self::CONFERIR as $coluna) {
                if (abs((float) $item[$coluna] - ($calculado['itens'][$item['T055_Id']][$coluna] ?? 0.0)) > 0.01) {
                    return false;
                }
            }
        }
        return true;
    }

    /** @return array{itens: array<int|string, array<string, float>>, totais: array<string, float>}|string */
    private static function calcular(Contexto $contexto, string $di, string $travar = ''): array|string
    {
        $linhas = array();
        foreach (array('T075' => 'T075_Id = ?', 'T055' => 'T055_T075_Id = ? ORDER BY T055_Id', 'T168' => 'T168_T075_Id = ? ORDER BY T168_Ordem, T168_Id') as $tabela => $onde) {
            $lidas = $contexto->banco?->consultar('SELECT * FROM ' . $tabela . ' WHERE ' . $onde . $travar, array($di));
            if (!is_array($lidas)) {
                return self::FALHA;
            }
            $linhas[] = $lidas;
        }
        return CustoDaImportacao::calcular($linhas[0][0] ?? array(), $linhas[1], $linhas[2]);
    }
}
