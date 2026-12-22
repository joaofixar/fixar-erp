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
        // campo do formulário => array('coluna' => ..., 'campo' => ...) ou array('campo' => ..., 'opcoes' => Closure):
        // opções filtradas por outro campo.
        public array $dependencias = array(),
        // A lista só consulta depois que a pessoa preenche algum filtro. A frase fica no desktop.
        public bool $filtroObrigatorio = false,
        // Condição fixa da grade, fora do filtro da pessoa: a lista filha só vê os registros do pai.
        public string $vinculo = '',
        // Formulário: tabela ligada => condição da ligação, na ordem do JOIN (Formulario\Tabelas).
        public array $ligadas = array(),
        // Grade: a coluna de marcação (Construtor\Grade::marcacao, Servico\Marcacao), com 'valorPai'
        // quando a lista é servida como filha.
        public array $marcacao = array(),
        // Grade: a contagem por valor de um filtro (Construtor\Grade::contarPor): array('filtro' =>
        // a chave do filtro, 'tons' => texto => tom). A lista mostra quantos há em cada valor.
        public array $contar = array(),
        // Grade: refaz a definição com os valores do filtro (Construtor\Grade::conforme), quando eles
        // mudam a consulta por dentro, e não só o WHERE.
        public ?\Closure $conforme = null,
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
