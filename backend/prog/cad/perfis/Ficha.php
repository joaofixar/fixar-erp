<?php

namespace Fx\Prog\Cad\Perfis;

use Fx\Dominio\Acesso\Historico;
use Fx\Dominio\Acesso\Leitura;
use Fx\Dominio\Acesso\Visibilidade;
use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Auditoria;
use Fx\Framework\Seguranca\Acesso;
use Fx\Prog\Cad\Perfilacessos\Grade as Opcoes;

/**
 * A ficha do perfil na bancada (frontend/src/desktop/livres/cad/perfil.tsx; revisão de 16/12/2026):
 * nome, o que vê das vendas e as permissões agrupadas por módulo (o C029_Grupo), gravadas de uma vez.
 *
 * As permissões continuam na C030 (o legado lê dali) e o Acesso::refletir traz a mudança para as
 * tabelas próprias depois da virada. Clientes que vê e Aprova qualquer alçada só existem no sistema
 * novo: antes da virada aparecem e não se gravam.
 */
final class Ficha
{
    public const SEM_NOME = 'Dê um nome ao perfil.';
    public const NAO_ACHADO = 'Perfil não encontrado.';
    public const FALHA = 'Não foi possível gravar o perfil. Tente de novo.';
    public const ANTES_DA_VIRADA = 'Clientes que vê e Aprova qualquer alçada passam a valer depois da virada do acesso (acessos.php virar).';
    private const TAMANHO_DO_NOME = 50;

    /** @return array<string, mixed>|null */
    public static function ler(Contexto $contexto, string $id): ?array
    {
        $banco = $contexto->banco;
        if ($banco === null || ($id !== '' && !ctype_digit($id))) {
            return null;
        }
        $nome = '';
        if ($id !== '') {
            $linhas = $banco->consultar('SELECT C021_Nome_Perfil FROM C021 WHERE C021_Id = ?', array($id));
            if (!is_array($linhas) || !isset($linhas[0])) {
                return null;
            }
            $nome = trim((string) $linhas[0]['C021_Nome_Perfil']);
        }
        $virada = Acesso::fonte($banco) !== null;
        $inspecao = $id === '' ? null : Inspecao::doPerfil($contexto, $id);
        return array(
            'id' => $id,
            'nome' => $nome,
            'virada' => $virada,
            'aviso' => $virada ? '' : self::ANTES_DA_VIRADA,
            'visibilidade' => $id !== '' && $virada ? Visibilidade::doPerfil($banco, (int) $id) : Visibilidade::TODOS,
            'semLimite' => $id !== '' && $virada && in_array(Visibilidade::SEM_LIMITE, Leitura::chaves($banco, (int) $id), true),
            'opcoesDeVisibilidade' => array_map(static fn (string $valor, string $rotulo): array => array('valor' => $valor, 'rotulo' => $rotulo), array_keys(Visibilidade::OPCOES), Visibilidade::OPCOES),
            'modulos' => self::modulos($contexto, $id),
            'perfis' => self::perfis($contexto, $id),
            'secoes' => $inspecao['secoes'] ?? array(),
            // No painel: quem usa e o histórico. As permissões já estão na ficha.
            'tabelas' => array_values(array_filter($inspecao['tabelas'] ?? array(), static fn (array $t): bool => $t['id'] !== 'permissoes')),
        );
    }

