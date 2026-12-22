<?php

namespace Fx\Framework;

final class Resposta
{
    public function __construct(
        public string $sql,
        public array $colunas,
        public array $erros,
        public string $sqlContagem = '',
        public array $linhas = array(),
        public string $csv = '',
        public ?int $total = null,
        // id da coluna => soma, com o mesmo filtro e sem paginar (colunaTotal).
        public array $totais = array(),
        // A grade pediu filtro e não houve. O desktop mostra sempre o mesmo vazio.
        public bool $pedeFiltro = false,
        // Definicao::contar: o valor do filtro => quantas linhas, com o resto do filtro.
        public array $contagem = array(),
        // O banco interrompeu a consulta (Tela\Base::tempoLimite): as linhas vêm vazias.
        public bool $tempoEsgotado = false,
    ) {
    }
}
