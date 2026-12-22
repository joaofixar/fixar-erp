<?php

namespace Fx\Prog\Fin\Projecao;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** A projeção nasce do Recalcular; aqui só se altera a linha da empresa. */
final class Regras extends Base
{
    private bool $valorEditado = false;

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return ($pedido->acaoId ?? '') === '' ? 'A projeção nasce do Recalcular; aqui só se altera o valor, o grupo DRE e o Confirmado.' : null;
    }

    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar('SELECT T018_Id FROM T018 WHERE T018_Id = ? AND T018_C004_Id = ?', array($id, $contexto->empresa)) : null;
        return is_array($linhas) && $linhas !== array();
    }

    /**
     * Guarda se o valor veio sem o Confirmado, para o depoisDeAlterar da mesma gravação.
     * shortcut: o gatilho não recebe o pedido; se a Regras ganhar o pedido no depoisDeAlterar, tirar o estado.
     */
    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $this->valorEditado = array_key_exists('T018_Valor', $pedido->campos) && !array_key_exists('T018_Flag_Confirmado', $pedido->campos);
        return array();
    }

    /** O atualizaFlagConfirmado do legado: valor editado confirma a linha, e zero a desconfirma. */
    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        return $this->valorEditado ? array("UPDATE T018 SET T018_Flag_Confirmado = IF(T018_Valor = 0, 'N', 'S') WHERE T018_Id = " . Literal::texto($id)) : array();
    }
}