    /**
     * As opções do menu e as ações (C029) por módulo, com a marca do perfil. Respeita os módulos
     * contratados da empresa, como a lista de acessos do legado.
     *
     * @return list<array{nome: string, permissoes: list<array{id: string, rotulo: string, tipo: string, liberada: bool}>}>
     */
    private static function modulos(Contexto $contexto, string $id): array
    {
        $sql = "SELECT C029_Id, CONVERT(IFNULL(NULLIF(TRIM(C029_Grupo), ''), 'Outros') USING utf8mb4) AS grupo,"
            . " CONVERT(IFNULL(C029_Descricao_Acesso, '') USING utf8mb4) AS descricao, C029_Flag_Tipo,"
            . " EXISTS (SELECT 1 FROM C030 WHERE C030_C021_Id = ? AND c030_C029_Id = C029_Id AND C030_Acesso_Liberado = 'S') AS liberada"
            . ' FROM C029';
        if ($contexto->configuracao('tipoSistema') === 'M') {
            $sql .= ' WHERE C029_Flag_Modulo IN (' . implode(', ', Opcoes::modulos($contexto)) . ')';
        }
        $linhas = $contexto->banco?->consultar($sql . ' ORDER BY grupo, C029_Flag_Tipo DESC, descricao', array($id === '' ? '0' : $id));
        $porModulo = array();
        foreach (is_array($linhas) ? $linhas : array() as $l) {
            $porModulo[(string) $l['grupo']][] = array(
                'id' => (string) $l['C029_Id'],
                'rotulo' => trim((string) $l['descricao']),
                'tipo' => (string) $l['C029_Flag_Tipo'] === 'A' ? 'Ação' : 'Menu',
                'liberada' => (int) $l['liberada'] === 1,
            );
        }
        $saida = array();
        foreach ($porModulo as $nome => $permissoes) {
            $saida[] = array('nome' => $nome, 'permissoes' => $permissoes);
        }
        return $saida;
    }

    /** @return list<array{valor: string, rotulo: string}> os outros perfis, para copiar as permissões */
    private static function perfis(Contexto $contexto, string $id): array
    {
        $linhas = $contexto->banco?->consultar('SELECT C021_Id, C021_Nome_Perfil FROM C021 WHERE C021_Id <> ? ORDER BY C021_Nome_Perfil', array($id === '' ? '0' : $id));
        return array_map(static fn (array $l): array => array('valor' => (string) $l['C021_Id'], 'rotulo' => trim((string) $l['C021_Nome_Perfil'])), is_array($linhas) ? $linhas : array());
    }

    /**
     * Grava nome, permissões que mudaram e, depois da virada, o que vê das vendas.
     *
     * @param array<string, mixed> $dados chave, nome, visibilidade, semLimite (S/N), liberar e bloquear (C029 separadas por vírgula)
     * @return array{ok: bool, chave?: string, erros?: array<string, string>, geral?: string}
     */
    public static function gravar(Contexto $contexto, array $dados): array
    {
        $banco = $contexto->banco;
        $id = trim((string) ($dados['chave'] ?? ''));
        $nome = mb_substr(mb_strtoupper(trim((string) ($dados['nome'] ?? '')), 'UTF-8'), 0, self::TAMANHO_DO_NOME);
        if ($banco === null || ($id !== '' && !ctype_digit($id))) {
            return array('ok' => false, 'geral' => self::NAO_ACHADO);
        }
        if ($nome === '') {
            return array('ok' => false, 'erros' => array('nome' => self::SEM_NOME));
        }
        $antes = $id === '' ? array() : $banco->consultar('SELECT C021_Nome_Perfil FROM C021 WHERE C021_Id = ?', array($id));
        if ($id !== '' && (!is_array($antes) || !isset($antes[0]))) {
            return array('ok' => false, 'geral' => self::NAO_ACHADO);
        }
        $existentes = array_map('strval', array_column(is_array($ids = $banco->consultar('SELECT C029_Id FROM C029')) ? $ids : array(), 'C029_Id'));
        $liberar = array_values(array_intersect(self::lista($dados['liberar'] ?? ''), $existentes));
        $bloquear = array_values(array_diff(array_intersect(self::lista($dados['bloquear'] ?? ''), $existentes), $liberar));
        if (!$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        if ($id === '') {
            $novo = $banco->executar('INSERT INTO C021 (C021_Nome_Perfil) VALUES (?)', array($nome));
            $ok = $novo !== false && (int) $novo > 0;
            $id = $ok ? (string) $novo : '';
        } else {
            $ok = $banco->executar('UPDATE C021 SET C021_Nome_Perfil = ? WHERE C021_Id = ?', array($nome, $id)) !== false;
        }
        foreach (array('S' => $liberar, 'N' => $bloquear) as $valor => $c029s) {
            foreach ($c029s as $c029) {
                $ok = $ok && self::marcar($banco, $id, $c029, $valor);
            }
        }
        if (!$ok || !$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::FALHA);
        }
        // Limpa o cache do legado e, depois da virada, traz o perfil para as tabelas próprias.
        Acesso::refletir($banco, 'C030', array('C030_C021_Id' => $id));
        $detalhe = array();
        if ($liberar !== array()) {
            $detalhe[] = 'liberou ' . self::rotulos($banco, $liberar);
        }
        if ($bloquear !== array()) {
            $detalhe[] = 'bloqueou ' . self::rotulos($banco, $bloquear);
        }
        if (Acesso::fonte($banco) !== null) {
            $visibilidade = (string) ($dados['visibilidade'] ?? '');
            if (isset(Visibilidade::OPCOES[$visibilidade])) {
                $semLimite = ($dados['semLimite'] ?? '') === 'S';
                $banco->executar('UPDATE fx_perfil SET visibilidade = ? WHERE id = ?', array($visibilidade, $id));
                $banco->executar(
                    $semLimite ? 'INSERT IGNORE INTO fx_perfil_permissao (perfil, permissao) VALUES (?, ?)' : 'DELETE FROM fx_perfil_permissao WHERE perfil = ? AND permissao = ?',
                    array($id, Visibilidade::SEM_LIMITE)
                );
                $detalhe[] = 'clientes: ' . Visibilidade::OPCOES[$visibilidade] . '; qualquer alçada: ' . ($semLimite ? 'sim' : 'não');
            }
        }
        Historico::registrar($banco, $contexto->usuario, Historico::PERFIL, (int) $id, $antes === array() ? 'Criou o perfil' : 'Gravou o perfil', implode('; ', $detalhe));
        $mudou = is_array($antes) && isset($antes[0]) ? trim((string) $antes[0]['C021_Nome_Perfil']) !== $nome : true;
        if ($mudou) {
            $auditoria = Auditoria::sql($antes === array() ? 'I' : 'U', 'C021', $id, array('C021_Nome_Perfil' => array($antes[0]['C021_Nome_Perfil'] ?? null, $nome)), 'C021', $contexto->usuario, $contexto->ip);
            if ($auditoria !== '') {
                $banco->executar($auditoria);
            }
        }
        return array('ok' => true, 'chave' => $id);
    }

