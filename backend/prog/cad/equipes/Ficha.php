<?php

namespace Fx\Prog\Cad\Equipes;

use Fx\Dominio\Acesso\Equipes;
use Fx\Dominio\Acesso\Historico;
use Fx\Dominio\Acesso\Importacao;
use Fx\Framework\Contexto;

/**
 * A ficha da equipe de vendas na bancada (frontend/src/desktop/livres/cad/equipe.tsx; revisão de
 * 16/12/2026): nome, situação e a grade de membros (responsáveis e vendedores), gravados de uma vez
 * pelo Equipes::gravar. Antes da virada a ficha abre, mostra o aviso e não grava.
 */
final class Ficha
{
    public const NAO_ACHADA = 'Equipe não encontrada.';

    /** @return array<string, mixed>|null */
    public static function ler(Contexto $contexto, string $id): ?array
    {
        $banco = $contexto->banco;
        if ($banco === null || ($id !== '' && !ctype_digit($id))) {
            return null;
        }
        $virada = Importacao::fonte($banco) === Importacao::FONTE_FX;
        $nome = '';
        $ativo = true;
        $membros = array();
        if ($id !== '') {
            $linha = $banco->consultar('SELECT id, nome, ativo FROM fx_equipe WHERE id = ?', array($id));
            if (!is_array($linha) || !isset($linha[0])) {
                return null;
            }
            $nome = (string) $linha[0]['nome'];
            $ativo = (int) $linha[0]['ativo'] === 1;
            $linhas = $banco->consultar(
                'SELECT m.usuario, m.papel, CONVERT(IFNULL(C007_Nome, \'\') USING utf8mb4) AS nome, CONVERT(IFNULL(C007_Login, \'\') USING utf8mb4) AS login, C007_Ativo,'
                . ' (SELECT COUNT(*) FROM D024 WHERE D024_C007_Vendedor_Interno = m.usuario) AS clientes,'
                . " (SELECT COUNT(*) FROM T003 WHERE T003_C007_Id_Vendedor_Interno = m.usuario AND T003_Data_Emissao >= DATE_FORMAT(CURDATE(), '%Y-%m-01')) AS orcamentos"
                . ' FROM fx_equipe_membro m JOIN C007 ON C007_Id = m.usuario WHERE m.equipe = ?'
                . " ORDER BY m.papel = 'vendedor', nome",
                array($id)
            );
            foreach (is_array($linhas) ? $linhas : array() as $l) {
                $membros[] = array(
                    'usuario' => (string) $l['usuario'],
                    'nome' => trim((string) $l['nome']),
                    'login' => trim((string) $l['login']),
                    'papel' => (string) $l['papel'],
                    'ativo' => (string) $l['C007_Ativo'] !== 'N',
                    'clientes' => (int) $l['clientes'],
                    'orcamentos' => (int) $l['orcamentos'],
                );
            }
        }
        $usuarios = $banco->consultar(
            "SELECT C007_Id, CONVERT(IFNULL(C007_Nome, '') USING utf8mb4) AS nome, CONVERT(IFNULL(C007_Login, '') USING utf8mb4) AS login FROM C007"
            . " WHERE C007_Ativo = 'S' ORDER BY nome"
        );
        $contagem = array_count_values(array_column($membros, 'papel'));
        return array(
            'id' => $id,
            'nome' => $nome,
            'ativo' => $ativo,
            'virada' => $virada,
            'aviso' => $virada ? '' : Equipes::ANTES_DA_VIRADA,
            'membros' => $membros,
            'usuarios' => array_map(static fn (array $u): array => array(
                'valor' => (string) $u['C007_Id'],
                'rotulo' => trim((string) $u['nome']) . ' · ' . trim((string) $u['login']),
            ), is_array($usuarios) ? $usuarios : array()),
            'secoes' => array(array('titulo' => 'Equipe', 'linhas' => array(
                array('rotulo' => 'Responsáveis', 'valor' => (string) ($contagem[Equipes::RESPONSAVEL] ?? 0)),
                array('rotulo' => 'Vendedores', 'valor' => (string) ($contagem[Equipes::VENDEDOR] ?? 0)),
                array('rotulo' => 'Clientes', 'valor' => (string) array_sum(array_column($membros, 'clientes'))),
                array('rotulo' => 'Orçamentos no mês', 'valor' => (string) array_sum(array_column($membros, 'orcamentos'))),
                array('rotulo' => 'Situação', 'valor' => $ativo ? 'Ativa' : 'Inativa', 'tom' => $ativo ? 'sucesso' : 'perigo'),
            ))),
            'tabelas' => array(array(
                'id' => 'historico',
                'titulo' => 'Histórico',
                'colunas' => array(array('rotulo' => 'Quando'), array('rotulo' => 'Quem'), array('rotulo' => 'O quê'), array('rotulo' => 'Detalhe')),
                'linhas' => $virada && $id !== '' ? array_map(static fn (array $l): array => array($l['quando'], $l['autor'], $l['acao'], $l['detalhe']), Historico::de($banco, Historico::EQUIPE, (int) $id)) : array(),
            )),
        );
    }

    /**
     * @param array<string, mixed> $dados chave, nome, ativo (1/0), membros ("usuario:papel" separados por vírgula)
     * @return array{ok: bool, chave?: string, erros?: array<string, string>, geral?: string}
     */
    public static function gravar(Contexto $contexto, array $dados): array
    {
        $banco = $contexto->banco;
        $id = trim((string) ($dados['chave'] ?? ''));
        if ($banco === null || ($id !== '' && !ctype_digit($id))) {
            return array('ok' => false, 'geral' => self::NAO_ACHADA);
        }
        $membros = array();
        foreach (explode(',', (string) ($dados['membros'] ?? '')) as $par) {
            [$usuario, $papel] = array_pad(explode(':', trim($par), 2), 2, '');
            if (ctype_digit($usuario)) {
                $membros[(int) $usuario] = $papel;
            }
        }
        $gravou = Equipes::gravar($banco, (int) $id, (string) ($dados['nome'] ?? ''), (string) ($dados['ativo'] ?? '1') !== '0', $membros, $contexto->usuario);
        if (is_int($gravou)) {
            return array('ok' => true, 'chave' => (string) $gravou);
        }
        return $gravou === Equipes::SEM_NOME
            ? array('ok' => false, 'erros' => array('nome' => $gravou))
            : array('ok' => false, 'geral' => $gravou);
    }
}
