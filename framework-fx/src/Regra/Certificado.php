<?php

namespace Fx\Framework\Regra;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;

final class Certificado
{
    public const MENSAGEM = 'Você  não possui permissão para incluir/alterar/excluir produtos';

    public static function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        $operacao = ($pedido->acaoId === null || $pedido->acaoId === '') ? 'incluir' : 'alterar';
        if (self::pode($operacao, $contexto->permissoes, $contexto->preCadastro)) {
            return null;
        }
        return self::MENSAGEM;
    }

    public static function pode(string $operacao, array $permissoes, ?string $preCadastro): bool
    {
        $tem = static function (int $id) use ($permissoes): bool {
            return in_array($id, $permissoes, true);
        };
        if ($operacao === 'incluir') {
            return $tem(186) || $tem(187);
        }
        if ($preCadastro === 'S') {
            return $tem(187);
        }
        return $tem(186);
    }
}
