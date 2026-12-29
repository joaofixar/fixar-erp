<?php

namespace Fx\Framework\Tela;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Literal;
use Fx\Framework\Pedido;
use Fx\Framework\Servico\Marcacao;

/**
 * A tela filha servida pela rota do pai (filha/{nome}/{id do pai}/...): a mesma tela, recortada
 * pelo registro do pai. A lista só vê os registros dele, o formulário grava a coluna do pai com o
 * valor da rota (o do navegador não vale) e o registro de outro pai não abre, não grava nem sai.
 * A tela filha é uma tela comum do framework: não sabe de pai nenhum.
 */
final class Filha extends Base
{
    public function __construct(
        private Base $tela,
        private Base $pai,
        private string $nome,
        private string $coluna,
        private string $idPai,
        private string $vinculo = '',
    ) {
    }

    public function permissao(): ?int
    {
        return $this->tela->permissao();
    }

    public function tambemExige(): array
    {
        return $this->tela->tambemExige();
    }

    public function ouExige(): array
    {
        return $this->tela->ouExige();
    }

    public function titulo(): string
    {
        return $this->tela->titulo();
    }

    public function tituloEditar(): string
    {
        return $this->tela->tituloEditar();
    }

    public function nome(): string
    {
        return $this->tela->nome();
    }

    public function tamanho(): array
    {
        return $this->tela->tamanho();
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        $definicao = $this->tela->grade($contexto);
        if ($definicao === null) {
            return null;
        }
        // A marcação lista todas as linhas: o pai entra na ligação (LEFT JOIN), não no WHERE.
        $definicao = $definicao->marcacao !== array() ? Marcacao::paraOPai($definicao, $this->idPai) : $definicao;
        if ($definicao !== null && $definicao->marcacao === array()) {
            $definicao->vinculo = $this->condicao();
        }
        return $definicao;
    }

    /** A coluna do pai vai oculta, com o valor da rota: a pessoa não a escolhe nem a vê. */
    public function formulario(Contexto $contexto): ?Definicao
    {
        $definicao = $this->tela->formulario($contexto);
        if ($definicao !== null && $this->coluna !== '') {
            $definicao->campos[$this->coluna] = array('name' => $this->coluna, 'type' => 'hidden', 'label' => '', 'value' => $this->idPai);
        }
        return $definicao;
    }

    public function desenho(): string
    {
        return $this->tela->desenho();
    }

    public function edicao(): string
    {
        return $this->tela->edicao();
    }

    public function cabecalho(Contexto $contexto, array $valores, ?string $acaoId): array
    {
        return $this->tela->cabecalho($contexto, $valores, $acaoId);
    }

    public function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        return $this->tela->consulta($nome, $contexto, $dados);
    }

    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        return $this->tela->comandos($contexto, $acaoId);
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        // A filha é uma lista só: as abas da tela filha não entram.
        return $aba === '' ? $this->tela->comandosDaLista($contexto, '') : array();
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return $this->tela->comando($nome, $contexto, $dados + array('pai' => $this->idPai));
    }

    public function exclui(): bool
    {
        return $this->tela->exclui();
    }

    /**
     * As listas do registro filho (os agregados do item da cotação): respondem em
     * {rota desta filha}filha/{nome}/{chave}/, e a chave tem de ser deste pai (RegrasDaFilha).
     */
    public function filhas(): array
    {
        return $this->tela->filhas();
    }

    public function regras(): Regras
    {
        return new RegrasDaFilha($this->tela->regras(), $this->tela, $this->condicao(), $this->coluna, $this->idPai);
    }

    /** O arranjo é da lista filha, pela rota dela, sem o registro do pai. */
    public function chaveDaLista(string $aba): string
    {
        return $this->tela->chaveDaLista($aba);
    }

    /** /fx/{modulo}/{tela pai}/filha/{nome}/{id do pai}/: a filha responde pela rota do pai. */
    public function rota(): string
    {
        return $this->pai->rota() . 'filha/' . $this->nome . '/' . rawurlencode($this->idPai) . '/';
    }

    /** A coluna do pai igual à rota, ou o vínculo declarado com o pai da rota no lugar de {pai}. */
    private function condicao(): string
    {
        return $this->vinculo !== ''
            ? str_replace('{pai}', Literal::texto($this->idPai), $this->vinculo)
            : $this->coluna . ' = ' . Literal::texto($this->idPai);
    }
}

/**
 * As regras da tela filha, mais uma: o registro só é desta lista se é do pai da rota.
 */
final class RegrasDaFilha extends Regras
{
    public function __construct(private Regras $regras, private Base $tela, private string $condicao, private string $coluna, private string $idPai)
    {
    }

    public function pertence(Contexto $contexto, string $id): bool
    {
        if (!$this->regras->pertence($contexto, $id)) {
            return false;
        }
        $definicao = $this->tela->formulario($contexto);
        if ($definicao === null || $contexto->banco === null
            || preg_match('/^[A-Za-z]\w*$/', $definicao->tabela) !== 1 || preg_match('/^[A-Za-z]\w*$/', $definicao->chave) !== 1) {
            return false;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT 1 FROM ' . $definicao->tabela . ' WHERE ' . $definicao->chave . ' = ' . Literal::texto($id)
            . ' AND ' . $this->condicao . ' LIMIT 1'
        );
        return is_array($linhas) && $linhas !== array();
    }

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        // A lista e a ficha nova perguntam sem campos: o pai é o da rota.
        if ($this->coluna !== '' && (string) ($pedido->campos[$this->coluna] ?? '') === '') {
            $pedido = clone $pedido;
            $pedido->campos[$this->coluna] = $this->idPai;
        }
        return $this->regras->recusa($contexto, $pedido);
    }

    public function recusaExcluir(Contexto $contexto, string $id): ?string
    {
        return $this->regras->recusaExcluir($contexto, $id);
    }

    public function antesDeExcluir(Contexto $contexto, string $id, array $registro): array
    {
        return $this->regras->antesDeExcluir($contexto, $id, $registro);
    }

    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        return $this->regras->erros($contexto, $pedido);
    }

    public function calcular(Contexto $contexto, array $valores, string $campo): array
    {
        return $this->regras->calcular($contexto, $valores, $campo);
    }

    public function depoisDeIncluir(Contexto $contexto, string $id): array|false
    {
        return $this->regras->depoisDeIncluir($contexto, $id);
    }

    public function depoisDeAlterar(Contexto $contexto, string $id): array|false
    {
        return $this->regras->depoisDeAlterar($contexto, $id);
    }

    public function depoisDeExcluir(Contexto $contexto, string $id, array $registro): array|false
    {
        return $this->regras->depoisDeExcluir($contexto, $id, $registro);
    }

    public function campoArquivo(): string
    {
        return $this->regras->campoArquivo();
    }

    public function recusaArquivo(string $nome, array $campos): ?string
    {
        return $this->regras->recusaArquivo($nome, $campos);
    }

    public function destinoArquivo(string $diretorio, string $id, string $nome, array $registro = array()): string
    {
        return $this->regras->destinoArquivo($diretorio, $id, $nome, $registro);
    }
}
