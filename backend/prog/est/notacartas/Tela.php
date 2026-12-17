<?php

namespace Fx\Prog\Est\Notacartas;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;
use Fx\Prog\Est\Notasrecebidas\Fiscal;

/** A carta de correção da nota (est004GridCartaCorrecao, grid.php:3662). */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 21;
    }

    public function nome(): string
    {
        return 'Carta de correção';
    }

    public function titulo(): string
    {
        return 'Carta de correção';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return Fiscal::cartas($contexto);
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        if ($aba !== '') {
            return array();
        }
        return array(
            array('nome' => 'anexar', 'rotulo' => 'Anexar', 'campos' => array(
                array('id' => 'arquivo', 'rotulo' => 'Arquivo da CC-e (XML ou PDF)', 'tipo' => 'arquivo', 'extensoes' => array('xml', 'pdf')),
            )),
            array('nome' => 'abrir', 'rotulo' => 'Abrir', 'arquivo' => true, 'campos' => array(
                array('id' => 'carta', 'rotulo' => 'Carta', 'tipo' => 'texto', 'obrigatorio' => true),
            )),
            array('nome' => 'excluir', 'rotulo' => 'Excluir', 'perigo' => true, 'campos' => array(
                array('id' => 'carta', 'rotulo' => 'Carta', 'tipo' => 'texto', 'obrigatorio' => true),
            )),
        );
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        $nota = (string) ($dados['pai'] ?? '');
        $carta = (string) ($dados['carta'] ?? '');
        $arquivo = $dados['arquivo'] ?? array();
        return match ($nome) {
            'anexar' => Fiscal::anexar($contexto, $nota, is_array($arquivo) ? $arquivo : array()),
            'abrir' => Fiscal::abrir($contexto, $nota, $carta),
            'excluir' => Fiscal::excluirCarta($contexto, $nota, $carta),
            default => null,
        };
    }
}
