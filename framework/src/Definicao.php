<?php

namespace Fx\Framework;

final class Definicao
{
    public function __construct(
        public string $tipo,
        public array $colunas = array(),
        public string $origem = '',
        public string $extra = '',
        public array $filtros = array(),
        public string $tabela = '',
        public string $chave = '',
        public array $campos = array(),
        public mixed $travar = null,
        public array $comandos = array(),
        public array $callbacks = array(),
        // coluna => valor => classe CSS da linha (o gridLinha do legado).
        public array $classeLinha = array(),
        // campo do formulário => array('coluna' => ..., 'campo' => ...): opções filtradas por outro campo.
        public array $dependencias = array(),
        // Texto que a grade mostra no lugar das linhas enquanto nenhum filtro foi preenchido; vazio = livre.
        public string $filtroObrigatorio = '',
        // Condição fixa da grade, fora do filtro da pessoa: a lista filha só vê os registros do pai.
        public string $vinculo = '',
    ) {
    }

    public static function grade(array $colunas, string $origem, string $extra = '', array $filtros = array()): self
    {
        return new self(tipo: 'grade', colunas: $colunas, origem: $origem, extra: $extra, filtros: $filtros);
    }

    public static function formulario(string $tabela, string $chave, array $campos): self
    {
        return new self(tipo: 'formulario', tabela: $tabela, chave: $chave, campos: $campos);
    }
}
