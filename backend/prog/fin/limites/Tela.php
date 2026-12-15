<?php

namespace Fx\Prog\Fin\Limites;

use Fx\Framework\Contexto;
use Fx\Framework\Json\Desenho;
use Fx\Framework\Tela\Base;

/**
 * Limite de crédito dos clientes no desktop novo: a aba Clientes da Análise de Crédito do
 * legado (fin007, C029 39). O clique abre a janela livre do cliente
 * (frontend/src/desktop/livres/fin/limites.tsx) com o limite, o que está em aberto e os títulos.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return Limites::PERMISSAO;
    }

    public function nome(): string
    {
        return 'Clientes';
    }

    public function titulo(): string
    {
        return 'Limite de crédito';
    }

    public function tituloEditar(): string
    {
        return 'Limite de crédito';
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
        $janela = Limites::janela($contexto, $id);
        if ($janela === null) {
            return array('erro' => 'Cliente não encontrado.');
        }
        $janela['comandos'] = Desenho::comandos($this->comandos($contexto, $id), $contexto);
        return $janela;
    }

    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        $cliente = $acaoId === null ? null : Limites::cliente($contexto, $acaoId);
        return $cliente === null ? array() : array(Limites::comando($cliente));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return $nome === 'alterarLimite' ? Limites::alterar($contexto, $dados) : null;
    }
}
