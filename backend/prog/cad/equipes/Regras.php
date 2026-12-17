<?php

namespace Fx\Prog\Cad\Equipes;

use Fx\Dominio\Acesso\Equipes;
use Fx\Dominio\Acesso\Historico;
use Fx\Dominio\Acesso\Importacao;
use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * A equipe só grava depois da virada (antes, a importação reescreve o acesso). Ativar ou
 * desativar muda quem os responsáveis veem e o supervisor dos vendedores no legado. Equipe com
 * membros não se exclui: tire-os pela lista de Usuários.
 */
final class Regras extends Base
{
    public const COM_MEMBROS = 'A equipe ainda tem membros. Tire-os pela lista de Usuários (Equipe de vendas) antes de excluir.';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return $contexto->banco !== null && Importacao::fonte($contexto->banco) !== Importacao::FONTE_FX ? Equipes::ANTES_DA_VIRADA : null;
    }

    public function recusaExcluir(Contexto $contexto, string $id): ?string
    {
        $membros = $contexto->banco?->consultar('SELECT 1 FROM fx_equipe_membro WHERE equipe = ? LIMIT 1', array($id));
        return is_array($membros) && $membros !== array() ? self::COM_MEMBROS : null;
    }

    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        if ($contexto->banco !== null) {
            Historico::registrar($contexto->banco, $contexto->usuario, Historico::EQUIPE, (int) $id, 'Criou a equipe');
        }
        return array();
    }

    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        if ($contexto->banco !== null) {
            Equipes::acertarMembros($contexto->banco, (int) $id);
            Historico::registrar($contexto->banco, $contexto->usuario, Historico::EQUIPE, (int) $id, 'Alterou a equipe');
        }
        return array();
    }
}
