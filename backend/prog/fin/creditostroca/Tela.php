<?php

namespace Fx\Prog\Fin\Creditostroca;

use Fx\Framework\Contexto;
use Fx\Framework\Json\Desenho;
use Fx\Framework\Tela\Base;

/**
 * Créditos Troca no desktop novo (fin001ContentCreditoTrocaCentral, C029 35). O clique abre a
 * janela livre do cliente (frontend/src/desktop/livres/fin/creditostroca.tsx) com o saldo e os
 * lançamentos que o formam, e o Abater saldo num título a receber em aberto (Abatimento).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return Creditos::PERMISSAO;
    }

    public function nome(): string
    {
        return 'Clientes';
    }

    public function titulo(): string
    {
        return 'Créditos Troca';
    }

    public function tituloEditar(): string
    {
        return 'Crédito troca';
    }

    public function edicao(): string
    {
        return 'livre';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome !== 'cliente') {
            return null;
        }
        $id = (string) ($dados['id'] ?? '');
        $janela = Creditos::janela($contexto, $id);
        if ($janela === null) {
            return array('erro' => 'Cliente não encontrado.');
        }
        $janela['titulos'] = Abatimento::titulos($contexto, $id);
        $janela['comandos'] = Desenho::comandos(array(Creditos::comando(), Abatimento::comando($janela['titulos'])), $contexto);
        return $janela;
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return match ($nome) {
            Creditos::RECALCULAR => Creditos::recalcular($contexto, $dados),
            Abatimento::COMANDO => Abatimento::abater($contexto, $dados),
            default => null,
        };
    }
}
