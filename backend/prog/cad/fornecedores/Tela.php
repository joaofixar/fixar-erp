<?php

namespace Fx\Prog\Cad\Fornecedores;

use Fx\Framework\Contexto;
use Fx\Prog\Cad\D024\Papel;
use Fx\Prog\Cad\D024\Regras;
use Fx\Prog\Cad\D024\TelaDoPapel;
use Fx\Prog\Est\Srm\Chamada;

/**
 * Fornecedores: quem vende para a Fixar. Os registros da D024 com D024_Flag_Fornecedor = S.
 * O cabeçalho abre o S.R.M. desse fornecedor (cad001/outro.php:37-47).
 */
final class Tela extends TelaDoPapel
{
    public function papel(): Papel
    {
        return Papel::fornecedor();
    }

    public function permissao(): ?int
    {
        // shortcut: a C029 1 (Cliente/Fornecedor) do cad001, até cada tela ganhar a sua.
        return 1;
    }

    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        $comandos = parent::comandos($contexto, $acaoId);
        if ($acaoId !== null && $acaoId !== '') {
            $comandos[] = Chamada::comando();
        }
        return $comandos;
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome !== 'srm') {
            return parent::comando($nome, $contexto, $dados);
        }
        $id = (string) ($dados['chave'] ?? '');
        $registro = Regras::registro($contexto, $id);
        if ($registro === null || ($registro['D024_Flag_Fornecedor'] ?? '') !== 'S' || !Regras::daEmpresa($contexto, $registro)) {
            return array('ok' => false, 'geral' => 'Cadastro não encontrado.');
        }
        return Chamada::doFornecedor($contexto, $id, (string) ($registro['D024_Nome_Empresa'] ?? ''));
    }
}
