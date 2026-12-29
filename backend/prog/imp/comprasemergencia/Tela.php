<?php

namespace Fx\Prog\Imp\Comprasemergencia;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;
use Fx\Framework\Tela\Regras;
use Fx\Prog\Est\Cotacaoemergencia\Regras as SoLeitura;
use Fx\Prog\Imp\Compras\Gerar;
use Fx\Prog\Imp\Compras\Origem;

/** Compras Emergência internacionais (est019GridComprasEmergencia, est019/grid.php:1436-1640): os pedidos de venda sem estoque, a cotar; os cotados são a imp/cotando. */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 259;
    }

    public function nome(): string
    {
        return 'Cotar';
    }

    public function titulo(): string
    {
        return 'Compras emergência';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function ligada(Contexto $contexto): bool
    {
        // est019/tab.php:254.
        return $contexto->configuracao('desabilitarCompraEmergenciaInternacional') === 'N';
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return Origem::Pedido->grade($contexto);
    }

    public function regras(): Regras
    {
        return new SoLeitura();
    }

    public function abasDaLista(): array
    {
        return array('cotando' => array('rotulo' => 'Cotando', 'tela' => 'imp/cotando'));
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return array(...Gerar::comandos(Origem::Pedido), Gerar::ATUALIZAR);
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return Gerar::comando(Origem::Pedido, $nome, $contexto, $dados);
    }
}
