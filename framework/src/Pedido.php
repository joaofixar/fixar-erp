<?php

namespace Fx\Framework;

final class Pedido
{
    public function __construct(
        public string $rota,
        public array $filtro = array(),
        public array $campos = array(),
        public ?string $acaoId = null,
        public int $pagina = 1,
        public int $tamanho = 0,
        public bool $exportar = false,
        public string $divId = '',
    ) {
    }
}
