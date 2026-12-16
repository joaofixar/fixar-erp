<?php

namespace Fx\Prog\Est\Ordens;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Ordens de compra (est016 do Hardness): a lista, os produtos e o histórico de status, e a ficha da OC
 * (ticket 22) e os serviços (ticket 31). No Hardness abre pela faixa do S.R.M. (Ordem Compra, C029 171,
 * srm001/tab.php:48-50).
 * Ficam com outros tickets: Por grupo, que abre depois de gerar as OCs (est009/grid.php:1944;
 * tickets 28 e 29), e a Análise de OC, que tem menu próprio [173] (ticket 25).
 */
final class Tela extends Base
{
    public const ABAS = array('produtos' => 'Produtos');

    public function permissao(): ?int
    {
        return 171;
    }

    public function nome(): string
    {
        return 'Ordens';
    }

    public function titulo(): string
    {
        return 'Ordem de compra';
    }

    /** A OC abre em ficha (est016content02, content.php:32). */
    public function edicao(): string
    {
        return 'ficha';
    }

    /** Produtos (est016content04, content.php:865-884), serviços (est016content05, content.php:926-942) e trocas (est016contentTrocas, content.php:906-921) ao lado da ficha. */
    public function filhas(): array
    {
        return array(
            'produtos' => array('rotulo' => 'Produtos', 'tela' => 'est/ordemprodutos', 'coluna' => 'T225_T224_Id', 'edicao' => 'aoLado'),
            'servicos' => array('rotulo' => 'Serviços', 'tela' => 'est/ordemservicos', 'coluna' => 'T230_T224_Id', 'edicao' => 'aoLado'),
            'trocas' => array('rotulo' => 'Trocas', 'tela' => 'est/ordemtrocas', 'coluna' => 'T222_T224_Id', 'edicao' => 'aoLado'),
        );
    }

    public function abasDaLista(): array
    {
        return self::ABAS;
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return isset(self::ABAS[$nome]) ? Grade::produtos($contexto) : null;
    }

    public function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        return $nome === 'historico' ? Historico::daOrdem($contexto, $dados) : null;
    }
}
