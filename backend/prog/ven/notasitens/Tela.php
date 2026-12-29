<?php

namespace Fx\Prog\Ven\Notasitens;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;
use Fx\Prog\Ven\Notas\Tela as Notas;

/**
 * Os produtos da nota (o ven003GridProdutos do Hardness, src/hardness3/prog/ven/ven003/grid.php:893).
 * Só existe como lista filha de ven/notas, com o formulário ao lado; na nota travada é consulta.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return Notas::PERMISSAO;
    }

    public function titulo(): string
    {
        return 'Produto da nota';
    }

    public function nome(): string
    {
        return 'Produtos da nota';
    }

    public function travaCampos(): bool
    {
        return true;
    }

    public function exclui(): bool
    {
        return true;
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return $aba === '' ? array(Locacao::declaracao()) : array();
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return $nome === Locacao::NOME
            ? Locacao::executar($contexto, array_map('strval', (array) ($dados['chaves'] ?? array())), is_scalar($dados['locacao'] ?? null) ? trim((string) $dados['locacao']) : '')
            : null;
    }
}
