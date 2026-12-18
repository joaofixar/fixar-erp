<?php

namespace Fx\Prog\Fin\Creditostroca;

use Fx\Framework\Contexto;
use Fx\Framework\Json\Desenho;
use Fx\Framework\Tela\Base;

/**
 * Créditos Troca no desktop novo (fin001ContentCreditoTrocaCentral, C029 35). O clique abre a
 * janela livre do cliente (frontend/src/desktop/livres/fin/creditostroca.tsx) com o saldo e os
 * lançamentos que o formam.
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
        $janela['comandos'] = Desenho::comandos($this->comandos($contexto, $id), $contexto);
        return $janela;
    }

    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        return $acaoId === null ? array() : array(Creditos::comando());
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return $nome === Creditos::RECALCULAR ? Creditos::recalcular($contexto, $dados) : null;
    }
}
