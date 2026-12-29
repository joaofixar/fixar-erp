<?php

namespace Fx\Framework\Servico;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Auditoria;
use Fx\Framework\Literal;
use Fx\Framework\Seguranca\Senha;
use Fx\Framework\Tela\Base;
use Fx\Framework\Seguranca\Acesso;

/**
 * Exclui o registro da ficha: o excluirLinha do legado (prog/sistema/funcoes/excluirLinha.php).
 * Só a tela que diz exclui() chega aqui. Antes de apagar: a C029 da tela, o registro ser desta
 * tela, a recusa das Regras (o restricaoTravar) e nenhuma tabela apontando para ele (o
 * restricaoExcluir, confSistema.php:277). Sem confirmado=S só confere e devolve a pergunta.
 * Regras::antesDeExcluir apaga os filhos na mesma transação, antes do registro, e essas tabelas
 * não travam, nem a tabela que ela solta do registro (UPDATE X SET X_{T}_Id = NULL). Apaga a tabela estendida ({T}A) e o registro; a T162 recebe a ação D.
 */
final class Exclusao
{
    public const NOME = 'excluir';
    public const NAO_ACHADO = 'Registro não encontrado.';
    private const FALHA_BANCO = 'Não foi possível excluir na base local.';

    /** O comando que a ficha mostra na barra. */
    public static function comando(Base $tela): array
    {
        return array('nome' => self::NOME, 'rotulo' => 'Excluir', 'permissao' => $tela->permissao(), 'perigo' => true);
    }

    public static function executar(Base $tela, Contexto $contexto, array $dados): array
    {
        $permissao = $tela->permissao();
        if ($permissao !== null && !$contexto->pode($permissao)) {
            return self::recusa(Base::SEM_PERMISSAO);
        }
        $definicao = $tela->formulario($contexto);
        $banco = $contexto->banco;
        $id = (string) ($dados['chave'] ?? '');
        if ($definicao === null || $banco === null || !ctype_digit($id)
            || !self::nome($definicao->tabela) || !self::nome($definicao->chave)) {
            return self::recusa(self::NAO_ACHADO);
        }
        $tabela = $definicao->tabela;
        $linhas = $banco->consultar('SELECT * FROM ' . $tabela . ' WHERE ' . $definicao->chave . ' = ' . Literal::texto($id) . ' LIMIT 1');
        if (!is_array($linhas) || !isset($linhas[0])) {
            return self::recusa(self::NAO_ACHADO);
        }
        $registro = $linhas[0];
        $regras = $tela->regras();
        if (!$regras->pertence($contexto, $id)) {
            return self::recusa(Gravacao::FORA_DA_TELA);
        }
        $recusa = $regras->recusaExcluir($contexto, $id);
        if ($recusa !== null) {
            return self::recusa($recusa);
        }
        $antes = $regras->antesDeExcluir($contexto, $id, $registro);
        $isentas = array();
        foreach ($antes as $sql) {
            if (preg_match('/^\s*DELETE\s+FROM\s+`?([A-Za-z0-9_]+)`?/i', $sql, $achado) === 1
                || preg_match('/^\s*UPDATE\s+(\w+)\s+SET\s+\1_' . $tabela . '_Id\s*=\s*NULL\s+WHERE\b/i', $sql, $achado) === 1) {
                $isentas[strtoupper($achado[1])] = true;
            }
        }
        $colunas = self::colunas($banco, $tabela);
        if ($colunas === null) {
            return self::recusa('Não foi possível ler as tabelas da base.');
        }
        $usadas = array();
        $estendida = false;
        foreach ($colunas as $coluna) {
            if (isset($isentas[$coluna['tabela']])) {
                continue;
            }
            if ($coluna['tabela'] === $tabela . 'A') {
                $estendida = $estendida || strcasecmp($coluna['coluna'], $tabela . 'A_' . $tabela . '_Id') === 0;
                continue;
            }
            $achou = $banco->consultar('SELECT 1 FROM ' . $coluna['tabela'] . ' WHERE ' . $coluna['coluna'] . ' = ' . Literal::texto($id) . ' LIMIT 1');
            if (is_array($achou) && $achou !== array()) {
                $usadas[$coluna['tabela']] = $coluna['tabela'] . ($coluna['descricao'] !== '' ? ' - ' . $coluna['descricao'] : '');
            }
        }
        if ($usadas !== array()) {
            return self::recusa('Não é possível excluir este registro: ele é usado em ' . implode('; ', $usadas)
                . '. Exclua os registros nessas tabelas antes de tentar de novo.');
        }
        if (($dados['confirmado'] ?? '') !== 'S') {
            return array('ok' => false, 'confirmar' => 'Excluir o registro ' . $id . '? Não dá para desfazer.');
        }
        $passos = $antes;
        if ($estendida) {
            $passos[] = 'DELETE FROM ' . $tabela . 'A WHERE ' . $tabela . 'A_' . $tabela . '_Id = ' . $id;
        }
        $passos[] = 'DELETE FROM ' . $tabela . ' WHERE ' . $definicao->chave . ' = ' . $id;
        $depois = $regras->depoisDeExcluir($contexto, $id, $registro);
        if ($depois === false) {
            return self::recusa(self::FALHA_BANCO);
        }
        array_push($passos, ...$depois);
        if (!$banco->iniciar()) {
            return self::recusa(self::FALHA_BANCO);
        }
        foreach ($passos as $sql) {
            if ($banco->executar($sql) === false) {
                $banco->desfazer();
                return self::recusa(self::FALHA_BANCO);
            }
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return self::recusa(self::FALHA_BANCO);
        }
        Acesso::refletir($banco, $tabela, $registro);
        // Como a gravação do formulário: a T162 é MyISAM, e só o que foi apagado é auditado. O campo
        // segredo e a senha de login (o hash e o histórico) vão mascarados.
        $segredos = array_keys(array_filter($definicao->campos, static fn (mixed $campo): bool => is_array($campo) && !empty($campo['segredo'])));
        $auditoria = Auditoria::sql(
            'D',
            $tabela,
            $id,
            array_map(static fn ($valor): array => array($valor, null), $registro),
            implode('; ', $passos),
            $contexto->usuario,
            $contexto->ip,
            array_fill_keys(array_merge(array_map('strval', $segredos), Senha::COLUNAS), ''),
        );
        if ($auditoria !== '') {
            $banco->executar($auditoria);
        }
        return array('ok' => true, 'chave' => '');
    }

