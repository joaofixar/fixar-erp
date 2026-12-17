<?php

namespace Fx\Prog\Est\Divergenciaspedido;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Divergência entre o pedido e o separado (est003GridDivergencias, src/hardness3/prog/est/est003/grid.php:369).
 * A permissão é a da expedição: a aba mora dentro dela.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 20;
    }

    public function nome(): string
    {
        return 'Divergências';
    }

    public function titulo(): string
    {
        return 'Divergência do pedido';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return Grade::definicao($contexto);
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return array(
            array('nome' => 'divergencia', 'rotulo' => 'Lançar divergência', 'onde' => 'selecao', 'permissao' => 20, 'campos' => array(
                array('id' => 'quantidade', 'rotulo' => 'Quantidade', 'tipo' => 'texto', 'obrigatorio' => true),
                array('id' => 'operacao', 'rotulo' => 'Operação', 'tipo' => 'texto', 'obrigatorio' => true),
            )),
        );
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome !== 'divergencia') {
            return null;
        }
        $chaves = is_array($dados['chaves'] ?? null) ? $dados['chaves'] : array();
        return Acoes::lancar($contexto, (string) ($chaves[0] ?? ''), (string) ($dados['quantidade'] ?? ''), (string) ($dados['operacao'] ?? ''));
    }
}
