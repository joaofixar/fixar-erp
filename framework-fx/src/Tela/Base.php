<?php

namespace Fx\Framework\Tela;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;

/**
 * Tela.php de framework-fx/prog/{modulo}/{tela}/: o que a tela é. O motor descobre a classe pela rota
 * /fx/{modulo}/{tela}/ e lê Grade.php, Formulario.php e Regras.php da mesma pasta.
 */
abstract class Base
{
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

    public function grade(Contexto $contexto): ?Definicao
    {
        return $this->parte('Grade', $contexto);
    }

    public function formulario(Contexto $contexto): ?Definicao
    {
        return $this->parte('Formulario', $contexto);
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
