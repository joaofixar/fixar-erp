<?php

namespace Fx\Prog\Fis\Simulador;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;
use Fx\Prog\Ven\Crm\Cabecalho;
use Fx\Prog\Ven\Crm\Itens;

/**
 * Simulador fiscal: "por que esse imposto?". Monta um item (cliente, produto, CFOP, documento e
 * data) e mostra cada imposto com a trilha de onde veio cada número. É a fase 0 do motor fiscal
 * (docs/adr/0068): roda sobre o cálculo de hoje (Fx\Dominio\Fiscal\ImpostosDosItens) e não grava
 * nada. O desenho mora em frontend/src/desktop/livres/fis/simulador.tsx.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: a mesma permissão da CFOP [41], quem parametriza o fiscal.
        return 41;
    }

    public function titulo(): string
    {
        return 'Simulador fiscal';
    }

    public function desenho(): string
    {
        return 'livre';
    }

    public function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        return match ($nome) {
            'clientes' => Cabecalho::procurar($contexto, $dados),
            'produtos' => Itens::procurar($contexto, $dados),
            'cfops' => Simulacao::cfops($contexto, $dados),
            'faixas' => Simulacao::faixas($contexto),
            'simular' => Simulacao::simular($contexto, $dados),
            default => null,
        };
    }
}
