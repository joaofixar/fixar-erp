<?php

namespace Fx\Prog\Est\Notaimportaroc;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;
use Fx\Prog\Est\Notasrecebidas\Nota;
use Fx\Prog\Est\Notasrecebidas\Origem;

/**
 * A escolha dos itens da OC (est004GridImportarOC, grid.php:1038). O botão da ficha abre esta
 * grade, não a est004GridImportarOCNovo.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 21;
    }

    public function nome(): string
    {
        return 'Itens da OC';
    }

    public function titulo(): string
    {
        return 'Itens da ordem de compra';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        if ($aba !== '') {
            return array();
        }
        return array(
            array('nome' => 'definir', 'rotulo' => 'Definir quantidade recebida'),
            array('nome' => 'limpar', 'rotulo' => 'Limpar quantidade'),
            array('nome' => 'alterar', 'rotulo' => 'Alterar quantidade', 'campos' => array(
                array('id' => 'item', 'rotulo' => 'Item', 'tipo' => 'texto', 'obrigatorio' => true),
                array('id' => 'quantidade', 'rotulo' => 'Quantidade', 'tipo' => 'texto', 'obrigatorio' => true),
            )),
            array('nome' => 'concluir', 'rotulo' => 'Concluir inclusão'),
        );
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        $nota = (string) ($dados['pai'] ?? '');
        return Nota::protegido(static fn (): ?array => match ($nome) {
            'definir' => Origem::definirOc($contexto, $nota),
            'limpar' => Origem::limparOc($contexto, $nota),
            'alterar' => Origem::alterarOc($contexto, $nota, (string) ($dados['item'] ?? ''), (string) ($dados['quantidade'] ?? '')),
            'concluir' => Origem::concluirOc($contexto, $nota),
            default => null,
        });
    }
}
