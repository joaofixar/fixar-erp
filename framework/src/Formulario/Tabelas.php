<?php

namespace Fx\Framework\Formulario;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Definicao;
use Fx\Framework\Literal;

/**
 * As tabelas de uma ficha além da principal (ADR 0026). O campo é da tabela pelo prefixo do id:
 *
 * - a principal (D001_...);
 * - a auxiliar dela, <T>A (D001A_...): automática, como no legado; grava com INSERT ... ON
 *   DUPLICATE KEY UPDATE pela <T>A_<T>_Id, que é única em todas as auxiliares de ficha;
 * - a ligada, declarada com Construtor\Formulario::ligada (D049_...), e a auxiliar dela (D009A_...),
 *   que se liga pela <L>A_<L>_Id. A ligada só se altera: UPDATE em todas as linhas da ligação.
 *
 * O campo com prefixo de tabela que não é nenhuma dessas (Pedido, T139_Id) fica fora da leitura e da
 * gravação. A tabela principal sem código (fx_faixa_pagamento) tem colunas sem prefixo: lá todo campo
 * que não é de ligada é dela. A chave de cada tabela ligada é <L>_Id.
 */
final class Tabelas
{
    private const CODIGO = '/^[A-Z][0-9]{3}A?$/';
    private const NOME = '/^[A-Za-z_][A-Za-z0-9_]*$/';

    /** A tabela do campo; null = de nenhuma. */
    public static function de(Definicao $definicao, string $id): ?string
    {
        $partes = explode('_', $id, 2);
        if (count($partes) === 2 && in_array($partes[0], self::tabelas($definicao), true)) {
            return $partes[0];
        }
        return preg_match(self::CODIGO, $definicao->tabela) === 1 ? null : $definicao->tabela;
    }

    /** Veio no envio, e a tela deixa gravar, algum campo de outra tabela que não a principal? */
    public static function outras(Definicao $definicao, array $enviados): bool
    {
        foreach ($definicao->campos as $id => $campo) {
            $tabela = self::de($definicao, (string) $id);
            if (is_array($campo) && array_key_exists($id, $enviados) && !Gravacao::bloqueado($campo) && $tabela !== null && $tabela !== $definicao->tabela) {
                return true;
            }
        }
        return false;
    }

    /** SELECT das $colunas do registro $acaoId, com a primeira linha de cada ligada. */
    public static function leitura(Definicao $definicao, array $colunas, string $acaoId, int $empresa): string
    {
        $juntas = '';
        $ordem = array();
        foreach (self::cadeia($definicao) as $tabela => $condicao) {
            $juntas .= ' LEFT JOIN ' . $tabela . ' ON ' . self::condicao($condicao, $definicao, $empresa);
            $ordem[] = $tabela . '_Id';
        }
        return 'SELECT ' . implode(', ', $colunas)
            . ' FROM ' . $definicao->tabela . $juntas
            . ' WHERE ' . $definicao->chave . ' = ' . Literal::texto($acaoId)
            . ($ordem === array() ? '' : ' ORDER BY ' . implode(', ', $ordem))
            . ' LIMIT 1';
    }

    /** As colunas da auxiliar e das ligadas, para o vazio delas passar no modo estrito (Colunas). */
    public static function carregar(?Conexao $banco, Definicao $definicao): void
    {
        foreach (array_keys(self::cadeia($definicao)) as $tabela) {
            Colunas::carregar($banco, $tabela);
        }
    }

