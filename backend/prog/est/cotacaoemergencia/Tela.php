<?php

namespace Fx\Prog\Est\Cotacaoemergencia;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;
use Fx\Prog\Est\Emergencia\Escrita;

/**
 * Cotação Emergência do S.R.M. (est009GridCotacaoEmergencia), aba da tela de compras de estoque.
 * A ficha não inclui. Marcar e gerar a cotação, manual ou automática, são comandos da lista
 * (est009/grid.php:1262 e grid_func-ajax.php:418 e 751).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // srm001/tab.php:131.
        return 95;
    }

    public function titulo(): string
    {
        return 'Cotação emergência';
    }

    public function ligada(Contexto $contexto): bool
    {
        // srm001/tab.php:132.
        return $contexto->configuracao('desabilitarCotacaoEmergencia') === 'N';
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return $aba === '' ? self::daLista() : array();
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        $chaves = is_array($dados['chaves'] ?? null) ? $dados['chaves'] : array();
        return match ($nome) {
            'marcar' => Escrita::marcar($contexto, 'T004', 'cotacao', (string) ($dados['valor'] ?? ''), $chaves),
            'cotacaoManual' => Escrita::manual($contexto, 'orcamento', (string) ($dados['confirmado'] ?? ''), (string) ($dados['cotacao'] ?? '')),
            'cotacaoAutomatica' => Escrita::automatica($contexto, 'orcamento', (string) ($dados['confirmado'] ?? '')),
            default => null,
        };
    }

    /** @return list<array<string, mixed>> */
    public static function daLista(): array
    {
        return array(
            array('nome' => 'marcar', 'rotulo' => 'Marcar', 'onde' => 'selecao', 'campos' => array(
                array('id' => 'valor', 'rotulo' => 'Cotar', 'tipo' => 'escolha', 'opcoes' => array('S' => 'Sim', 'N' => 'Não'), 'valor' => 'S'),
            )),
            array('nome' => 'cotacaoManual', 'rotulo' => 'Gerar cotação manual', 'onde' => 'lista', 'campos' => array(
                array('id' => 'cotacao', 'rotulo' => 'Cotação', 'tipo' => 'texto'),
            )),
            array('nome' => 'cotacaoAutomatica', 'rotulo' => 'Gerar cotações automáticas', 'onde' => 'lista'),
        );
    }
}
