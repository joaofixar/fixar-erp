<?php

namespace Fx\Framework;

final class Resposta
{
    public function __construct(
        public string $sql,
        public array $colunas,
        public array $erros,
        public string $sqlContagem = '',
        public array $comandos = array(),
        public array $linhas = array(),
        public string $csv = '',
        public ?int $total = null,
    ) {
    }
}
