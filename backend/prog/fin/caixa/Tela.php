<?php

namespace Fx\Prog\Fin\Caixa;

use Fx\Framework\Contexto;
use Fx\Framework\Json\Desenho;
use Fx\Framework\Tela\Base;

/**
 * Caixa e Bancos no desktop novo (o fin003 do Hardness, menu Financeiro [37]). A lista são as
 * contas com o saldo; o clique abre a janela livre da conta (frontend/src/desktop/livres/fin/caixa.tsx)
 * com o extrato do período e os comandos. Extrato OFX, regras e conciliação ficam no legado.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return Comandos::PERMISSAO;
    }

    public function nome(): string
    {
        return 'Contas';
    }

    public function titulo(): string
    {
        return 'Conta';
    }

    public function tituloEditar(): string
    {
        return 'Conta';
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
        if ($nome !== 'conta') {
            return null;
        }
        $id = (string) ($dados['id'] ?? '');
        $janela = Contas::janela($contexto, $id, (string) ($dados['de'] ?? ''), (string) ($dados['ate'] ?? ''));
        if ($janela === null) {
            return array('erro' => 'Conta não encontrada nesta empresa.');
        }
        $janela['comandos'] = Desenho::comandos($this->comandos($contexto, $id), $contexto);
        return $janela;
    }

    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        if ($acaoId === null || Contas::conta($contexto, $acaoId) === null) {
            return array();
        }
        // Sem Atualizar saldo (fin003): refazer o saldo pela soma da T019 zeraria as contas da
        // produção, cuja T019 não tem o histórico; o saldo da D007 segue pelos gatilhos.
        return array(Comandos::lancar($contexto), Comandos::transferir($contexto, $acaoId));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return Comandos::executar($nome, $contexto, $dados);
    }
}
