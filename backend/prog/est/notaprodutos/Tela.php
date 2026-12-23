<?php

namespace Fx\Prog\Est\Notaprodutos;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;
use Fx\Prog\Est\Notasrecebidas\Nota;
use Fx\Prog\Est\Notasrecebidas\Origem;

/**
 * O item da nota (est004ContentProdutosNota). Só existe como lista filha de est/notasrecebidas,
 * com o formulário ao lado.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 21;
    }

    public function nome(): string
    {
        return 'Produtos';
    }

    public function titulo(): string
    {
        return 'Produto da nota fiscal recebida';
    }

    public function exclui(): bool
    {
        return true;
    }

    /** Associar, duplicar e desvincular o item aberto (EST004.php:4853, grid_func-ajax.php:468 e 496). */
    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        if ($acaoId === null || $acaoId === '' || !$this->regras()->pertence($contexto, $acaoId)) {
            return array();
        }
        return array(
            array('nome' => 'associar', 'rotulo' => 'Associar produto', 'campos' => array(
                array('id' => 'D009_Id', 'rotulo' => 'Produto', 'tipo' => 'texto', 'obrigatorio' => true),
                array('id' => 'T008_Id', 'rotulo' => 'Item da nota de origem', 'tipo' => 'texto'),
                array('id' => 'T225_Id', 'rotulo' => 'Item da OC', 'tipo' => 'texto'),
            )),
            array('nome' => 'duplicar', 'rotulo' => 'Duplicar item'),
            array('nome' => 'desvincular', 'rotulo' => 'Desvincular da OC', 'campos' => array(
                array('id' => 'T225_Id', 'rotulo' => 'Item da OC', 'tipo' => 'texto'),
            )),
            array('nome' => 'desvincularProduto', 'rotulo' => 'Desvincular produto'),
        );
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        $nota = (string) ($dados['pai'] ?? '');
        $item = (string) ($dados['chave'] ?? '');
        return Nota::protegido(static fn (): ?array => match ($nome) {
            'associar' => Origem::associar($contexto, $nota, $item, (string) ($dados['D009_Id'] ?? ''), (string) ($dados['T008_Id'] ?? ''), (string) ($dados['T225_Id'] ?? '')),
            'duplicar' => Origem::duplicar($contexto, $nota, $item),
            'desvincular' => Origem::desvincularItem($contexto, $nota, $item, (string) ($dados['T225_Id'] ?? '')),
            'desvincularProduto' => Origem::desvincularProduto($contexto, $nota, $item),
            default => null,
        });
    }
}
