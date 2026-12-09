<?php

namespace Fx\Prog\Fis\Cfop;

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
        return $erros;
    }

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
