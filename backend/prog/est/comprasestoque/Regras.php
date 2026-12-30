<?php

namespace Fx\Prog\Est\Comprasestoque;

use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Validacao;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * Só a Qtde comprar se altera (est009/grid.php:66; configuracoes/D009.php:197). Zero volta à sugestão. O mínimo e a embalagem
 * só se conferem na compra internacional (est019/grid_func-ajax.php:1325), como no Hardness.
 */
final class Regras extends Base
{
    public const RECUSA = 'A ficha só consulta. Marcar, calcular e gerar são comandos da lista.';
    public const NEGATIVA = 'Informe zero ou mais.';

    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar("SELECT 'fx_estoque_pertence' AS fx_origem, D009_Id FROM D009 WHERE D009_Id = ? AND D009_C004_Id = ?", array($id, $contexto->empresa)) : null;
        return is_array($linhas) && $linhas !== array();
    }

    /** Marcar e calcular já filtram pela empresa, e o calcular diz quantos ficaram de fora. */
    public function pertenceNaAba(Contexto $contexto, string $id, string $aba): bool
    {
        return true;
    }

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return ctype_digit((string) $pedido->acaoId) ? null : self::RECUSA;
    }

    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $quantidade = (float) (Validacao::convertido('moeda', (string) ($pedido->campos['D009_Quantidade_Comprar'] ?? ''), 2) ?? '0');
        return $quantidade < 0 ? array('D009_Quantidade_Comprar' => self::NEGATIVA) : array();
    }
}