    private static function marcar(\Fx\Framework\Banco\Conexao $banco, string $perfil, string $c029, string $valor): bool
    {
        $linha = $banco->consultar('SELECT C030_Id FROM C030 WHERE C030_C021_Id = ? AND c030_C029_Id = ? ORDER BY C030_Id LIMIT 1', array($perfil, $c029));
        if (!is_array($linha)) {
            return false;
        }
        if (isset($linha[0])) {
            return $banco->executar('UPDATE C030 SET C030_Acesso_Liberado = ? WHERE C030_C021_Id = ? AND c030_C029_Id = ?', array($valor, $perfil, $c029)) !== false;
        }
        return $valor === 'N' || $banco->executar(
            'INSERT INTO C030 (C030_C021_Id, c030_C029_Id, C030_Id_Perfil, C030_Acesso_Liberado) VALUES (?, ?, ?, ?)',
            array($perfil, $c029, $perfil, $valor)
        ) !== false;
    }

    /** @return list<string> */
    private static function lista(mixed $valor): array
    {
        $itens = is_array($valor) ? $valor : explode(',', (string) $valor);
        return array_values(array_unique(array_filter(array_map(static fn ($v): string => trim((string) $v), $itens), 'ctype_digit')));
    }

    /** @param list<string> $c029s */
    private static function rotulos(\Fx\Framework\Banco\Conexao $banco, array $c029s): string
    {
        $linhas = $banco->consultar('SELECT CONVERT(C029_Descricao_Acesso USING utf8mb4) AS d FROM C029 WHERE C029_Id IN (' . implode(', ', array_map('intval', $c029s)) . ') ORDER BY d');
        $nomes = array_map(static fn (array $l): string => trim((string) $l['d']), is_array($linhas) ? $linhas : array());
        return count($nomes) > 8 ? implode(', ', array_slice($nomes, 0, 8)) . ' e mais ' . (count($nomes) - 8) : implode(', ', $nomes);
    }
}
