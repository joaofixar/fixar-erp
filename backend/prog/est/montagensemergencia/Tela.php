<?php

namespace Fx\Prog\Est\Montagensemergencia;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;
use Fx\Framework\Tela\Regras;
use Fx\Prog\Est\Cotacaoemergencia\Regras as SoLeitura;
use Fx\Prog\Est\Emergencia\Faltas;

/** Montagens Emergência do S.R.M. (est009GridMontagensEmergencia). Só leitura: Gerar Montagem (est009/grid.php:2767) não foi portado. */
final class Tela extends Base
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

    public function regras(): Regras
    {
        return new SoLeitura();
    }
}
