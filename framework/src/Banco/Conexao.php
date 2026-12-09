<?php

namespace Fx\Framework\Banco;

/**
 * $valores: um por ?, na ordem, e vão ao banco separados do SQL (prepared statement), sem escape.
 * Todo valor que vem de fora (pedido, arquivo, outra tabela) entra assim no SQL novo.
 * null vira NULL; o resto vai como texto e o banco converte. Por isso o LIMIT não aceita ?.
 */
interface Conexao
{
    /**
     * @param list<string|int|float|null> $valores
     * @return array<int, array<string, mixed>>|false
     */
    public function consultar(string $sql, array $valores = array()): array|false;

    /** @param list<string|int|float|null> $valores */
    public function executar(string $sql, array $valores = array()): string|false;

    public function erro(): string;

    public function iniciar(): bool;

    public function confirmar(): bool;

    public function desfazer(): bool;
}
