<?php

namespace Fx\Framework\Construtor;

use Fx\Framework\Definicao;

/**
 * Monta a grade de uma tela sem o array solto do grid.php: o resultado é a mesma Definicao que o motor já usa.
 */
final class Grade
{
    private array $colunas = array();
    private array $filtros = array();
    /** @var list<string> */
    private array $juntas = array();
    /** @var list<string> */
    private array $condicoes = array();
    private string $agrupamento = '';
    private string $ordem = '';
    private bool $filtroObrigatorio = false;
    private array $contar = array();
    private array $marcacao = array();
    private ?\Closure $conforme = null;

    private function __construct(private string $origem)
    {
    }

    public static function de(string $origem): self
    {
        return new self($origem);
    }

    /** Coluna do SELECT; $opcoes leva as chaves do legado (colunaAlinhar, tipo, estreita...). */
    public function coluna(string $valor, string $titulo, array $opcoes = array()): self
    {
        $this->colunas[] = array('colunaValor' => $valor, 'colunaTitulo' => $titulo) + $opcoes;
        return $this;
    }

    /**
     * A coluna de marcação (S/N) cujo valor mora numa tabela de ligação com o registro pai: a caixa
     * do perfil em cada opção do menu (C030 entre C021 e C029). A lista só serve como filha
     * (Tela\Filha), que liga $tabela pela coluna $linha (= a chave desta grade) e $pai (= o
     * registro pai). $copias recebem o pai também, na linha incluída (C030_Id_Perfil).
     * A gravação é POST marcar/ (Servico\Marcacao).
     */
    public function marcacao(string $coluna, string $titulo, string $tabela, string $linha, string $pai, array $copias = array()): self
    {
        $this->marcacao = array('coluna' => $coluna, 'tabela' => $tabela, 'linha' => $linha, 'pai' => $pai, 'copias' => array_values($copias));
        return $this->coluna($coluna, $titulo);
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
    /**
     * $rapida: a busca rápida da barra procura nas colunas deste filtro (sem nenhum marcado, nos
     * dois primeiros de texto). $coluna: o id da coluna da grade embaixo da qual a caixa fica;
     * sem ele, vale a coluna com a mesma expressão, e o filtro sem coluna vai para Mais filtros.
     */
    public function filtro(string $colunas, string $titulo, string $tipo = 'texto', bool $rapida = false, string $coluna = ''): self
    {
        $this->filtros[$colunas] = array('titulo' => $titulo, 'tipo' => $tipo) + ($rapida ? array('rapida' => true) : array()) + ($coluna !== '' ? array('coluna' => $coluna) : array());
        return $this;
    }

    /**
     * Filtro de escolha por igualdade; a primeira opção (vazia) não filtra.
     *
     * @param array<string, string> $opcoes valor => texto
     */
    public function filtroEscolha(string $coluna, string $titulo, array $opcoes, string $todos = 'TODOS', string $colunaDaGrade = ''): self
    {
        $lista = array(array('title' => $todos, 'value' => ''));
        foreach ($opcoes as $valor => $texto) {
            $lista[] = array('title' => $texto, 'value' => (string) $valor);
        }
        $this->filtros[$coluna] = array('titulo' => $titulo, 'tipo' => 'select', 'select' => $lista);
        // A caixa embaixo de outra coluna da grade (ADR 0059): o status que a grade mostra por CASE.
        if ($colunaDaGrade !== '') {
            $this->filtros[$coluna]['coluna'] = $colunaDaGrade;
        }
        return $this;
    }

    /** A lista só consulta depois que a pessoa preenche algum filtro. A frase fica no desktop. */
    public function filtroObrigatorio(): self
    {
        $this->filtroObrigatorio = true;
        return $this;
    }

    /** Filtro de busca (lupa): escolhe um registro de outra tela ("cad/clientes") e filtra pelo id dele. */
    public function filtroBusca(string $coluna, string $titulo, string $rota): self
    {
        $this->filtros[$coluna] = array('titulo' => $titulo, 'tipo' => 'busca', 'busca' => $rota);
        return $this;
    }

    /**
     * Filtro que não vira WHERE: a tela o lê em conforme(). $opcoes vazias: caixa de texto, número
     * ou data; com opções, escolha, e $todos é o texto do vazio.
     *
     * @param array<string, string> $opcoes valor => texto
     */
    public function parametro(string $nome, string $titulo, string $tipo = 'texto', array $opcoes = array(), string $todos = 'TODOS'): self
    {
        $opcoes === array() ? $this->filtro($nome, $titulo, $tipo) : $this->filtroEscolha($nome, $titulo, $opcoes, $todos);
        $this->filtros[$nome]['parametro'] = true;
        return $this;
    }

    /**
     * A lista pedida com filtro usa a definição que $montar devolve para os valores dele
     * (nome do filtro => o que a pessoa escreveu, sem conferir).
     *
     * @param \Closure(array<string, mixed>): Definicao $montar
     */
    public function conforme(\Closure $montar): self
    {
        $this->conforme = $montar;
        return $this;
    }

    public function juntar(string $juncao): self
    {
        $this->juntas[] = $juncao;
        return $this;
    }

    /** A condição vazia não entra: a tela que só às vezes filtra passa ''. */
    public function onde(string $condicao): self
    {
        if (trim($condicao) !== '') {
            $this->condicoes[] = $condicao;
        }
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

    /**
     * A lista mostra, acima da grade, quantos registros há em cada valor do filtro $filtro (uma
     * coluna só, já declarada em filtro() ou filtroEscolha()), com o resto do filtro aplicado.
     * O clique filtra por ele. $tons: o rótulo => o tom da bolinha, como os tons da coluna.
     */
    public function contarPor(string $filtro, array $tons = array()): self
    {
        $this->contar = array('filtro' => $filtro, 'tons' => $tons);
        return $this;
    }

    public function definicao(): Definicao
    {
        $definicao = Definicao::grade($this->colunas, $this->origem, $this->extra(), $this->filtros);
        $definicao->filtroObrigatorio = $this->filtroObrigatorio;
        $definicao->marcacao = $this->marcacao;
        $definicao->contar = $this->contar;
        $definicao->conforme = $this->conforme;
        return $definicao;
    }

    private function extra(): string
    {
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
