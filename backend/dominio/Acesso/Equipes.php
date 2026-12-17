<?php

namespace Fx\Dominio\Acesso;

use Fx\Framework\Banco\Conexao;

/**
 * As equipes de vendas (docs/adr/0061; decisão do Jhon de 16/12/2026): responsáveis e vendedores.
 * Com a visibilidade "equipe" no perfil, o responsável vê os clientes, documentos e títulos dos
 * vendedores da equipe. Só existem no sistema novo, então só se gravam depois da virada.
 *
 * Para o legado, que só conhece um supervisor por usuário: o vendedor recebe como supervisor
 * (C007_C007_Id) o primeiro responsável da primeira equipe dele; o responsável que não é
 * diretor passa a supervisor ('S') e o membro sem tipo, a vendedor ('V').
 */
final class Equipes
{
    public const RESPONSAVEL = 'responsavel';
    public const VENDEDOR = 'vendedor';
    public const ANTES_DA_VIRADA = 'As equipes passam a valer depois da virada do acesso (acessos.php virar).';
    public const SEM_NOME = 'Dê um nome à equipe.';
    public const SEM_RESPONSAVEL = 'A equipe precisa de ao menos um responsável.';
    public const NAO_ACHADA = 'Equipe não encontrada.';
    public const FALHA = 'Não foi possível gravar a equipe. Tente de novo.';
    // O vendedor fica numa equipe só (o legado só guarda um supervisor); responsável pode estar em várias.
    public const OUTRA_EQUIPE = '%s já é vendedor da equipe %s. Tire de lá antes.';

    /** @return list<array{id: int, nome: string, ativo: bool, membros: list<array{usuario: int, nome: string, papel: string}>}> */
    public static function listar(Conexao $banco): array
    {
        $equipes = $banco->consultar('SELECT id, nome, ativo FROM fx_equipe ORDER BY nome, id');
        $membros = $banco->consultar(
            "SELECT m.equipe, m.usuario, m.papel, COALESCE(NULLIF(u.nome, ''), u.login) AS nome FROM fx_equipe_membro m"
            . " JOIN fx_usuario u ON u.id = m.usuario ORDER BY m.papel = 'vendedor', nome"
        );
        $porEquipe = array();
        foreach (is_array($membros) ? $membros : array() as $m) {
            $porEquipe[(int) $m['equipe']][] = array('usuario' => (int) $m['usuario'], 'nome' => (string) $m['nome'], 'papel' => (string) $m['papel']);
        }
        $saida = array();
        foreach (is_array($equipes) ? $equipes : array() as $e) {
            $saida[] = array('id' => (int) $e['id'], 'nome' => (string) $e['nome'], 'ativo' => (int) $e['ativo'] === 1, 'membros' => $porEquipe[(int) $e['id']] ?? array());
        }
        return $saida;
    }

