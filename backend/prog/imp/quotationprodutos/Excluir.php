<?php

namespace Fx\Prog\Imp\Quotationprodutos;

use Fx\Dominio\Comex\SaldoDaQuotation;
use Fx\Framework\Contexto;
use Fx\Prog\Imp\Didespesas\Lancamento;

/** Excluir os itens marcados (excluirItensMarcados, imp004/form_func-ajax.php:279-300). */
final class Excluir
{
    public const NA_PO = 'o item já está numa PO e não se exclui.';
    public const FALHA = 'Não foi possível excluir os itens. Tente de novo.';

    /** @param mixed $chaves ids da T294, já conferidos por Regras::pertence */
    public static function marcados(Contexto $contexto, mixed $chaves, bool $confirmado): array
    {
        $banco = $contexto->banco;
        $ids = is_array($chaves) ? array_map('intval', $chaves) : array();
        if ($banco === null || $ids === array()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        if (!$confirmado) {
            return array('ok' => false, 'confirmar' => 'Excluir ' . count($ids) . (count($ids) === 1 ? ' item' : ' itens') . ' da Quotation? Não dá para desfazer.');
        }
        if (!$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $linhas = $banco->consultar("SELECT 'fx_quotation_excluir' AS fx_origem, T294.*, EXISTS (SELECT 1 FROM T296 WHERE T296_T294_Id = T294_Id) AS NaPo FROM T294 WHERE T294_Id IN (" . implode(', ', array_fill(0, count($ids), '?')) . ') FOR UPDATE', $ids);
        $motivo = is_array($linhas) && $linhas !== array() ? null : self::FALHA;
        foreach (is_array($linhas) ? $linhas : array() as $linha) {
            $motivo ??= (int) $linha['NaPo'] > 0 ? $linha['T294_Codigo_Produto'] . ': ' . self::NA_PO : null;
        }
        $lista = implode(', ', $ids);
        $passos = $motivo !== null ? array() : array(
            SaldoDaQuotation::devolverAOc('T294_Id IN (' . $lista . ')'),
            'DELETE FROM T294 WHERE T294_Id IN (' . $lista . ')',
            ...Regras::totalizar(implode(', ', array_unique(array_map('intval', array_column($linhas, 'T294_T293_Id'))))),
        );
        foreach ($passos as $passo) {
            $motivo ??= $banco->executar($passo) === false ? self::FALHA : null;
        }
        if ($motivo !== null || !$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => $motivo ?? self::FALHA);
        }
        Lancamento::auditarExclusao($contexto, 'T294', array_map(static fn (array $l): array => array_diff_key($l, array('fx_origem' => 1, 'NaPo' => 1)), $linhas));
        return array('ok' => true, 'chave' => '');
    }
}
