<?php

namespace Fx\Prog\Imp\Direceber;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;
use Fx\Prog\Fin\Receber\Cadastro;
use Fx\Prog\Fin\Receber\Comandos;
use Fx\Prog\Imp\Di\Regras as DaDi;

/**
 * As contas a receber da D.I. (T002, src/hardness3/prog/imp/imp003/grid.php:1619-1808): lista filha de imp/di. Incluir é o cadastro do
 * financeiro, com a D.I. preenchida e, como no Hardness, com a permissão da D.I.; alterar e baixar são do Contas a Receber.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 49;
    }

    public function nome(): string
    {
        return 'Contas a receber';
    }

    public function titulo(): string
    {
        return 'Título a receber';
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        $comando = Comandos::incluirTitulo($contexto);
        // A lupa do cadastro pede a permissão dele.
        $comando['campos'] = array_map(static fn (array $campo): array => $campo['id'] === 'cliente' ? array('busca' => 'imp/clientesdadi') + $campo : $campo, $comando['campos']);
        return array(array('permissao' => 49, 'descricao' => 'Conta a receber ligada a esta D.I.') + $comando);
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
