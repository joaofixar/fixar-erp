<?php

namespace Fx\Framework\Banco;

interface Conexao
{
    /**
     * @return array<int, array<string, mixed>>|false
     */
    public function consultar(string $sql): array|false;

    public function executar(string $sql): string|false;

    public function erro(): string;

    public function iniciar(): bool;

    public function confirmar(): bool;

    public function desfazer(): bool;
}