    /**
     * As colunas {X}_{T}_Id de outras tabelas (o gPegaRelacionamento2 do legado), com a
     * descrição da tabela.
     *
     * shortcut: a descrição vem só do comentário da tabela, sem o gDicionarioTabelas do legado;
     * portar quando o dicionário estiver no framework.
     *
     * @return list<array{tabela: string, coluna: string, descricao: string}>|null
     */
    private static function colunas(Conexao $banco, string $tabela): ?array
    {
        $linhas = $banco->consultar(
            'SELECT C.TABLE_NAME, C.COLUMN_NAME, T.TABLE_COMMENT FROM INFORMATION_SCHEMA.COLUMNS C'
            . ' INNER JOIN INFORMATION_SCHEMA.TABLES T ON T.TABLE_SCHEMA = C.TABLE_SCHEMA AND T.TABLE_NAME = C.TABLE_NAME'
            . " AND T.TABLE_TYPE = 'BASE TABLE'"
            // O LIKE só encurta a lista; quem decide é a expressão regular abaixo.
            . ' WHERE C.TABLE_SCHEMA = DATABASE() AND C.COLUMN_NAME LIKE ' . Literal::texto('%' . $tabela . '_Id')
            . ' ORDER BY C.TABLE_NAME'
        );
        if (!is_array($linhas)) {
            return null;
        }
        $colunas = array();
        foreach ($linhas as $linha) {
            $coluna = (string) ($linha['COLUMN_NAME'] ?? '');
            if (preg_match('/^[^_]+_' . preg_quote($tabela, '/') . '_Id$/i', $coluna) !== 1) {
                continue;
            }
            $colunas[] = array(
                'tabela' => strtoupper((string) ($linha['TABLE_NAME'] ?? '')),
                'coluna' => $coluna,
                'descricao' => trim((string) ($linha['TABLE_COMMENT'] ?? '')),
            );
        }
        return $colunas;
    }

    private static function recusa(string $mensagem): array
    {
        return array('ok' => false, 'geral' => $mensagem);
    }

    private static function nome(string $nome): bool
    {
        return preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $nome) === 1;
    }
}
