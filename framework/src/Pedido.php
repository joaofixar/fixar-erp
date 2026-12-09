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
        // A coluna pela qual a pessoa ordenou: o id dela, com "-" na frente quando é decrescente.
        public string $ordem = '',
        // Colunas do CSV, já na ordem de quem exporta. Vazio: as visíveis, na ordem da tela.
        public array $colunasExportar = array(),
    ) {
    }
}