    /**
     * O que gravar fora da principal, para o registro $id: a auxiliar e cada ligada com campo enviado.
     * Cada item leva a tabela, o SQL e a leitura das linhas que ele muda (para a T162).
     *
     * @return array{auxiliar: list<array{tabela: string, sql: string, linhas: string}>, ligadas: list<array{tabela: string, sql: string, linhas: string}>}
     */
    public static function gravacoes(Definicao $definicao, array $enviados, string $id, bool $inserindo, int $empresa): array
    {
        $gravacoes = array('auxiliar' => array(), 'ligadas' => array());
        if (!self::nomes($definicao)) {
            return $gravacoes;
        }
        $principal = $definicao->tabela;
        $chave = Literal::texto($id);
        $auxiliar = $principal . 'A';
        $pares = Gravacao::pares($definicao, $enviados, $auxiliar);
        if ($inserindo) {
            // Como o legado: na inclusão, a auxiliar só recebe o que veio preenchido.
            $pares = array_filter($pares, static fn (string $valor): bool => $valor !== "''");
        }
        $pares = Colunas::ajustar($auxiliar, $pares, false);
        if ($pares !== array()) {
            $vinculo = $auxiliar . '_' . $principal . '_Id';
            $atualizar = array();
            foreach (array_keys($pares) as $coluna) {
                $atualizar[] = $coluna . ' = VALUES(' . $coluna . ')';
            }
            $gravacoes['auxiliar'][] = array(
                'tabela' => $auxiliar,
                'sql' => 'INSERT INTO ' . $auxiliar . ' (' . $vinculo . ', ' . implode(', ', array_keys($pares)) . ')'
                    . ' VALUES (' . $chave . ', ' . implode(', ', $pares) . ')'
                    . ' ON DUPLICATE KEY UPDATE ' . implode(', ', $atualizar),
                'linhas' => 'SELECT * FROM ' . $auxiliar . ' WHERE ' . $vinculo . ' = ' . $chave,
            );
        }
        $juntas = '';
        foreach (self::cadeia($definicao) as $tabela => $condicao) {
            if ($tabela === $auxiliar) {
                continue;
            }
            $anteriores = $juntas;
            $ligacao = self::condicao($condicao, $definicao, $empresa);
            $juntas .= ' INNER JOIN ' . $tabela . ' ON ' . $ligacao;
            $pares = Gravacao::pares($definicao, $enviados, $tabela);
            if ($inserindo) {
                // As Regras acabaram de criar a linha com os padrões dela (o IPV da empresa): o vazio não os apaga.
                $pares = array_filter($pares, static fn (string $valor): bool => $valor !== "''");
            }
            if ($pares === array()) {
                continue;
            }
            $atribuicoes = array();
            foreach (Colunas::ajustar($tabela, $pares, false) as $coluna => $valor) {
                $atribuicoes[] = $coluna . ' = ' . $valor;
            }
            $onde = ' WHERE ' . $definicao->chave . ' = ' . $chave;
            $base = substr($tabela, 0, -1);
            if (isset($definicao->ligadas[$base]) && $tabela === $base . 'A') {
                // A auxiliar da ligada não tem chave única no vínculo (D009A): cria a linha que falta,
                // como o CAD002::atualizarFlagProdutoPertenceEmpresa, e o UPDATE abaixo a preenche.
                $gravacoes['ligadas'][] = array(
                    'tabela' => $tabela,
                    'sql' => 'INSERT INTO ' . $tabela . ' (' . $tabela . '_' . $base . '_Id) SELECT ' . $base . '_Id FROM ' . $principal . $anteriores
                        . ' LEFT JOIN ' . $tabela . ' ON ' . $ligacao . $onde . ' AND ' . $tabela . '_Id IS NULL',
                    'linhas' => '',
                );
            }
            $gravacoes['ligadas'][] = array(
                'tabela' => $tabela,
                'sql' => 'UPDATE ' . $principal . $juntas . ' SET ' . implode(', ', $atribuicoes) . $onde,
                'linhas' => 'SELECT ' . $tabela . '.* FROM ' . $principal . $juntas . $onde,
            );
        }
        return $gravacoes;
    }

    /**
     * As tabelas que entram no JOIN, em ordem, com a condição: a auxiliar da principal e a de cada
     * ligada só quando algum campo é delas.
     *
     * @return array<string, string>
     */
    private static function cadeia(Definicao $definicao): array
    {
        $usadas = array();
        foreach (array_keys($definicao->campos) as $id) {
            $usadas[explode('_', (string) $id, 2)[0]] = true;
        }
        $cadeia = array();
        $principal = $definicao->tabela;
        if (isset($usadas[$principal . 'A'])) {
            $cadeia[$principal . 'A'] = $principal . 'A_' . $principal . '_Id = {chave}';
        }
        foreach ($definicao->ligadas as $tabela => $condicao) {
            $cadeia[(string) $tabela] = (string) $condicao;
            if (isset($usadas[$tabela . 'A'])) {
                $cadeia[$tabela . 'A'] = $tabela . 'A_' . $tabela . '_Id = ' . $tabela . '_Id';
            }
        }
        return $cadeia;
    }

    /** @return list<string> */
    private static function tabelas(Definicao $definicao): array
    {
        $tabelas = array($definicao->tabela, $definicao->tabela . 'A');
        foreach (array_keys($definicao->ligadas) as $tabela) {
            $tabelas[] = (string) $tabela;
            $tabelas[] = $tabela . 'A';
        }
        return $tabelas;
    }

    private static function condicao(string $condicao, Definicao $definicao, int $empresa): string
    {
        return strtr($condicao, array('{chave}' => $definicao->chave, '{empresa}' => Literal::texto((string) $empresa)));
    }

    private static function nomes(Definicao $definicao): bool
    {
        foreach (array_merge(array($definicao->chave), self::tabelas($definicao)) as $nome) {
            if (preg_match(self::NOME, (string) $nome) !== 1) {
                return false;
            }
        }
        return true;
    }
}
