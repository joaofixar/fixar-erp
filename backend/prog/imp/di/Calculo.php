<?php

namespace Fx\Prog\Imp\Di;

use Fx\Dominio\Comex\CustoDaImportacao;
use Fx\Framework\Contexto;

/** O Calcular da D.I. (IMP003.php:113-127): lê, faz a conta (Dominio\Comex\CustoDaImportacao) e grava nos itens. */
final class Calculo
{
    public const FALHA = 'Não foi possível calcular a D.I. Tente de novo.';

    /** O Hardness calcula mesmo depois da nota ou do estoque (content.php:82); aqui, só com a pessoa avisada. */
    public static function gravar(Contexto $contexto, string $di, bool $confirmado): array
    {
        $banco = $contexto->banco;
        if ($banco === null || !(new Regras())->pertence($contexto, $di)) {
            return array('ok' => false, 'geral' => Regras::SEM_DI);
        }
        $aviso = $confirmado ? null : Regras::fechada($contexto, $di, 'Os valores dos itens vão mudar, mas a D.I.');
        if ($aviso !== null) {
            return $aviso === Regras::FALHA ? array('ok' => false, 'geral' => $aviso) : array('ok' => false, 'confirmar' => $aviso . ' Calcular mesmo assim?');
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

    /** O que está gravado nos itens ainda é o resultado da conta? Se ela recusa a D.I., não. */
    public static function emDia(Contexto $contexto, string $di): bool
    {
        $calculado = self::calcular($contexto, $di);
        if (is_string($calculado)) {
            return false;
        }
        foreach ($calculado['gravados'] as $item) {
            foreach ($calculado['itens'][$item['T055_Id']] as $coluna => $valor) {
                if (abs((float) ($item[$coluna] ?? 0) - $valor) > 0.01) {
                    return false;
                }
            }
        }
        return true;
    }

    /** @return array{itens: array<int|string, array<string, float>>, totais: array<string, float>, gravados: list<array<string, mixed>>}|string o cálculo e os itens lidos */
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
        $calculado = CustoDaImportacao::calcular($linhas[0][0] ?? array(), $linhas[1], $linhas[2]);
        return is_string($calculado) ? $calculado : array('gravados' => $linhas[1]) + $calculado;
    }
}
