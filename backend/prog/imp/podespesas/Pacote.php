<?php

namespace Fx\Prog\Imp\Podespesas;

use Fx\Framework\Contexto;
use Fx\Prog\Imp\Didespesas\Lancamento;
use Fx\Prog\Imp\Po\Regras as DaPo;

/**
 * O pacote de despesas da PO (incluirPacoteDespesaPO, IMP005.php:2779-2857): um só por PO (T295_D190_Id). O novo tira as
 * despesas do anterior e deixa as lançadas à mão. Entra depois delas; o Hardness repetia a ordem.
 */
final class Pacote
{
    /** @param string $pacote o id, ou 0 para ficar sem pacote */
    public static function trocar(Contexto $contexto, string $po, string $pacote, bool $confirmado): array
    {
        $banco = $contexto->banco;
        if ($banco === null || !(new DaPo())->pertence($contexto, $po)) {
            return array('ok' => false, 'geral' => DaPo::SEM_PO);
        }
        if (!ctype_digit($pacote)) {
            return array('ok' => false, 'erros' => array('pacote' => Lancamento::SEM_PACOTE));
        }
        $entra = (int) $pacote > 0;
        $valores = $entra ? Lancamento::doPacote($banco, $pacote) : array();
        $saem = $banco->consultar('SELECT * FROM T300 WHERE T300_T295_Id = ? AND T300_D190_Id > 0', array($po));
        if (!is_array($valores) || !is_array($saem)) {
            return array('ok' => false, 'geral' => Lancamento::FALHA);
        }
        if ($entra && $valores === array()) {
            return array('ok' => false, 'erros' => array('pacote' => Lancamento::PACOTE_VAZIO));
        }
        if ($saem !== array() && !$confirmado) {
            return array('ok' => false, 'confirmar' => 'Excluir as despesas do pacote atual (' . count($saem) . ')' . ($entra ? ' e incluir o novo' : '') . '? As lançadas à mão ficam. Não dá para desfazer.');
        }
        // A PO vai primeiro: trava a troca simultânea, que tira o que esta incluiu em vez de repetir o pacote.
        $passos = array(
            array('UPDATE T295 SET T295_D190_Id = ? WHERE T295_Id = ?', array($entra ? $pacote : null, $po)),
            array('DELETE FROM T300 WHERE T300_T295_Id = ? AND T300_D190_Id > 0', array($po)),
            array('UPDATE T300 JOIN (SELECT T300_Id AS fx_id, ROW_NUMBER() OVER (ORDER BY T300_Ordem, T300_Id) AS fx_ordem FROM T300 WHERE T300_T295_Id = ?) AS fila ON fx_id = T300_Id SET T300_Ordem = fx_ordem', array($po)),
        );
        if ($entra) {
            $colunas = array_diff(Lancamento::DO_PACOTE, array('Flag_Base_Rateio'));
            $passos[] = array(
                'INSERT INTO T300 (T300_T295_Id, T300_D190_Id, T300_Ordem, T300_D191_Id, T300_' . implode(', T300_', $colunas) . ')'
                . ' SELECT ?, D192_D190_Id, IFNULL((SELECT MAX(A.T300_Ordem) FROM T300 AS A WHERE A.T300_T295_Id = ?), 0) + ROW_NUMBER() OVER (ORDER BY D192_Ordem, D192_Id), D192_D191_Id, D192_'
                . implode(', D192_', $colunas) . ' FROM D192 WHERE D192_D190_Id = ?',
                array($po, $po, $pacote),
            );
        }
        $formulas = Lancamento::formulas($valores);
        $resposta = Lancamento::gravar($contexto, $po, $passos, ($entra ? 'Despesas incluídas: ' . count($valores) . '.' : 'PO sem pacote de despesas.')
            . ($formulas === array() ? '' : ' Por fórmula, sem cálculo aqui: ' . implode(', ', $formulas) . '. Troque por valor fixo.'));
        if ($resposta['ok']) {
            Lancamento::auditarExclusao($contexto, 'T300', $saem);
        }
        return $resposta;
    }
}