    /**
     * Inclui (id 0) ou altera a equipe com estes membros. Devolve o id, ou a mensagem da recusa.
     *
     * @param array<int, string> $membros usuario => papel (responsavel|vendedor)
     */
    public static function gravar(Conexao $banco, int $id, string $nome, bool $ativo, array $membros, int $autor): int|string
    {
        if (Importacao::fonte($banco) !== Importacao::FONTE_FX) {
            return self::ANTES_DA_VIRADA;
        }
        $nome = mb_substr(trim($nome), 0, 60);
        if ($nome === '') {
            return self::SEM_NOME;
        }
        $membros = array_filter($membros, static fn (string $papel, int $usuario): bool => $usuario > 0 && in_array($papel, array(self::RESPONSAVEL, self::VENDEDOR), true), ARRAY_FILTER_USE_BOTH);
        if (!in_array(self::RESPONSAVEL, $membros, true)) {
            return self::SEM_RESPONSAVEL;
        }
        $vendedores = array_keys($membros, self::VENDEDOR, true);
        if ($vendedores !== array()) {
            $outra = $banco->consultar(
                "SELECT m.usuario, e.nome AS equipe, COALESCE(NULLIF(u.nome, ''), u.login, m.usuario) AS nome FROM fx_equipe_membro m"
                . ' JOIN fx_equipe e ON e.id = m.equipe LEFT JOIN fx_usuario u ON u.id = m.usuario'
                . " WHERE m.papel = 'vendedor' AND m.equipe <> ? AND m.usuario IN (" . implode(', ', array_map('intval', $vendedores)) . ') LIMIT 1',
                array($id)
            );
            if (is_array($outra) && isset($outra[0])) {
                return sprintf(self::OUTRA_EQUIPE, (string) $outra[0]['nome'], (string) $outra[0]['equipe']);
            }
        }
        $antes = $id > 0 ? $banco->consultar('SELECT usuario FROM fx_equipe_membro WHERE equipe = ?', array($id)) : array();
        if ($id > 0 && $banco->consultar('SELECT id FROM fx_equipe WHERE id = ?', array($id)) === array()) {
            return self::NAO_ACHADA;
        }
        if (!is_array($antes) || !$banco->iniciar()) {
            return self::FALHA;
        }
        if ($id > 0) {
            $ok = $banco->executar('UPDATE fx_equipe SET nome = ?, ativo = ? WHERE id = ?', array($nome, $ativo ? 1 : 0, $id)) !== false;
        } else {
            $novo = $banco->executar('INSERT INTO fx_equipe (nome, ativo) VALUES (?, ?)', array($nome, $ativo ? 1 : 0));
            $ok = $novo !== false && (int) $novo > 0;
            $id = $ok ? (int) $novo : 0;
        }
        $ok = $ok && $banco->executar('DELETE FROM fx_equipe_membro WHERE equipe = ?', array($id)) !== false;
        foreach ($membros as $usuario => $papel) {
            $ok = $ok && $banco->executar('INSERT INTO fx_equipe_membro (equipe, usuario, papel) VALUES (?, ?, ?)', array($id, $usuario, $papel)) !== false;
        }
        $tocados = array_unique(array_merge(array_keys($membros), array_map(static fn (array $l): int => (int) $l['usuario'], $antes)));
        $ok = $ok && self::ajustar($banco, $tocados)
            && Historico::registrar($banco, $autor, Historico::EQUIPE, $id, 'Gravou a equipe', self::resumo($nome, $ativo, $membros));
        if (!$ok || !$banco->confirmar()) {
            $banco->desfazer();
            return self::FALHA;
        }
        self::depois($banco);
        return $id;
    }

    /**
     * Põe (ou troca o papel de) estes usuários na equipe, ou tira (papel vazio). Os outros membros
     * ficam como estão. Devolve quantos mudaram, ou a recusa.
     *
     * @param list<int> $usuarios
     */
    public static function membros(Conexao $banco, int $equipe, array $usuarios, string $papel, int $autor): int|string
    {
        $linha = $banco->consultar('SELECT id, nome, ativo FROM fx_equipe WHERE id = ?', array($equipe));
        if (!is_array($linha) || !isset($linha[0])) {
            return Importacao::fonte($banco) !== Importacao::FONTE_FX ? self::ANTES_DA_VIRADA : self::NAO_ACHADA;
        }
        $atuais = $banco->consultar('SELECT usuario, papel FROM fx_equipe_membro WHERE equipe = ?', array($equipe));
        if (!is_array($atuais)) {
            return self::FALHA;
        }
        $membros = array();
        foreach ($atuais as $m) {
            $membros[(int) $m['usuario']] = (string) $m['papel'];
        }
        foreach ($usuarios as $usuario) {
            if ($papel === '') {
                unset($membros[(int) $usuario]);
            } else {
                $membros[(int) $usuario] = $papel;
            }
        }
        $gravou = self::gravar($banco, $equipe, (string) $linha[0]['nome'], (int) $linha[0]['ativo'] === 1, $membros, $autor);
        if (!is_int($gravou)) {
            return $gravou;
        }
        $acao = $papel === '' ? 'Saiu da equipe ' : 'Entrou na equipe ';
        foreach ($usuarios as $usuario) {
            Historico::registrar($banco, $autor, Historico::USUARIO, (int) $usuario, $acao . $linha[0]['nome'], $papel === self::RESPONSAVEL ? 'Responsável' : ($papel === '' ? '' : 'Vendedor'));
        }
        return count($usuarios);
    }

