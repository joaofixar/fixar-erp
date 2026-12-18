<?php

namespace Fx\Prog\Fin\Receber;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * O título nasce na nota (VEN012::gerarNFContas) ou pelo comando Incluir título, e anda pelos
 * comandos (Comandos.php). A ficha só altera o que o Formulario tem: a previsão de recebimento,
 * pela célula da lista. Só abre título da empresa (e da carteira do vendedor).
 */
final class Regras extends Base
{
    public const SO_CONSULTA = 'O título nasce na nota ou pelo Incluir título; aqui ele se baixa, estorna, cancela e muda a previsão de recebimento.';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return ($pedido->acaoId ?? '') === '' ? self::SO_CONSULTA : null;
    }

    public function pertence(Contexto $contexto, string $id): bool
    {
        return Titulos::titulo($contexto, $id) !== null;
    }
}
