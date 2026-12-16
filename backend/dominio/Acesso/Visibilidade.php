<?php

namespace Fx\Dominio\Acesso;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Seguranca\Acesso;

/**
 * O que cada um vê das vendas (docs/adr/0061): a carteira de clientes (e os documentos e títulos
 * desses clientes) e a alçada que aprova.
 *
 * Antes da virada vale a regra de hoje, pela C007: o vendedor de fato ('V') só vê os clientes
 * dele; os outros veem tudo; o diretor ('D') aprova qualquer alçada. Depois da virada:
 *  - o perfil diz a visibilidade: todos, equipe (a pessoa e quem está nas equipes de vendas que ela
 *    é responsável) ou meus (só a própria carteira);
 *  - o vendedor de fato fica sempre em "meus", seja qual for o perfil;
 *  - aprova qualquer alçada quem é administrador, tem a permissão vendas.alcada.sem_limite no
 *    perfil, ou ainda é "Diretoria (importado)" (o 'D' do legado, para enxugar aos poucos).
 */
final class Visibilidade
{
    public const TODOS = 'todos';
    public const EQUIPE = 'equipe';
    public const MEUS = 'meus';
    public const OPCOES = array(self::TODOS => 'Todos os clientes', self::EQUIPE => 'Da equipe', self::MEUS => 'Só os meus');
    public const SEM_LIMITE = 'vendas.alcada.sem_limite';

    /** O tipo comercial do legado (C007_Flag_Vendedor), que o espelho mantém igual ao do sistema novo. */
    public static function letra(Conexao $banco, int $usuario): string
    {
        if ($usuario <= 0) {
            return '';
        }
        $linhas = $banco->consultar('SELECT C007_Flag_Vendedor FROM C007 WHERE C007_Id = ?', array($usuario));
        return is_array($linhas) ? (string) ($linhas[0]['C007_Flag_Vendedor'] ?? '') : '';
    }

    public static function vendedorDeFato(Conexao $banco, int $usuario): bool
    {
        return self::letra($banco, $usuario) === 'V';
    }

    /** A visibilidade do perfil (depois da virada). */
    public static function doPerfil(Conexao $banco, int $perfil): string
    {
        $linhas = $perfil > 0 ? $banco->consultar('SELECT visibilidade FROM fx_perfil WHERE id = ?', array($perfil)) : array();
        $valor = is_array($linhas) ? (string) ($linhas[0]['visibilidade'] ?? '') : '';
        return isset(self::OPCOES[$valor]) ? $valor : self::TODOS;
    }

    /**
     * De quais vendedores (D024_C007_Vendedor_Interno) a pessoa vê os clientes. null = todos.
     *
     * @return list<int>|null
     */
    public static function vendedores(Conexao $banco, int $usuario, int $perfil): ?array
    {
        if ($usuario <= 0) {
            return array();
        }
        $deFato = self::vendedorDeFato($banco, $usuario);
        if (Acesso::fonte($banco) === null) {
            return $deFato ? array($usuario) : null;
        }
        $visibilidade = $deFato ? self::MEUS : self::doPerfil($banco, $perfil);
        if ($visibilidade === self::TODOS) {
            return null;
        }
        $ids = array($usuario);
        if ($visibilidade === self::EQUIPE) {
            $membros = $banco->consultar(
                'SELECT DISTINCT m.usuario FROM fx_equipe_membro r JOIN fx_equipe e ON e.id = r.equipe AND e.ativo = 1'
                . " JOIN fx_equipe_membro m ON m.equipe = r.equipe WHERE r.usuario = ? AND r.papel = 'responsavel' ORDER BY m.usuario",
                array($usuario)
            );
            foreach (is_array($membros) ? $membros : array() as $linha) {
                $ids[] = (int) $linha['usuario'];
            }
        }
        return array_values(array_unique($ids));
    }

    /** Aprova orçamento e pedido de qualquer alçada. */
    public static function semLimite(Conexao $banco, int $usuario): bool
    {
        if (self::letra($banco, $usuario) === 'D') {
            return true;
        }
        if (Acesso::fonte($banco) === null) {
            return false;
        }
        if (Acesso::administrador($banco, $usuario)) {
            return true;
        }
        $linhas = $banco->consultar(
            'SELECT 1 FROM fx_usuario_empresa e JOIN fx_perfil_permissao p ON p.perfil = e.perfil AND p.permissao = ?'
            . ' WHERE e.usuario = ? LIMIT 1',
            array(self::SEM_LIMITE, $usuario)
        );
        return is_array($linhas) && $linhas !== array();
    }
}
