<?php

namespace Fx\Prog\Ven\Crm;

use Fx\Dominio\Fiscal\ImpostosDosItens;
use Fx\Framework\Contexto;

/**
 * Depois de gravar o cabeçalho ou mexer num item, os impostos dos itens e os totais são refeitos
 * no servidor (Fx\Dominio\Fiscal\ImpostosDosItens) e as parcelas acompanham o total final. Toma o
 * lugar da ponte com o Atualizar Alíquotas do legado (aliquotas-legado.ts) e do recalcularParcelas
 * que o navegador chamava em seguida.
 */
final class Recalculo
{
    public static function documento(Contexto $contexto, array $dados): array
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return Apoio::geral(Apoio::FALHA);
        }
        $tipo = ($dados['tipo'] ?? '') === 'pedido' ? 'pedido' : 'orcamento';
        $id = Apoio::id((string) ($dados['chave'] ?? ''));
        $pai = $tipo === 'pedido' ? 'T005' : 'T003';
        $linhas = $id === '' ? array() : $banco->consultar('SELECT ' . $pai . '_C004_Id AS empresa FROM ' . $pai . ' WHERE ' . $pai . '_Id = ?', array($id));
        if ($linhas === false) {
            return Apoio::geral(Apoio::FALHA);
        }
        if (!isset($linhas[0]) || (string) ($linhas[0]['empresa'] ?? '') !== (string) $contexto->empresa) {
            return Apoio::geral(Apoio::NAO_ACHADO);
        }
        $config = array();
        foreach (array('precopadraoVendaProduto', 'calcularVolumePedido', 'atualizarAliquotaUnidadeProduto', 'ratearFreteVendaNoCusto') as $chave) {
            $config[$chave] = (string) $contexto->configuracao($chave);
        }
        $falha = ImpostosDosItens::recalcular($banco, $tipo, $id, $config);
        if ($falha !== null) {
            return Apoio::geral('Impostos: ' . $falha);
        }
        $parcelas = Parcelas::recalcular($contexto, array('chave' => $id, 'tipo' => $tipo));
        if (empty($parcelas['ok'])) {
            return Apoio::geral('Parcelas: ' . (string) ($parcelas['geral'] ?? Apoio::FALHA));
        }
        return Apoio::ok($id);
    }
}
