<?php

namespace Fx\Framework;

final class Contexto
{
    public function __construct(
        public array $camadas = array(),
        public ?\mysqli $conexao = null,
        public array $permissoes = array(),
        public ?string $preCadastro = null,
    ) {
    }
}
