<?php

namespace Fx\Prog\Imp\Compras;

use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Validacao;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** A quantidade a comprar (est019validaQuantidadeComprar, est019/grid_func-ajax.php:1325-1362). Zero volta à sugestão. */
final class Regras extends Base
{
    public const INCLUIR = 'O produto se inclui no cadastro de produtos.';
    public const NEGATIVA = 'Informe zero ou mais.';
    public const MINIMA = 'O valor informado é menor que a quantidade mínima de compra.';
    public const EMBALAGEM = 'O valor informado não é múltiplo da quantidade da embalagem.';
    public const FALHA = 'Não foi possível ler a embalagem do produto.';

    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar('SELECT D009_Id FROM D009 WHERE D009_Id = ? AND D009_C004_Id = ?', array($id, $contexto->empresa)) : null;
        return is_array($linhas) && $linhas !== array();
    }

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return ctype_digit((string) $pedido->acaoId) ? null : self::INCLUIR;
    }

    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $quantidade = (float) (Validacao::convertido('moeda', (string) ($pedido->campos['D009_Quantidade_Comprar'] ?? ''), 2) ?? '0');
        if ($quantidade <= 0) {
            return $quantidade < 0 ? array('D009_Quantidade_Comprar' => self::NEGATIVA) : array();
        }
        $linhas = $contexto->banco?->consultar("SELECT 'fx_embalagem' AS fx_origem, D049_Quantidade_Embalagem_Compra, D049_Quantidade_Minima_Compra FROM D009 JOIN D049 ON D049_Id = D009_D049_Id WHERE D009_Id = ?", array((string) $pedido->acaoId));
        if (!is_array($linhas) || !isset($linhas[0])) {
            return array('D009_Quantidade_Comprar' => self::FALHA);
        }
        if ($quantidade < (float) $linhas[0]['D049_Quantidade_Minima_Compra']) {
            return array('D009_Quantidade_Comprar' => self::MINIMA);
        }
        // Em centésimos: o resto do PHP é inteiro, e o Hardness deixava passar 12,5 numa embalagem de 6.
        $embalagem = (int) round((float) $linhas[0]['D049_Quantidade_Embalagem_Compra'] * 100);
        return $embalagem > 0 && (int) round($quantidade * 100) % $embalagem !== 0 ? array('D009_Quantidade_Comprar' => self::EMBALAGEM) : array();
    }
}
