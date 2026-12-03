<?php

namespace Fx\Framework\Tela;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Pedido;

/**
 * Tela.php de framework-fx/prog/{modulo}/{tela}/: o que a tela é. O motor descobre a classe pela rota
 * /fx/{modulo}/{tela}/ e lê Grade.php, Formulario.php e Regras.php da mesma pasta.
 */
abstract class Base
{
    public const SEM_PERMISSAO = 'Você não possui permissão para gravar neste cadastro.';

    /**
     * C029 da entrada do menu (menu.php: [N]); quem não a tem não grava.
     * null: a tela não tem entrada própria e Regras::recusa decide sozinha.
     */
    abstract public function permissao(): ?int;

    /** Título da janela de inclusão. */
    abstract public function titulo(): string;

    public function tituloEditar(): string
    {
        return $this->titulo();
    }

    /** @return array{0: int, 1: int} largura e altura da janela de inclusão */
    public function tamanho(): array
    {
        return array(930, 583);
    }

    /** @return array{0: int, 1: int} */
    public function tamanhoEditar(): array
    {
        return $this->tamanho();
    }

    /** A Grade.php da pasta, com os botões de incluir e o clique na linha que abrem o formulário. */
    public function grade(Contexto $contexto): ?Definicao
    {
        $definicao = $this->parte('Grade', $contexto);
        if ($definicao === null) {
            return null;
        }
        $definicao->comandos = array(
            array(
                'acao' => 'abrir',
                'quando' => 'incluir',
                'titulo' => $this->titulo(),
                'rota' => $this->rota() . 'form/',
                'tamanho' => $this->tamanho(),
            ),
            array(
                'acao' => 'abrir',
                'quando' => 'clique',
                'titulo' => $this->tituloEditar(),
                'rota' => $this->rota() . 'form/',
                'tamanho' => $this->tamanhoEditar(),
            ),
        );
        return $definicao;
    }

    /** O Formulario.php da pasta, travado pela C029 da tela e pelas Regras; gravar fecha e atualiza a grade. */
    public function formulario(Contexto $contexto): ?Definicao
    {
        $definicao = $this->parte('Formulario', $contexto);
        if ($definicao === null) {
            return null;
        }
        $permissao = $this->permissao();
        $regras = $this->regras();
        $definicao->travar = static function (Contexto $contexto, Pedido $pedido) use ($permissao, $regras): ?string {
            if ($permissao !== null && !$contexto->pode($permissao)) {
                return self::SEM_PERMISSAO;
            }
            return $regras->recusa($contexto, $pedido);
        };
        $definicao->comandos = array(
            array('acao' => 'fechar'),
            array('acao' => 'atualizar', 'alvo' => 'pai'),
        );
        return $definicao;
    }

    /**
     * Abas da janela de edição (o tab.php do legado), como comando 'abas'.
     * shortcut: só lista; a aba filha ainda abre a tela do legado.
     */
    public function abas(?string $acaoId, Contexto $contexto): array
    {
        return array();
    }

    public function regras(): Regras
    {
        $classe = $this->vizinha('Regras');
        return class_exists($classe) && is_subclass_of($classe, Regras::class) ? new $classe() : new Regras();
    }

    /** /fx/{modulo}/{tela}/, tirado do namespace Fx\Prog\{Modulo}\{Tela}. */
    public function rota(): string
    {
        $partes = explode('\\', static::class);
        $quantas = count($partes);
        return '/fx/' . strtolower($partes[$quantas - 3]) . '/' . strtolower($partes[$quantas - 2]) . '/';
    }

    private function parte(string $nome, Contexto $contexto): ?Definicao
    {
        $classe = $this->vizinha($nome);
        if (!class_exists($classe) || !is_subclass_of($classe, Parte::class)) {
            return null;
        }
        return (new $classe())->definicao($contexto);
    }

    private function vizinha(string $nome): string
    {
        return substr(static::class, 0, (int) strrpos(static::class, '\\')) . '\\' . $nome;
    }
}
