<?php

namespace Fx\Prog\Est\Emergencia;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;
use Fx\Framework\Tela\Regras;
use Fx\Prog\Est\Cotacaoemergencia\Grade;
use Fx\Prog\Est\Cotacaoemergencia\Regras as DaCotacao;
use Fx\Prog\Est\Cotacaoemergencia\Tela as DaCotacaoTela;

/**
 * A emergência do S.R.M. para quem tem a C029 95 sem a 94: no legado o item Compras
 * Estoque/Emergência aparece com uma ou outra (srm001/tab.php:55), e lá dentro só as abas de
 * emergência (tab.php:128-147). A lista principal é a Cotação Emergência; as outras são abas.
 * Quem tem a 94 abre est/comprasestoque, que já traz as duas.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // srm001/tab.php:131.
        return 95;
    }

    public function nome(): string
    {
        return 'Cotação Emergência';
    }

    public function titulo(): string
    {
        return 'Emergência';
    }

    /** A principal é a cotação: desligada, o item da faixa cai em est/comprasemergencia. */
    public function ligada(Contexto $contexto): bool
    {
        // srm001/tab.php:132.
        return $contexto->configuracao('desabilitarCotacaoEmergencia') === 'N';
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return (new Grade())->definicao($contexto);
    }

    public function regras(): Regras
    {
        return new DaCotacao();
    }

    public function abasDaLista(): array
    {
        return array(
            'comprasemergencia' => array('rotulo' => 'Compras Emergência', 'tela' => 'est/comprasemergencia'),
        ) + Faltas::ABAS;
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return $aba === '' ? DaCotacaoTela::daLista() : array();
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return (new DaCotacaoTela())->comando($nome, $contexto, $dados);
    }
}
