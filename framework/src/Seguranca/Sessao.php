<?php

namespace Fx\Framework\Seguranca;

/**
 * A sessão que o login do Hardness grava (src/hardness3/outros/login/index.php). O framework só lê;
 * o login dele é o ticket 35 (ADR 0023). O perfil vem pronto, sem recalcular pela C019.
 */
final readonly class Sessao
{
    private function __construct(
        public int $empresa,
        public int $usuario,
        public int $perfil,
        public int $alcada,
    ) {
    }

    /** @param array<string, mixed> $sessao o $_SESSION do Hardness */
    public static function doLegado(array $sessao): self
    {
        return new self(
            (int) ($sessao['Empresa_Atual'] ?? 0),
            (int) ($sessao['Usuario_Atual'] ?? 0),
            (int) ($sessao['Perfil_Usuario'] ?? 0),
            (int) ($sessao['nivelAlcadaUsuarioSistema'] ?? 0),
        );
    }

    public function temEmpresa(): bool
    {
        return $this->empresa > 0;
    }
}
