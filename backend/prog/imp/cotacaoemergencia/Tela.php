<?php

namespace Fx\Prog\Imp\Cotacaoemergencia;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;
use Fx\Framework\Tela\Regras;
use Fx\Prog\Est\Cotacaoemergencia\Regras as SoLeitura;
use Fx\Prog\Imp\Compras\Gerar;
use Fx\Prog\Imp\Compras\Origem;

/** Cotação Emergência das compras internacionais (est019GridCotacaoEmergencia, est019/grid.php:1059-1250): os orçamentos pendentes. */
class Tela extends Base
{
    public function permissao(): ?int
    {
        return 259;
    }

    public function titulo(): string
    {
        return 'Cotação emergência';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function ligada(Contexto $contexto): bool
    {
        // est019/tab.php:251.
        return $contexto->configuracao('desabilitarCotacaoEmergenciaInternacional') === 'N';
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return Origem::Orcamento->grade($contexto);
    }

    public function regras(): Regras
    {
        return new SoLeitura();
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return Gerar::comandos(Origem::Orcamento);
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return Gerar::comando(Origem::Orcamento, $nome, $contexto, $dados);
    }
}
