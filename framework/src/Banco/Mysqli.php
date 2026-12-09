<?php

namespace Fx\Framework\Banco;

final class Mysqli implements Conexao
{
    public function __construct(private \mysqli $conexao)
    {
        \mysqli_report(MYSQLI_REPORT_OFF);
    }

    public function consultar(string $sql, array $valores = array()): array|false
    {
        $resultado = $this->rodar($sql, $valores);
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

    public function executar(string $sql, array $valores = array()): string|false
    {
        $resultado = $this->rodar($sql, $valores);
        if ($resultado === false) {
            return false;
        }
        if ($resultado instanceof \mysqli_result) {
            $resultado->free();
        }
        return (string) $this->conexao->insert_id;
    }

    /** Sem valores, o SQL vai como veio (as chamadas de antes); com valores, preparado. */
    private function rodar(string $sql, array $valores): \mysqli_result|bool
    {
        if ($valores === array()) {
            return $this->conexao->query($sql);
        }
        $texto = array_map(static fn ($valor) => $valor === null ? null : (string) $valor, array_values($valores));
        return $this->conexao->execute_query($sql, $texto);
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
