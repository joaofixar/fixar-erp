<?php

namespace Fx\Prog\Est\Notaimportaritens;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;
use Fx\Prog\Est\Notasrecebidas\Nota;
use Fx\Prog\Est\Notasrecebidas\Origem;

/** A escolha dos itens de outra nota (est004GridImportarItensNota, grid.php:2182). */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 21;
    }

    public function nome(): string
    {
        return 'Itens de outra nota';
    }

    public function titulo(): string
    {
        return 'Itens de outra nota fiscal';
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
            array('nome' => 'alterar', 'rotulo' => 'Alterar quantidade', 'campos' => array(
                array('id' => 'item', 'rotulo' => 'Item', 'tipo' => 'texto', 'obrigatorio' => true),
                array('id' => 'quantidade', 'rotulo' => 'Quantidade', 'tipo' => 'texto', 'obrigatorio' => true),
            )),
            array('nome' => 'incluir', 'rotulo' => 'Incluir itens'),
        );
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        $nota = (string) ($dados['pai'] ?? '');
        return Nota::protegido(static fn (): ?array => match ($nome) {
            'alterar' => Origem::alterarNf($contexto, $nota, (string) ($dados['item'] ?? ''), (string) ($dados['quantidade'] ?? '')),
            'incluir' => Origem::incluirNf($contexto, $nota),
            default => null,
        });
    }
}
