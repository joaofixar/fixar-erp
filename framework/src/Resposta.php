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
        // id da coluna => soma, com o mesmo filtro e sem paginar (colunaTotal).
        public array $totais = array(),
        // A grade pediu filtro e não houve: o texto a mostrar no lugar das linhas.
        public string $pedeFiltro = '',
    ) {
    }
}
