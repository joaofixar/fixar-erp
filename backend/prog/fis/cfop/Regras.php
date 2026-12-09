<?php

namespace Fx\Prog\Fis\Cfop;

use Fx\Dominio\Fiscal\ReformaTributaria;
use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * As regras da D006 (src/hardness3/configuracoes/D006.php). Os obrigatórios fixos estão no
 * Formulario. Não vieram:
 * - a regra da CST na NF-e 1.10 (D006.php:74-81), que termina em $retorno = true e nunca recusa;
 * - os triggers vazios (insertBefore, updateBefore, deleteBefore, deleteAfter).
 */
final class Regras extends Base
{
    /** D006.php:109-120: a conta é obrigatória para pagar e receber; o centro de custos, para pagar. */
    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $geraContas = (string) ($pedido->campos['D006_Flag_Gera_Contas'] ?? '');
        $erros = array();
        if (in_array($geraContas, array('P', 'R'), true) && self::vazio($pedido->campos['D006_D014_Id'] ?? '')) {
            $erros['D006_D014_Id'] = 'Preencha o campo.';
        }
        if ($geraContas === 'P' && self::vazio($pedido->campos['D006_D073_Id'] ?? '')) {
            $erros['D006_D073_Id'] = 'Preencha o campo.';
        }
        // A Reforma: a CST tem de estar no catálogo, e a classificação tem de ser dela. Vazio passa.
        $reforma = new ReformaTributaria();
        foreach (self::REFORMA as $cstCampo => [$classificacaoCampo]) {
            $cst = trim((string) ($pedido->campos[$cstCampo] ?? ''));
            $classificacao = trim((string) ($pedido->campos[$classificacaoCampo] ?? ''));
            if ($cst !== '' && !$reforma->existeCst($cst)) {
                $erros[$cstCampo] = 'CST fora da tabela oficial da Reforma.';
            } elseif ($classificacao !== '' && !$reforma->pertence($classificacao, $cst)) {
                $erros[$classificacaoCampo] = 'A classificação não é da CST escolhida.';
            }
        }
        return $erros;
    }

    /**
     * As alíquotas da Reforma, só de conferência (form.php:836-863): saem da classificação de cada par.
     * Ao sair de um campo, a classificação que não é da CST (a pessoa trocou a CST) volta a vazio, e as
     * alíquotas a zero. Na gravação ($campo vazio) ela fica, para o erros() recusar.
     */
    public function calcular(Contexto $contexto, array $valores, string $campo): array
    {
        $reforma = new ReformaTributaria();
        $saida = array();
        foreach (self::REFORMA as $cstCampo => [$classificacaoCampo, $sufixo]) {
            $classificacao = trim((string) ($valores[$classificacaoCampo] ?? ''));
            if ($classificacao !== '' && !$reforma->pertence($classificacao, trim((string) ($valores[$cstCampo] ?? '')))) {
                $classificacao = '';
                if ($campo !== '') {
                    $saida[$classificacaoCampo] = '';
                }
            }
            foreach ($reforma->aliquotas($classificacao) as $chave => $valor) {
                $saida['fx_' . self::ALIQUOTAS[$chave] . $sufixo] = number_format($valor, 2, ',', '');
            }
        }
        return array('valores' => $saida);
    }

    /** CST => array(classificação, sufixo dos campos de conferência). */
    private const REFORMA = array(
        'D006_Situacao_Tributaria_CBS_IBS' => array('D006_Classificacao_Tributaria_CBS_IBS', ''),
        'D006_Situacao_Tributaria_CBS_IBS_Regular' => array('D006_Classificacao_Tributaria_CBS_IBS_Regular', '_Regular'),
    );

    /** A chave do catálogo => o campo fx_ da ficha. */
    private const ALIQUOTAS = array(
        'aliquotaCbs' => 'Aliquota_CBS',
        'percentualReducaoCbs' => 'Reducao_CBS',
        'percentualDiferimentoCbs' => 'Diferimento_CBS',
        'aliquotaIbsUf' => 'Aliquota_IBS_UF',
        'percentualReducaoIbsUf' => 'Reducao_IBS_UF',
        'percentualDiferimentoIbsUf' => 'Diferimento_IBS_UF',
        'aliquotaIbsMunicipal' => 'Aliquota_IBS_Municipal',
        'percentualReducaoIbsMunicipal' => 'Reducao_IBS_Municipal',
        'percentualDiferimentoIbsMunicipal' => 'Diferimento_IBS_Municipal',
    );

    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return array(self::tipo($id));
    }

    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        return array(self::tipo($id));
    }

    /**
     * O insertAfter e o updateAfter (D006.php:128-158 e 161-191) gravam o D006_Tipo_CFOP pelo tipo,
     * que outras telas filtram (cad061, ven001…). O legado compara OS e OE com 'O' e nunca acerta:
     * essas ficam vazias, e aqui também.
     */
    private static function tipo(string $id): string
    {
        return "UPDATE D006 SET D006_Tipo_CFOP = CASE D006_Flag_Venda_Compra_Outros"
            . " WHEN 'V' THEN 'VENDA' WHEN 'C' THEN 'COMPRA' WHEN 'T' THEN 'TRANSFERÊNCIA'"
            . " WHEN 'DV' THEN 'DEVOLUÇÃO VENDA' WHEN 'DC' THEN 'DEVOLUÇÃO COMPRA' ELSE '' END"
            . ' WHERE D006_Id = ' . (int) $id;
    }

    private static function vazio(mixed $valor): bool
    {
        return is_array($valor) || trim((string) $valor) === '';
    }
}
