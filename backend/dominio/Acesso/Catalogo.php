<?php

namespace Fx\Dominio\Acesso;

use Fx\Framework\Banco\Conexao;

/**
 * O catálogo de permissões do acesso próprio (docs/adr/0061). Cada permissão é uma chave com nome
 * e aponta para uma C029, que o legado ainda lê pela C030. A ligação é de um para um.
 *
 * Toda C029 vale desde o primeiro dia: a que ainda não ganhou nome é a chave "legado.N", com a
 * descrição da própria C029. Dar nome a uma permissão é pôr a chave em NOMEADAS; normalizar()
 * troca, nos perfis, a "legado.N" antiga pela chave nova, sem perder marcação.
 */
final class Catalogo
{
    public const PREFIXO_LEGADO = 'legado.';

    /**
     * As permissões que já têm nome: chave => [rótulo, módulo, C029]. As telas migradas pedem por
     * estas chaves (Contexto::pode). Fica vazia até as telas trocarem o número pelo nome.
     *
     * @var array<string, array{0: string, 1: string, 2: int}>
     */
    public const NOMEADAS = array();

    /**
     * As permissões que só existem no sistema novo (sem C029, o espelho não as leva ao legado):
     * chave => [rótulo, módulo].
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const PROPRIAS = array(
        Visibilidade::SEM_LIMITE => array('Aprovar orçamento e pedido de qualquer alçada', 'Vendas'),
        self::COMPRAS_SEM_LIMITE => array('Aprovar ordem de compra de qualquer valor', 'Compras'),
        self::PO_SEM_LIMITE => array('Aprovar Purchase Order de qualquer valor', 'Comex'),
    );

    /** Aprova OC acima dos limites da pessoa (est/ordemanalise/Alcada.php). */
    public const COMPRAS_SEM_LIMITE = 'compras.oc.sem_limite';

    /** Aprova PO acima dos limites da pessoa (imp/poanalise/Alcada.php). */
    public const PO_SEM_LIMITE = 'comex.po.sem_limite';

    /**
     * A chave de uma C029: a nomeada que aponta para ela, senão "legado.N".
     *
     * @param array<string, array{0: string, 1: string, 2: int}>|null $nomeadas para os testes
     */
    public static function chaveDaC029(int $c029, ?array $nomeadas = null): string
    {
        foreach ($nomeadas ?? self::NOMEADAS as $chave => $dados) {
            if ($dados[2] === $c029) {
                return $chave;
            }
        }
        return self::PREFIXO_LEGADO . $c029;
    }

    /**
     * A C029 de uma chave, ou null se a chave não existe.
     *
     * @param array<string, array{0: string, 1: string, 2: int}>|null $nomeadas para os testes
     */
    public static function c029DaChave(string $chave, ?array $nomeadas = null): ?int
    {
        $nomeadas ??= self::NOMEADAS;
        if (isset($nomeadas[$chave])) {
            return $nomeadas[$chave][2];
        }
        if (str_starts_with($chave, self::PREFIXO_LEGADO)) {
            $numero = substr($chave, strlen(self::PREFIXO_LEGADO));
            return ctype_digit($numero) && (int) $numero > 0 ? (int) $numero : null;
        }
        return null;
    }

    /**
     * Todas as permissões: as C029 do banco, cada uma com a sua chave, e o rótulo da nomeada quando
     * houver. A ordem é a do grupo e da descrição da C029.
     *
     * @param array<string, array{0: string, 1: string, 2: int}>|null $nomeadas para os testes
     * @return list<array{chave: string, rotulo: string, modulo: string, tipo: string, c029: int}>|false
     */
    public static function todas(Conexao $banco, ?array $nomeadas = null): array|false
    {
        $nomeadas ??= self::NOMEADAS;
        $linhas = $banco->consultar(
            'SELECT C029_Id, C029_Descricao_Acesso, C029_Grupo, C029_Flag_Tipo FROM C029 ORDER BY C029_Grupo, C029_Descricao_Acesso, C029_Id'
        );
        if ($linhas === false) {
            return false;
        }
        $todas = array();
        foreach ($linhas as $linha) {
            $c029 = (int) ($linha['C029_Id'] ?? 0);
            if ($c029 <= 0) {
                continue;
            }
            $chave = self::chaveDaC029($c029, $nomeadas);
            $todas[] = array(
                'chave' => $chave,
                'rotulo' => isset($nomeadas[$chave]) ? $nomeadas[$chave][0] : trim((string) ($linha['C029_Descricao_Acesso'] ?? '')),
                'modulo' => isset($nomeadas[$chave]) ? $nomeadas[$chave][1] : trim((string) ($linha['C029_Grupo'] ?? '')),
                'tipo' => (string) ($linha['C029_Flag_Tipo'] ?? '') === 'A' ? 'acao' : 'menu',
                'c029' => $c029,
            );
        }
        return $todas;
    }

    /**
     * Troca nos perfis a "legado.N" pela chave nomeada da mesma C029. Roda antes de ler ou gravar o
     * acesso e não faz nada quando já está em dia. false se o banco recusou.
     *
     * @param array<string, array{0: string, 1: string, 2: int}>|null $nomeadas para os testes
     */
    public static function normalizar(Conexao $banco, ?array $nomeadas = null): bool
    {
        foreach ($nomeadas ?? self::NOMEADAS as $chave => $dados) {
            $antiga = self::PREFIXO_LEGADO . $dados[2];
            // O perfil que já tem as duas fica só com a nova.
            $ok = $banco->executar(
                'DELETE a FROM fx_perfil_permissao a JOIN fx_perfil_permissao b ON b.perfil = a.perfil AND b.permissao = ?'
                . ' WHERE a.permissao = ?',
                array($chave, $antiga)
            );
            if ($ok === false || $banco->executar('UPDATE fx_perfil_permissao SET permissao = ? WHERE permissao = ?', array($chave, $antiga)) === false) {
                return false;
            }
        }
        return true;
    }
}
