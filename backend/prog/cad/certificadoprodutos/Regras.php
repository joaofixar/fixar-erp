<?php

namespace Fx\Prog\Cad\Certificadoprodutos;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;
use Fx\Prog\Cad\Cad007\Regras as DoCertificado;

/**
 * Mexer nos produtos pede a 186 ou a 187, como incluir certificado. O legado não confere nada
 * no cad007FormItens.
 */
final class Regras extends Base
{
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return DoCertificado::pode('incluir', $contexto->permissoes, null) ? null : DoCertificado::MENSAGEM;
    }

    public function recusaExcluir(Contexto $contexto, string $id): ?string
    {
        return DoCertificado::pode('incluir', $contexto->permissoes, null) ? null : DoCertificado::MENSAGEM;
    }
}
