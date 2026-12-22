<?php

namespace Fx\Prog\Est\Defeitos;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Outros estoques (est003GridProdutosDefeitos, src/hardness3/prog/est/est003/grid.php:902).
 * A permissão é a do Estoque: a aba mora dentro dele.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 110;
    }

    public function nome(): string
    {
        return 'Outros Estoques';
    }

    public function titulo(): string
    {
        return 'Produto com defeito';
    }

    public function exclui(): bool
    {
        return true;
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return Grade::definicao($contexto);
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return array(
            array('nome' => 'gerar', 'rotulo' => 'Gerar pedido', 'onde' => 'lista', 'campos' => array(
                array('id' => 'cliente', 'rotulo' => 'Cliente', 'tipo' => 'texto', 'obrigatorio' => true),
            )),
            array('nome' => 'pedidos', 'rotulo' => 'Pedidos', 'onde' => 'selecao'),
        );
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        $chaves = is_array($dados['chaves'] ?? null) ? $dados['chaves'] : array();
        return match ($nome) {
            'gerar' => Pedido::gerar($contexto, (string) ($dados['cliente'] ?? '')),
            'pedidos' => Pedido::ver($contexto, (string) ($chaves[0] ?? '')),
            default => null,
        };
    }
}
