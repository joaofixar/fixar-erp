<?php

namespace Fx\Prog\Est\Producaoemergencia;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;
use Fx\Framework\Tela\Regras;
use Fx\Prog\Est\Cotacaoemergencia\Regras as SoLeitura;
use Fx\Prog\Est\Emergencia\Escrita;
use Fx\Prog\Est\Emergencia\Faltas;

/** Produção Emergência do S.R.M. (est017GridProducaoEmergencia): marcar o que produzir e gerar a ordem de produção (est017/grid.php:295). */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // A C029 da emergência (srm001/tab.php:131); a aba do legado não confere outra.
        return 95;
    }

    public function titulo(): string
    {
        return 'Produção emergência';
    }

    public function ligada(Contexto $contexto): bool
    {
        // srm001/tab.php:145.
        return $contexto->configuracao('desabilitarProducaoEmergencia') === 'N';
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return Faltas::producao($contexto);
    }

    public function regras(): Regras
    {
        return new SoLeitura();
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return $aba !== '' ? array() : array(
            array('nome' => 'marcar', 'rotulo' => 'Marcar', 'onde' => 'selecao', 'campos' => array(
                array('id' => 'valor', 'rotulo' => 'Produzir', 'tipo' => 'escolha', 'opcoes' => array('S' => 'Sim', 'N' => 'Não'), 'valor' => 'S'),
            )),
            array('nome' => 'ordemProducao', 'rotulo' => 'Gerar ordem de produção', 'onde' => 'lista'),
        );
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        $chaves = is_array($dados['chaves'] ?? null) ? $dados['chaves'] : array();
        return match ($nome) {
            'marcar' => Escrita::marcar($contexto, 'T006', 'producao', (string) ($dados['valor'] ?? ''), $chaves),
            'ordemProducao' => Escrita::producao($contexto, (string) ($dados['confirmado'] ?? '')),
            default => null,
        };
    }
}
