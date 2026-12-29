<?php

namespace Fx\Prog\Imp\Quotationprodutos;

use Fx\Dominio\Comex\Compra;
use Fx\Framework\Contexto;
use Fx\Prog\Imp\Poprodutos\Tela as DaPo;

/** Os itens da Quotation (src/hardness3/prog/imp/imp004). Só existe como lista filha de imp/quotation, com o formulário ao lado. */
final class Tela extends DaPo
{
    protected const COMPRA = Compra::Quotation;

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return array(array('nome' => 'excluirMarcados', 'rotulo' => 'Excluir marcados', 'onde' => 'selecao', 'perigo' => true));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return $nome === 'excluirMarcados' ? Excluir::marcados($contexto, $dados['chaves'] ?? array(), ($dados['confirmado'] ?? '') === 'S') : null;
    }
}
