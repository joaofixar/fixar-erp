<?php

namespace Fx\Prog\Est\Notaciap;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;
use Fx\Prog\Est\Notasrecebidas\Fiscal;
use Fx\Prog\Est\Notasrecebidas\Nota;

/**
 * O CIAP da nota (est004GridCiap, grid.php:3546). A C029 275; o legado ainda esconde a aba sem
 * item de ativo (tab.php:102-112). Incluir recusa nesse caso.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 275;
    }

    public function nome(): string
    {
        return 'CIAP';
    }

    public function titulo(): string
    {
        return 'CIAP';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return Fiscal::ciap($contexto);
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        if ($aba !== '') {
            return array();
        }
        return array(
            array('nome' => 'incluir', 'rotulo' => 'Incluir', 'campos' => array(
                array('id' => 'item', 'rotulo' => 'Item', 'tipo' => 'texto', 'obrigatorio' => true),
                array('id' => 'codigo', 'rotulo' => 'Código escrituração', 'tipo' => 'texto'),
                array('id' => 'descricao', 'rotulo' => 'Utilização do bem', 'tipo' => 'texto'),
                array('id' => 'inicio', 'rotulo' => 'Início', 'tipo' => 'texto'),
                array('id' => 'parcelas', 'rotulo' => 'Parcelas', 'tipo' => 'texto'),
            )),
            array('nome' => 'excluir', 'rotulo' => 'Excluir', 'perigo' => true, 'campos' => array(
                array('id' => 'ciap', 'rotulo' => 'CIAP', 'tipo' => 'texto', 'obrigatorio' => true),
            )),
        );
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        $nota = (string) ($dados['pai'] ?? '');
        return Nota::protegido(static fn (): ?array => match ($nome) {
            'incluir' => Fiscal::incluirCiap($contexto, $nota, $dados),
            'excluir' => Fiscal::excluirCiap($contexto, $nota, (string) ($dados['ciap'] ?? '')),
            default => null,
        });
    }
}
