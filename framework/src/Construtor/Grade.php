<?php

namespace Fx\Framework\Construtor;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Leitor\Programa;

/**
 * Monta a grade de uma tela sem o array solto do grid.php: o resultado é a mesma Definicao que o motor já usa.
 */
final class Grade
{
    public const USE_O_FILTRO = 'Por favor, utilize o filtro.';

    private array $colunas = array();
    private array $filtros = array();
    /** @var list<string> */
    private array $juntas = array();
    /** @var list<string> */
    private array $condicoes = array();
    private string $agrupamento = '';
    private string $ordem = '';
    /** Extra do legado, quando a grade vem do grid.php. */
    private string $extraLegado = '';
    private array $classeLinha = array();
    private array $callbacks = array();
    private string $filtroObrigatorio = '';

    private function __construct(private string $origem)
    {
    }

    public static function de(string $origem): self
    {
        return new self($origem);
    }

    /**
     * Parte do que o grid.php do legado declara, para a tela ajustar. Só para a migração.
     *
     * shortcut: juntar/onde/agrupar/ordenar não se somam ao extra do legado; quando a tela precisar, ela vira nativa.
     */
    public static function doLegado(string $arquivo, string $case, Contexto $contexto): self
    {
        $capturado = Programa::capturar($contexto->raiz, $arquivo, $case, null, $contexto->g());
        $grade = new self((string) ($capturado['from'] ?? ''));
        $grade->colunas = is_array($capturado['grid'] ?? null) ? array_values($capturado['grid']) : array();
        $grade->filtros = is_array($capturado['gridFiltro'] ?? null) ? $capturado['gridFiltro'] : array();
        $grade->extraLegado = Programa::texto((string) ($capturado['extra'] ?? ''));
        // O legado aceita true (texto padrão) ou o próprio texto, com mais de 2 letras (interfaceUsuario.php:940).
        $obrigatorio = $capturado['filtroObrigatorio'] ?? null;
        if (is_string($obrigatorio) && strlen($obrigatorio) > 2) {
            $grade->filtroObrigatorio($obrigatorio);
        } elseif ($obrigatorio === true) {
            $grade->filtroObrigatorio();
        }
        return $grade;
    }

    /** Coluna do SELECT; $opcoes leva as chaves do legado (colunaAlinhar, callback...). */
    public function coluna(string $valor, string $titulo, array $opcoes = array()): self
    {
        $this->colunas[] = array('colunaValor' => $valor, 'colunaTitulo' => $titulo) + $opcoes;
        return $this;
    }

    /** Coluna que vai no SELECT mas não aparece (ex.: a que decide a cor da linha). */
    public function oculta(string $valor): self
    {
        return $this->coluna($valor, '', array('colunaExibir' => false));
    }

    /** Só estas colunas aparecem; as demais seguem no SELECT, ocultas. */
    public function manter(array $valores): self
    {
        foreach ($this->colunas as $indice => $coluna) {
            if (is_array($coluna) && !in_array($coluna['colunaValor'] ?? '', $valores, true)) {
                $this->colunas[$indice]['colunaExibir'] = false;
            }
        }
        return $this;
    }

    /**
     * Filtro de texto, número ou data. "A, B" procura o valor em qualquer uma das colunas.
     */
    public function filtro(string $colunas, string $titulo, string $tipo = 'texto'): self
    {
        $this->filtros[$colunas] = array('titulo' => $titulo, 'tipo' => $tipo);
        return $this;
    }

    /**
     * Filtro de escolha por igualdade; a primeira opção (vazia) não filtra.
     *
     * @param array<string, string> $opcoes valor => texto
     */
    public function filtroEscolha(string $coluna, string $titulo, array $opcoes, string $todos = 'TODOS'): self
    {
        $lista = array(array('title' => $todos, 'value' => ''));
        foreach ($opcoes as $valor => $texto) {
            $lista[] = array('title' => $texto, 'value' => (string) $valor);
        }
        $this->filtros[$coluna] = array('titulo' => $titulo, 'tipo' => 'select', 'select' => $lista);
        return $this;
    }

    /** A lista só consulta depois que a pessoa preenche algum filtro. */
    public function filtroObrigatorio(string $texto = self::USE_O_FILTRO): self
    {
        $this->filtroObrigatorio = $texto;
        return $this;
    }

    /** Filtro de busca (lupa): escolhe um registro de outra tela ("cad/clientes") e filtra pelo id dele. */
    public function filtroBusca(string $coluna, string $titulo, string $rota): self
    {
        $this->filtros[$coluna] = array('titulo' => $titulo, 'tipo' => 'busca', 'busca' => $rota);
        return $this;
    }

    public function juntar(string $juncao): self
    {
        $this->juntas[] = $juncao;
        return $this;
    }

    public function onde(string $condicao): self
    {
        $this->condicoes[] = $condicao;
        return $this;
    }

    public function agrupar(string $colunas): self
    {
        $this->agrupamento = $colunas;
        return $this;
    }

    public function ordenar(string $colunas): self
    {
        $this->ordem = $colunas;
        return $this;
    }

    /** @param array<string, string> $classes valor da coluna => classe CSS da linha */
    public function corDaLinha(string $coluna, array $classes): self
    {
        $this->classeLinha[$coluna] = $classes;
        return $this;
    }

    /** Coluna livre: callable(array $linha, string $divId): string, ligada pelo 'callback' da coluna. */
    public function celula(string $nome, callable $html): self
    {
        $this->callbacks[$nome] = $html;
        return $this;
    }

    public function definicao(): Definicao
    {
        $definicao = Definicao::grade($this->colunas, $this->origem, $this->extra(), $this->filtros);
        $definicao->classeLinha = $this->classeLinha;
        $definicao->callbacks = $this->callbacks;
        $definicao->filtroObrigatorio = $this->filtroObrigatorio;
        return $definicao;
    }

    private function extra(): string
    {
        if ($this->extraLegado !== '') {
            return $this->extraLegado;
        }
        $partes = $this->juntas;
        if ($this->condicoes !== array()) {
            $partes[] = 'WHERE ' . implode(' AND ', $this->condicoes);
        }
        if ($this->agrupamento !== '') {
            $partes[] = 'GROUP BY ' . $this->agrupamento;
        }
        if ($this->ordem !== '') {
            $partes[] = 'ORDER BY ' . $this->ordem;
        }
        return implode("\n", $partes);
    }
}
