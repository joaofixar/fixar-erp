<?php

namespace Fx\Prog\Ven\Notas;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * Notas Fiscais no desktop novo (o ven003 do Hardness, menu Vendas > Notas Fiscais [16]): por ora só
 * a lista (.scratch/vendas-notas, ticket 01) e, nas marcadas, DANFE, XML, e-mail (ticket 03) e o Cancelar (ticket
 * 04). A ficha e as outras ações (CC-e, inutilizar) vêm nos próximos tickets; até lá a entrada antiga
 * continua no menu ao lado da nova.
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

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return $aba === '' ? Acoes::comandos() : array();
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return Acoes::executar($nome, $contexto, array_map('strval', (array) ($dados['chaves'] ?? array())), $dados);
    }
}
