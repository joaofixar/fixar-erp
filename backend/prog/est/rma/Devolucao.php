<?php

namespace Fx\Prog\Est\Rma;

use Fx\Framework\Contexto;

/**
 * A conferência do botão Gerar Nota de Devolução (ven003/grid_func-ajax.php:507-604).
 * ValidarRNC do Hardness devolve sempre verdadeiro (VEN003.php:209-211). A nota fiscal em si
 * abre a janela da nota de venda, que continua no Hardness.
 */
final class Devolucao
{
    public const SEM_QUANTIDADE = 'Preencha a quantidade dos produtos que serão devolvidos.';

    public const CLIENTES = 'Notas fiscais com clientes diferentes! As notas devem ser do mesmo cliente.';

    /** @return array{ok: bool, geral?: string} */
    public static function conferir(Contexto $contexto, string $nota, bool $recebida): array
    {
        $banco = $contexto->banco;
        $nota = trim($nota);
        if ($banco === null || $nota === '') {
            return array('ok' => false, 'geral' => self::SEM_QUANTIDADE);
        }
        $linhas = $banco->consultar(self::itens($recebida), array($nota, (string) $contexto->empresa));
        if (!is_array($linhas) || $linhas === array()) {
            return array('ok' => false, 'geral' => self::SEM_QUANTIDADE);
        }
        $cliente = null;
        foreach ($linhas as $linha) {
            if (!is_array($linha)) {
                continue;
            }
            $deste = (string) ($linha['D024_Id'] ?? '');
            if ($cliente === null) {
                $cliente = $deste;
            } elseif ($cliente !== $deste) {
                return array('ok' => false, 'geral' => self::CLIENTES);
            }
            $item = (string) ($linha[$recebida ? 'T014_Id' : 'T008_Id'] ?? '');
            $saldo = $banco->consultar(self::jaGerada($recebida), array($item));
            $ja = is_array($saldo) && isset($saldo[0]) ? ($saldo[0]['quantidadeJaGerada'] ?? null) : null;
            if ($ja === null || $ja === '') {
                continue;
            }
            $origem = (float) ($linha[$recebida ? 'T014_Quantidade' : 'T008_Quantidade'] ?? 0);
            $devolvendo = (float) ($linha[$recebida ? 'T014_Quantidade_Devolucao' : 'T008_Quantidade_Devolucao'] ?? 0);
            if ($origem - (float) $ja - $devolvendo < 0) {
                $codigo = (string) ($linha['D001_Codigo_Produto'] ?? '');
                $notas = (string) (is_array($saldo[0] ?? null) ? ($saldo[0]['notas'] ?? '') : '');
                return array('ok' => false, 'geral' => "A quantidade total do código {$codigo} ultrapassou a quantidade da nota de origem Já geradas as notas {$notas} com quantidade total de {$ja}.");
            }
        }
        return array('ok' => true);
    }

    private static function itens(bool $recebida): string
    {
        if ($recebida) {
            return 'SELECT T014_Id, T014_Quantidade, T014_Quantidade_Devolucao, T013_D024_Id AS D024_Id, D001_Codigo_Produto'
                . ' FROM T014'
                . ' LEFT JOIN D009 ON D009_Id = T014_D009_Id'
                . ' LEFT JOIN D049 ON D049_Id = D009_D049_Id'
                . ' LEFT JOIN D001 ON D001_Id = D049_D001_Id'
                . ' LEFT JOIN T013 ON T013_Id = T014_T013_Id'
                . " WHERE T013_Numero_Nota_Fiscal = ? AND T013_C004_Id = ? AND T013_Flag_Cancelada != 'S'"
                . ' AND T014_Quantidade_Devolucao > 0';
        }
        return 'SELECT T008_Id, T008_Quantidade, T008_Quantidade_Devolucao, T007_D024_Id AS D024_Id, D001_Codigo_Produto'
            . ' FROM T008'
            . ' LEFT JOIN D009 ON D009_Id = T008_D009_Id'
            . ' LEFT JOIN D049 ON D049_Id = D009_D049_Id'
            . ' LEFT JOIN D001 ON D001_Id = D049_D001_Id'
            . ' LEFT JOIN T007 ON T007_Id = T008_T007_Id'
            . " WHERE T007_Numero_Nota_Fiscal = ? AND T007_C004_Id = ? AND T007_Flag_Cancelada != 'S'"
            . ' AND T008_Quantidade_Devolucao > 0';
    }

    private static function jaGerada(bool $recebida): string
    {
        $ligacao = $recebida ? 'T008_T014_Id = ?' : 'T008_T008_Id = ?';
        $extra = $recebida ? " AND T007_Flag_Inutilizado != 'S'" : '';
        return 'SELECT SUM(T008_Quantidade) AS quantidadeJaGerada, GROUP_CONCAT(T007_Numero_Nota_Fiscal SEPARATOR \', \') AS notas'
            . ' FROM T008 LEFT JOIN T007 ON T007_Id = T008_T007_Id'
            . " WHERE {$ligacao} AND T007_Flag_Cancelada != 'S'{$extra} /* fx_devolucao_saldo */";
    }
}
