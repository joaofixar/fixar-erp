<?php

namespace Fx\Prog\Imp\Dipagar;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;
use Fx\Prog\Fin\Pagar\Cadastro;
use Fx\Prog\Fin\Pagar\Comandos;
use Fx\Prog\Imp\Di\Regras as DaDi;

/**
 * As contas a pagar da D.I. (T015, src/hardness3/prog/imp/imp003/grid.php:1445-1618): lista filha de imp/di. Incluir é o cadastro do
 * financeiro, com a D.I. preenchida e, como no Hardness, com a permissão da D.I.; alterar e baixar são do Contas a Pagar.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 49;
    }

    public function nome(): string
    {
        return 'Contas a pagar';
    }

    public function titulo(): string
    {
        return 'Título a pagar';
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        $comando = Comandos::incluirTitulo($contexto);
        // A lupa do cadastro pede a permissão dele.
        $comando['campos'] = array_map(static fn (array $campo): array => $campo['id'] === 'fornecedor' ? array('busca' => 'imp/fornecedoresdadi') + $campo : $campo, $comando['campos']);
        return array(array('permissao' => 49, 'descricao' => 'Conta a pagar ligada a esta D.I.') + $comando);
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome !== 'incluirTitulo') {
            return null;
        }
        $di = (string) ($dados['pai'] ?? '');
        return (new DaDi())->pertence($contexto, $di) ? Cadastro::incluir($contexto, $dados, $di) : array('ok' => false, 'geral' => DaDi::SEM_DI);
    }
}