    /**
     * Depois de a equipe mudar por fora (a ficha de cad/equipes: nome, ativa), acerta o supervisor e
     * o tipo dos membros e espelha. Roda dentro da transação de quem chama.
     */
    public static function acertarMembros(Conexao $banco, int $equipe): bool
    {
        $membros = $banco->consultar('SELECT usuario FROM fx_equipe_membro WHERE equipe = ?', array($equipe));
        return is_array($membros) && self::ajustar($banco, array_map(static fn (array $l): int => (int) $l['usuario'], $membros));
    }

    public static function excluir(Conexao $banco, int $id, int $autor): true|string
    {
        if (Importacao::fonte($banco) !== Importacao::FONTE_FX) {
            return self::ANTES_DA_VIRADA;
        }
        $antes = $banco->consultar('SELECT usuario FROM fx_equipe_membro WHERE equipe = ?', array($id));
        if (!is_array($antes) || !$banco->iniciar()) {
            return self::FALHA;
        }
        $ok = $banco->executar('DELETE FROM fx_equipe_membro WHERE equipe = ?', array($id)) !== false
            && $banco->executar('DELETE FROM fx_equipe WHERE id = ?', array($id)) !== false
            && self::ajustar($banco, array_map(static fn (array $l): int => (int) $l['usuario'], $antes))
            && Historico::registrar($banco, $autor, Historico::EQUIPE, $id, 'Excluiu a equipe');
        if (!$ok || !$banco->confirmar()) {
            $banco->desfazer();
            return self::FALHA;
        }
        self::depois($banco);
        return true;
    }

    /**
     * Supervisor e tipo dos usuários tocados, pelo que as equipes dizem agora, e o espelho no legado.
     *
     * @param list<int> $usuarios
     */
    private static function ajustar(Conexao $banco, array $usuarios): bool
    {
        foreach ($usuarios as $usuario) {
            $papeis = $banco->consultar(
                'SELECT m.papel, (SELECT MIN(r.usuario) FROM fx_equipe_membro r WHERE r.equipe = m.equipe AND r.papel = ? AND r.usuario <> m.usuario) AS responsavel'
                . ' FROM fx_equipe_membro m JOIN fx_equipe e ON e.id = m.equipe AND e.ativo = 1 WHERE m.usuario = ? ORDER BY m.equipe',
                array(self::RESPONSAVEL, $usuario)
            );
            $tipo = $banco->consultar('SELECT tipo FROM fx_usuario_comercial WHERE usuario = ?', array($usuario));
            if (!is_array($papeis) || !is_array($tipo)) {
                return false;
            }
            $atual = (string) ($tipo[0]['tipo'] ?? '');
            $responsavel = in_array(self::RESPONSAVEL, array_column($papeis, 'papel'), true);
            $supervisor = null;
            foreach ($papeis as $linha) {
                if ($linha['papel'] === self::VENDEDOR && (int) $linha['responsavel'] > 0) {
                    $supervisor = (int) $linha['responsavel'];
                    break;
                }
            }
            $novo = $atual;
            if ($responsavel && $atual !== 'diretor') {
                $novo = 'supervisor';
            } elseif ($papeis !== array() && $atual === '') {
                $novo = 'vendedor';
            }
            $ok = $banco->executar(
                'INSERT INTO fx_usuario_comercial (usuario, tipo, supervisor) VALUES (?, ?, ?)'
                . ' ON DUPLICATE KEY UPDATE tipo = VALUES(tipo), supervisor = ' . ($papeis === array() ? 'supervisor' : 'VALUES(supervisor)'),
                array($usuario, $novo, $supervisor)
            );
            if ($ok === false || !Espelho::usuario($banco, $usuario)) {
                return false;
            }
        }
        return true;
    }

    /** @param array<int, string> $membros */
    private static function resumo(string $nome, bool $ativo, array $membros): string
    {
        $contagem = array_count_values($membros);
        return $nome . ($ativo ? '' : ' (inativa)') . ': ' . ($contagem[self::RESPONSAVEL] ?? 0) . ' responsável(is), '
            . ($contagem[self::VENDEDOR] ?? 0) . ' vendedor(es)';
    }

    private static function depois(Conexao $banco): void
    {
        $base = $banco->consultar('SELECT DATABASE() AS base');
        Espelho::limparCache(is_array($base) ? (string) ($base[0]['base'] ?? '') : '');
    }
}
