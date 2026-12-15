<?php

namespace Fx\Prog\Est\Ordens;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Ordens de compra (est016 do Hardness): a lista, os produtos e o histórico de status, e a ficha da OC
 * (ticket 22). No Hardness abre pela faixa do S.R.M. (Ordem Compra, C029 171, srm001/tab.php:48-50).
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

    /** Os produtos ao lado da ficha (est016content04, content.php:865-884); as outras abas vêm nas próximas partes. */
    public function filhas(): array
    {
        return array(
            'produtos' => array('rotulo' => 'Produtos', 'tela' => 'est/ordemprodutos', 'coluna' => 'T225_T224_Id', 'edicao' => 'aoLado'),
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
