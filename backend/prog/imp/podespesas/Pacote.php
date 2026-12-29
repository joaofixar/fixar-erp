<?php

namespace Fx\Prog\Imp\Podespesas;

use Fx\Dominio\Comex\Compra;
use Fx\Framework\Contexto;
use Fx\Prog\Imp\Didespesas\Lancamento;

/**
 * O pacote de despesas da PO (incluirPacoteDespesaPO, IMP005.php:2779-2857) ou da Quotation: um só por documento (T295_D190_Id). O novo tira as
 * despesas do anterior e deixa as lançadas à mão. Entra depois delas; o Hardness repetia a ordem.
 */
final class Pacote
{
    /** @param string $pacote o id, ou 0 para ficar sem pacote */
    public static function trocar(Compra $compra, Contexto $contexto, string $id, string $pacote, bool $confirmado): array
    {
        $banco = $contexto->banco;
        if ($banco === null || !$compra->pertence($contexto, $id)) {
            return array('ok' => false, 'geral' => $compra->naoEncontrada());
        }
        if (!ctype_digit($pacote)) {
            return array('ok' => false, 'erros' => array('pacote' => Lancamento::SEM_PACOTE));
        }
        $n = $compra->traduzir(...);
        $entra = (int) $pacote > 0;
        $valores = $entra ? Lancamento::doPacote($banco, $pacote) : array();
        $saem = $banco->consultar($n('SELECT * FROM T300 WHERE T300_T295_Id = ? AND T300_D190_Id > 0'), array($id));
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
            array($n('UPDATE T295 SET T295_D190_Id = ? WHERE T295_Id = ?'), array($entra ? $pacote : null, $id)),
            array($n('DELETE FROM T300 WHERE T300_T295_Id = ? AND T300_D190_Id > 0'), array($id)),
            array($n('UPDATE T300 JOIN (SELECT T300_Id AS fx_id, ROW_NUMBER() OVER (ORDER BY T300_Ordem, T300_Id) AS fx_ordem FROM T300 WHERE T300_T295_Id = ?) AS fila ON fx_id = T300_Id SET T300_Ordem = fx_ordem'), array($id)),
        );
        if ($entra) {
            $colunas = array_diff(Lancamento::DO_PACOTE, array('Flag_Base_Rateio'));
            $passos[] = array(
                $n('INSERT INTO T300 (T300_T295_Id, T300_D190_Id, T300_Ordem, T300_D191_Id, T300_') . implode($n(', T300_'), $colunas) . ')'
                . $n(' SELECT ?, D192_D190_Id, IFNULL((SELECT MAX(A.T300_Ordem) FROM T300 AS A WHERE A.T300_T295_Id = ?), 0) + ROW_NUMBER() OVER (ORDER BY D192_Ordem, D192_Id), D192_D191_Id, D192_')
                . implode(', D192_', $colunas) . ' FROM D192 WHERE D192_D190_Id = ?',
                array($id, $id, $pacote),
            );
        }
        $formulas = Lancamento::formulas($valores);
        $resposta = Lancamento::gravar($contexto, $id, $passos, ($entra ? 'Despesas incluídas: ' . count($valores) . '.' : $compra->nome() . ' sem pacote de despesas.')
            . ($formulas === array() ? '' : ' Por fórmula, sem cálculo aqui: ' . implode(', ', $formulas) . '. Troque por valor fixo.'));
        if ($resposta['ok']) {
            Lancamento::auditarExclusao($contexto, $n('T300'), $saem);
        }
        return $resposta;
    }
}
