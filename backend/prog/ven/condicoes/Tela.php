<?php

namespace Fx\Prog\Ven\Condicoes;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * Faixas de condição de pagamento (docs/adr/0021). Lista padrão, no desktop novo, e a faixa
 * na janela livre (Faixa.php): valores e a lista de condições, sem o texto separado por " - ".
 * A permissão é a de Orçamentos (menu.php, C029 14): quem vende mantém a faixa.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 14;
    }

    public function nome(): string
    {
        return 'Condições de pagamento';
    }

    public function titulo(): string
    {
        return 'Condição de pagamento';
    }

    public function tituloEditar(): string
    {
        return 'Condição de pagamento';
    }

    public function desenho(): string
    {
        return 'react';
    }

    public function edicao(): string
    {
        return 'livre';
    }

    /**
     * A faixa no inspetor da bancada (modelo F, ADR 0053): os valores e as condições, e o painel
     * SIMULAÇÃO com cada condição aplicada ao valor máximo da faixa, vencendo a partir de hoje.
     */
    public function inspetor(Contexto $contexto, string $chave, string $aba): ?array
    {
        $faixa = Faixa::ler($contexto, array('id' => $chave));
        if (!is_array($faixa) || isset($faixa['erro']) || ($faixa['id'] ?? '') === '') {
            return null;
        }
        $condicoes = $faixa['condicoes'];
        return array(
            'secoes' => array(
                array('titulo' => 'Faixa', 'linhas' => array(
                    array('rotulo' => 'Valor mínimo', 'valor' => $faixa['minimo']),
                    array('rotulo' => 'Valor máximo', 'valor' => $faixa['maximo']),
                    array('rotulo' => 'Condições', 'valor' => (string) count($condicoes)),
                )),
                array('titulo' => 'Condições', 'linhas' => array_map(static fn (string $prazos, int $i): array => array(
                    'rotulo' => ($i + 1) . 'ª',
                    'valor' => $prazos . ' dias',
                ), $condicoes, array_keys($condicoes))),
            ),
            'tabelas' => array(Simulacao::tabela($condicoes, $faixa['maximo'])),
        );
    }

    public function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        return $nome === 'faixa' ? Faixa::ler($contexto, $dados) : null;
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return match ($nome) {
            'gravar' => Faixa::gravar($contexto, $dados),
            'excluir' => Faixa::excluir($contexto, $dados),
            default => null,
        };
    }

    public function tamanho(): array
    {
        return array(640, 420);
    }

    public function tamanhoEditar(): array
    {
        return array(520, 320);
    }
}
