<?php

namespace Fx\Prog\Imp\Poanalise;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Prog\Imp\Po\Status;

/** Aprovar e negar a PO (imp005AprovarPO e imp005NaoLiberarPedido, IMP005.php:2652-2718). */
final class Analise
{
    public const SEM_MOTIVO = 'Preencha o campo Motivo.';
    public const FORA_DA_ANALISE = 'não está mais em análise. Atualize a lista.';

    public static function aprovar(Contexto $contexto, string $po): array
    {
        return self::decidir($contexto, $po, 3, "T295_Flag_Status_Liberacao = '2', T295_Liberou_Alcada_Valor_Total = T295_Valor_Total, T295_Liberou_Alcada_Observacao_Nao_Liberado = ''");
    }

    public static function negar(Contexto $contexto, string $po, string $motivo): array
    {
        return self::decidir($contexto, $po, 2, "T295_Flag_Status_Liberacao = '3', T295_Liberou_Alcada_Observacao_Nao_Liberado = " . Literal::texto($motivo), array('T295_Liberou_Alcada_Observacao_Nao_Liberado' => $motivo));
    }

    /**
     * O limite se confere com a PO travada: o valor conferido é o que fica aprovado.
     *
     * shortcut: duas aprovações da mesma pessoa no mesmo instante não somam uma à outra no mês; travar a C007 dela se
     * a aprovação passar a ter volume.
     *
     * @param array<string, string> $auditar
     */
    private static function decidir(Contexto $contexto, string $po, int $status, string $colunas, array $auditar = array()): array
    {
        return Status::naTransacao($contexto, $po, $status, static function (array $atual) use ($contexto, $po, $status, $colunas): string|array|false {
            if ((string) $atual['T295_Flag_Status'] !== '1') {
                return 'PO ' . $po . ': ' . self::FORA_DA_ANALISE;
            }
            $recusa = $status === 3 ? Alcada::recusa($contexto, $po) : null;
            if ($recusa !== null) {
                return $recusa === false ? false : 'PO ' . $po . ': ' . $recusa;
            }
            return array_merge(
                array(Status::mudar($po, $status, ', T295_Liberou_Alcada_C007_Id = ' . $contexto->usuario . ', T295_Liberou_Alcada_Data = NOW(), ' . $colunas)),
                // A que voltou para análise já com D.I. ou sem saldo não fica como só aprovada.
                $status === 3 ? Status::refazer($po) : array(),
            );
        }, $auditar);
    }
}
