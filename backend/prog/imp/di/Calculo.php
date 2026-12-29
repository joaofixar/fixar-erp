<?php

namespace Fx\Prog\Imp\Di;

use Fx\Dominio\Comex\CustoDaImportacao;
use Fx\Dominio\Comex\ItensCalculados;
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
        $calculado = ItensCalculados::gravar($banco, 'T055', 'T055_T075_Id', $di, static fn (): array|string => self::calcular($contexto, $di, ' FOR UPDATE'));
        return is_array($calculado)
            ? array('ok' => true, 'chave' => $di, 'mensagem' => ItensCalculados::mensagem($calculado, 'T055'))
            : array('ok' => false, 'geral' => $calculado ?: self::FALHA);
    }

    /** O que está gravado nos itens ainda é o resultado da conta? Se ela recusa a D.I., não. */
    public static function emDia(Contexto $contexto, string $di): bool
    {
        $calculado = self::calcular($contexto, $di);
        return is_array($calculado) && ItensCalculados::emDia($calculado['gravados'], $calculado['itens'], 'T055_Id');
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
