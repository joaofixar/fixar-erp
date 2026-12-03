<?php

namespace Fx\Framework\Banco;

final class Mysqli implements Conexao
{
    public function __construct(private \mysqli $conexao)
    {
        \mysqli_report(MYSQLI_REPORT_OFF);
    }

    public function consultar(string $sql): array|false
    {
        $resultado = $this->conexao->query($sql);
        if ($resultado === false) {
            return false;
        }
        if ($resultado === true) {
            return array();
        }
        $linhas = $resultado->fetch_all(MYSQLI_ASSOC);
        $resultado->free();
        return is_array($linhas) ? $linhas : array();
    }

    public function executar(string $sql): string|false
    {
        if ($this->conexao->query($sql) === false) {
            return false;
        }
        return (string) $this->conexao->insert_id;
    }

    public function erro(): string
    {
        return $this->conexao->error;
    }

    public function iniciar(): bool
    {
        return $this->conexao->begin_transaction();
    }

    public function confirmar(): bool
    {
        return $this->conexao->commit();
    }

    public function desfazer(): bool
    {
        return $this->conexao->rollback();
    }
}
