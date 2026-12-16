<?php

namespace Fx\Framework\Servico;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Formulario\Auditoria;
use Fx\Framework\Grade\Sql;
use Fx\Framework\Literal;
use Fx\Framework\Tela\Base;
use Fx\Framework\Seguranca\Acesso;

/**
 * A coluna de marcação (Construtor\Grade::marcacao): a caixa S/N cujo valor mora numa tabela de
 * ligação com o registro pai, e cuja linha pode ainda não existir (C030 entre o perfil C021 e a
 * opção do menu C029, como CAD032::updateC030_Acesso_Liberado). Grava pela C029 da tela (conferida
 * na rota), só numa linha que a lista mostra, numa transação, e audita na T162 (docs/adr/0025).
 */
final class Marcacao
{
    public const NAO_ACHADO = 'Opção não encontrada nesta lista.';
    public const VALOR = 'Marque S ou N.';
    private const FALHA_BANCO = 'Não foi possível gravar na base local.';

    /** A grade servida como filha: a ligação entra no FROM, presa ao pai; o pai fica em 'valorPai'. */
    public static function paraOPai(Definicao $grade, string $pai): ?Definicao
    {
        $marcacao = $grade->marcacao;
        $chave = self::chave($grade);
        if ($chave === null || !self::nomes($marcacao)) {
            return null;
        }
        $grade->origem .= ' LEFT JOIN ' . $marcacao['tabela'] . ' ON ' . $marcacao['linha'] . ' = ' . $chave
            . ' AND ' . $marcacao['pai'] . ' = ' . Literal::texto($pai);
        $grade->marcacao['valorPai'] = $pai;
        return $grade;
    }

    /** Fora de uma filha a lista não tem pai: não se lista nem se marca. */
    public static function semPai(?Definicao $grade): bool
    {
        return $grade !== null && $grade->marcacao !== array() && !isset($grade->marcacao['valorPai']);
    }

    /** POST marcar/ {chave, valor}: liga (S) ou desliga (N) a linha {chave} da lista para o pai. */
    public static function gravar(Base $tela, Contexto $contexto, ?Definicao $grade, array $post): array
    {
        $banco = $contexto->banco;
        $marcacao = $grade?->marcacao ?? array();
        $chave = $grade === null ? null : self::chave($grade);
        $linha = is_string($post['chave'] ?? null) ? trim($post['chave']) : '';
        $valor = $post['valor'] ?? null;
        if ($banco === null || $chave === null || !isset($marcacao['valorPai']) || !self::nomes($marcacao) || $linha === '') {
            return Json::erro(404, 'Não encontrado.');
        }
        if ($valor !== 'S' && $valor !== 'N') {
            return array('status' => 200, 'dados' => array('ok' => false, 'erro' => self::VALOR));
        }
        // A linha tem de estar na lista, com as condições da tela (o módulo contratado, o tipo).
        $naLista = $banco->consultar(Sql::contagem($grade, $chave . ' = ' . Literal::texto($linha)));
        if (!is_array($naLista) || !is_array($naLista[0] ?? null) || (int) reset($naLista[0]) < 1) {
            return array('status' => 200, 'dados' => array('ok' => false, 'erro' => self::NAO_ACHADO));
        }
        $pai = (string) $marcacao['valorPai'];
        $tabela = $marcacao['tabela'];
        $id = $tabela . '_Id';
        $existentes = $banco->consultar(
            'SELECT * FROM ' . $tabela . ' WHERE ' . $marcacao['linha'] . ' = ? AND ' . $marcacao['pai'] . ' = ? ORDER BY ' . $id . ' LIMIT 1',
            array($linha, $pai),
        );
        if (!is_array($existentes) || !$banco->iniciar()) {
            return array('status' => 200, 'dados' => array('ok' => false, 'erro' => self::FALHA_BANCO));
        }
        $antes = $existentes[0] ?? null;
        if (is_array($antes)) {
            $sql = 'UPDATE ' . $tabela . ' SET ' . $marcacao['coluna'] . ' = ? WHERE ' . $id . ' = ?';
            $registro = (string) ($antes[$id] ?? '');
            $feito = $banco->executar($sql, array($valor, $registro));
        } else {
            $colunas = array_merge(array($marcacao['linha'], $marcacao['pai']), $marcacao['copias'], array($marcacao['coluna']));
            $sql = 'INSERT INTO ' . $tabela . ' (' . implode(', ', $colunas) . ') VALUES (' . implode(', ', array_fill(0, count($colunas), '?')) . ')';
            $feito = $banco->executar($sql, array_merge(array($linha, $pai), array_fill(0, count($marcacao['copias']), $pai), array($valor)));
            $registro = (string) $feito;
        }
        if ($feito === false || !$banco->confirmar()) {
            $banco->desfazer();
            return array('status' => 200, 'dados' => array('ok' => false, 'erro' => self::FALHA_BANCO));
        }
        Acesso::refletir($banco, $tabela, array($marcacao['pai'] => $pai, $marcacao['linha'] => $linha));
        // A T162 é MyISAM e fica fora da transação, como na ficha.
        $depois = is_array($antes)
            ? array($marcacao['coluna'] => $valor)
            : array_combine($colunas, array_merge(array($linha, $pai), array_fill(0, count($marcacao['copias']), $pai), array($valor)));
        $auditoria = Auditoria::sql(is_array($antes) ? 'U' : 'I', $tabela, $registro, Auditoria::alterados($antes ?? array(), $depois), $sql, $contexto->usuario, $contexto->ip);
        if ($auditoria !== '') {
            $banco->executar($auditoria);
        }
        return array('status' => 200, 'dados' => array('ok' => true, 'chave' => $linha, 'celula' => $valor));
    }

    /** A coluna chave da grade (chavePrimaria), que a ligação guarda em 'linha'. */
    private static function chave(Definicao $grade): ?string
    {
        foreach ($grade->colunas as $coluna) {
            if (is_array($coluna) && !empty($coluna['chavePrimaria'])) {
                $valor = (string) ($coluna['colunaValor'] ?? '');
                return preg_match('/^[A-Za-z]\w*$/', $valor) === 1 ? $valor : null;
            }
        }
        return null;
    }

    private static function nomes(array $marcacao): bool
    {
        foreach (array_merge(array($marcacao['tabela'] ?? '', $marcacao['linha'] ?? '', $marcacao['pai'] ?? '', $marcacao['coluna'] ?? ''), $marcacao['copias'] ?? array()) as $nome) {
            if (!is_string($nome) || preg_match('/^[A-Za-z]\w*$/', $nome) !== 1) {
                return false;
            }
        }
        return true;
    }
}
