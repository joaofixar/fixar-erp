<?php

namespace Fx\Prog\Est\Rmadevolucaorecebidas;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;
use Fx\Prog\Est\Rma\Devolucao;

/**
 * Itens das notas recebidas para devolver (ven003GridDevolucaoRecebidas, src/hardness3/prog/ven/ven003/grid.php:2370).
 * Aba do RMA. A permissão é a do RMA.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 98;
    }

    public function nome(): string
    {
        return 'Gerar nota de devolução (Origem recebidas)';
    }

    public function titulo(): string
    {
        return 'Item da nota recebida';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return array(
            array('nome' => 'gerar', 'rotulo' => 'Gerar nota de devolução', 'onde' => 'lista', 'campos' => array(
                array('id' => 'nota', 'rotulo' => 'Nota fiscal', 'tipo' => 'texto', 'obrigatorio' => true),
            )),
        );
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return $nome === 'gerar' ? Devolucao::conferir($contexto, (string) ($dados['nota'] ?? ''), true) : null;
    }
}
