<?php

namespace Fx\Prog\Est\Notaobrigacoes;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;
use Fx\Prog\Est\Notasrecebidas\Fiscal;
use Fx\Prog\Est\Notasrecebidas\Nota;

/** As obrigações da nota (est004GridObrigacoes, grid.php:3434, T298). */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 21;
    }

    public function nome(): string
    {
        return 'Obrigações';
    }

    public function titulo(): string
    {
        return 'Obrigação da nota';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return Fiscal::obrigacoes($contexto);
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        if ($aba !== '') {
            return array();
        }
        return array(
            array('nome' => 'incluir', 'rotulo' => 'Incluir', 'campos' => array(
                array('id' => 'observacao', 'rotulo' => 'Observação', 'tipo' => 'texto', 'obrigatorio' => true),
                array('id' => 'ajuste', 'rotulo' => 'Ajuste', 'tipo' => 'texto'),
                array('id' => 'item', 'rotulo' => 'Item', 'tipo' => 'texto'),
                array('id' => 'descricao', 'rotulo' => 'Descrição', 'tipo' => 'texto'),
                array('id' => 'base', 'rotulo' => 'Base ICMS', 'tipo' => 'texto'),
                array('id' => 'aliquota', 'rotulo' => 'Alíquota', 'tipo' => 'texto'),
                array('id' => 'icms', 'rotulo' => 'ICMS', 'tipo' => 'texto'),
                array('id' => 'outros', 'rotulo' => 'Outros', 'tipo' => 'texto'),
            )),
            array('nome' => 'excluir', 'rotulo' => 'Excluir', 'perigo' => true, 'campos' => array(
                array('id' => 'obrigacao', 'rotulo' => 'Obrigação', 'tipo' => 'texto', 'obrigatorio' => true),
            )),
        );
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        $nota = (string) ($dados['pai'] ?? '');
        return Nota::protegido(static fn (): ?array => match ($nome) {
            'incluir' => Fiscal::incluirObrigacao($contexto, $nota, $dados),
            'excluir' => Fiscal::excluirObrigacao($contexto, $nota, (string) ($dados['obrigacao'] ?? '')),
            default => null,
        });
    }
}
