<?php

namespace Fx\Prog\Imp\Podespesas;

use Fx\Dominio\Comex\Compra;
use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;
use Fx\Prog\Imp\Didespesas\Lancamento;

/** As despesas previstas da PO (T300, imp005GridDespesas e imp005FormDespesas, src/hardness3/prog/imp/imp005): lista filha de imp/po, com o pacote pronto. */
class Tela extends Base
{
    protected const COMPRA = Compra::Po;

    public function permissao(): ?int
    {
        return static::COMPRA->permissao();
    }

    public function nome(): string
    {
        return 'Despesas';
    }

    public function titulo(): string
    {
        return 'Nova despesa';
    }

    public function tituloEditar(): string
    {
        return 'Despesa da ' . static::COMPRA->nome();
    }

    public function exclui(): bool
    {
        return true;
    }

    /** No Hardness o pacote é um campo da PO, e gravar a ficha troca as despesas (form.php:177 e 205-214). Aqui é um comando, que pergunta antes. */
    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return array(array('nome' => 'pacote', 'rotulo' => 'Trocar pacote', 'onde' => 'lista', 'campos' => array(
            array('id' => 'pacote', 'rotulo' => 'Pacote', 'tipo' => 'escolha', 'opcoes' => array('' => '', '0' => 'Sem pacote') + Lancamento::pacotes($contexto), 'obrigatorio' => true),
        )));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return $nome === 'pacote' ? Pacote::trocar(static::COMPRA, $contexto, (string) ($dados['pai'] ?? ''), (string) ($dados['pacote'] ?? ''), ($dados['confirmado'] ?? '') === 'S') : null;
    }
}
