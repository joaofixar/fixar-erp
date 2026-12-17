<?php

namespace Fx\Prog\Est\Notaobservacoes;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;
use Fx\Prog\Est\Notasrecebidas\Fiscal;

/** As observações da nota (est004GridObservacoes, grid.php:3309, T297). */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 21;
    }

    public function nome(): string
    {
        return 'Observações';
    }

    public function titulo(): string
    {
        return 'Observação da nota';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return Fiscal::observacoes($contexto);
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        if ($aba !== '') {
            return array();
        }
        return array(
            array('nome' => 'incluir', 'rotulo' => 'Incluir', 'campos' => array(
                array('id' => 'observacao', 'rotulo' => 'Observação', 'tipo' => 'texto', 'obrigatorio' => true),
                array('id' => 'descricao', 'rotulo' => 'Descrição complementar', 'tipo' => 'texto'),
            )),
            array('nome' => 'excluir', 'rotulo' => 'Excluir', 'perigo' => true, 'campos' => array(
                array('id' => 'item', 'rotulo' => 'Observação', 'tipo' => 'texto', 'obrigatorio' => true),
            )),
        );
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        $nota = (string) ($dados['pai'] ?? '');
        return match ($nome) {
            'incluir' => Fiscal::incluirObservacao($contexto, $nota, $dados),
            'excluir' => Fiscal::excluirObservacao($contexto, $nota, (string) ($dados['item'] ?? '')),
            default => null,
        };
    }
}
