<?php

namespace Fx\Prog\Est\Montagensemergencia;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;
use Fx\Framework\Tela\Regras;
use Fx\Prog\Est\Cotacaoemergencia\Regras as SoLeitura;
use Fx\Prog\Est\Emergencia\Escrita;
use Fx\Prog\Est\Emergencia\Faltas;
use Fx\Prog\Est\Emergencia\Montagem;

/** Montagens Emergência do S.R.M. (est009GridMontagensEmergencia). Marcar e Gerar montagem (est009/grid.php:2757) são comandos da lista. */
class Tela extends Base
{
    public function permissao(): ?int
    {
        // A C029 da emergência (srm001/tab.php:131); a aba do legado não confere outra.
        return 95;
    }

    public function titulo(): string
    {
        return 'Montagens emergência';
    }

    public function ligada(Contexto $contexto): bool
    {
        // srm001/tab.php:139.
        return $contexto->configuracao('desabilitarMontagemEmergencia') === 'N';
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return Faltas::montagens($contexto);
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return $aba !== '' ? array() : array(
            array('nome' => 'marcar', 'rotulo' => 'Marcar', 'onde' => 'selecao', 'campos' => array(
                array('id' => 'valor', 'rotulo' => 'Montar', 'tipo' => 'escolha', 'opcoes' => array('S' => 'Sim', 'N' => 'Não'), 'valor' => 'S'),
            )),
            array('nome' => 'montagem', 'rotulo' => 'Gerar montagem', 'onde' => 'lista'),
        );
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return match ($nome) {
            'marcar' => Escrita::marcar($contexto, 'T006', 'cotar', (string) ($dados['valor'] ?? ''), is_array($dados['chaves'] ?? null) ? $dados['chaves'] : array()),
            'montagem' => Montagem::daEmergencia($contexto, (string) ($dados['confirmado'] ?? '')),
            default => null,
        };
    }

    public function regras(): Regras
    {
        return new SoLeitura();
    }
}
