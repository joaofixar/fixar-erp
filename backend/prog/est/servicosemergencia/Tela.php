<?php

namespace Fx\Prog\Est\Servicosemergencia;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;
use Fx\Framework\Tela\Regras;
use Fx\Prog\Est\Cotacaoemergencia\Regras as SoLeitura;
use Fx\Prog\Est\Emergencia\Faltas;

/** Serviços Emergência do S.R.M. (est009GridServicosEmergencia, est009/grid.php:2842), só leitura. */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // A C029 da emergência (srm001/tab.php:131); a aba do legado não confere outra.
        return 95;
    }

    public function titulo(): string
    {
        return 'Serviços emergência';
    }

    public function ligada(Contexto $contexto): bool
    {
        // srm001/tab.php:142.
        return $contexto->configuracao('desabilitarServicoEmergencia') === 'N';
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return Faltas::servicos($contexto);
    }

    public function regras(): Regras
    {
        return new SoLeitura();
    }
}
