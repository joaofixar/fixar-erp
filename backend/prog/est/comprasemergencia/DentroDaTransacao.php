<?php

namespace Fx\Prog\Est\Comprasemergencia;

use Fx\Framework\Banco\Conexao;

/**
 * A conexão de quem já abriu a transação: quem a recebe pode iniciar, confirmar e desfazer, mas só o dono
 * decide. Sem ela, o START TRANSACTION de Cotacoes\Gerar confirmaria sozinho a OC anterior.
 */
final class DentroDaTransacao implements Conexao
{
    public function __construct(private Conexao $banco)
    {
    }

    public function consultar(string $sql, array $valores = array()): array|false
    {
        return $this->banco->consultar($sql, $valores);
    }

    public function executar(string $sql, array $valores = array()): string|false
    {
        return $this->banco->executar($sql, $valores);
    }

    public function erro(): string
    {
        return $this->banco->erro();
    }

    public function iniciar(): bool
    {
        return true;
    }

    public function confirmar(): bool
    {
        return true;
    }

    public function desfazer(): bool
    {
        return true;
    }
}
