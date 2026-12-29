<?php

namespace Fx\Prog\Imp\Quotationoc;

use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Validacao;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

final class Regras extends Base
{
    public const INCLUIR = 'Os itens entram pela ordem de compra.';

    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar('SELECT T225_Id FROM T225 JOIN T224 ON T224_Id = T225_T224_Id WHERE T225_Id = ? AND T224_C004_Id = ?', array($id, $contexto->empresa)) : null;
        return is_array($linhas) && $linhas !== array();
    }

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return ctype_digit((string) $pedido->acaoId) ? null : self::INCLUIR;
    }

    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $quantidade = (float) (Validacao::convertido('moeda', (string) ($pedido->campos['T225_Quantidade_Dividir'] ?? ''), 2) ?? '0');
        $linhas = $contexto->banco?->consultar("SELECT 'fx_disponivel_da_oc' AS fx_origem, " . Grade::DISPONIVEL . ' AS Disponivel FROM T225 WHERE T225_Id = ?', array((string) $pedido->acaoId));
        if (!is_array($linhas) || $quantidade < 0) {
            return array('T225_Quantidade_Dividir' => is_array($linhas) ? 'Informe uma quantidade positiva.' : Trazer::FALHA);
        }
        return $quantidade > (float) ($linhas[0]['Disponivel'] ?? 0) ? array('T225_Quantidade_Dividir' => ucfirst(Trazer::ACIMA)) : array();
    }
}
