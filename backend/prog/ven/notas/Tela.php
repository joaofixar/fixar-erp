<?php

namespace Fx\Prog\Ven\Notas;

use Fx\Framework\Tela\Base;

/**
 * Notas Fiscais no desktop novo (o ven003 do Hardness, menu Vendas > Notas Fiscais [16]): por ora só
 * a lista (.scratch/vendas-notas, ticket 01). A ficha e as ações (DANFE, XML, e-mail, CC-e, cancelar,
 * inutilizar) vêm nos próximos tickets; até lá a entrada antiga continua no menu ao lado da nova.
 */
final class Tela extends Base
{
    public const PERMISSAO = 16;

    public function permissao(): ?int
    {
        return self::PERMISSAO;
    }

    public function nome(): string
    {
        return 'Notas Fiscais';
    }

    public function titulo(): string
    {
        return 'Nota fiscal';
    }

    /** O Incluir do legado (nota sem pedido) segue na Notas Fiscais antiga (spec, pergunta 2). */
    public function inclui(): bool
    {
        return false;
    }
}
