<?php

namespace Fx\Prog\Etc\Auditoria;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;

/**
 * A leitura da T162. A ação 'S' não aparece (grid.php:145) e a mais nova vem primeiro (grid.php:146).
 * O T162_Registro é um array serializado e comprimido: campo => [antes, depois] no que o framework
 * grava (Formulario\Auditoria) e no update do legado; campo => valor na inclusão e na exclusão do
 * legado (outro.php:81-87).
 */
final class Registros
{
    public const POR_PAGINA = 20;
    // Acima disto o legado esconde a linha do detalhe (outro.php:92).
    public const LONGO = 500;
    public const FALHA = 'Não foi possível ler a auditoria na base.';

    private const ACOES = array('I' => 'Inclusão', 'U' => 'Alteração', 'D' => 'Exclusão');

    public static function listar(Contexto $contexto, array $dados): array
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return array('erro' => self::FALHA);
        }
        $onde = 'WHERE ' . implode(' AND ', self::filtros($dados));
        $pagina = max(1, (int) ($dados['pagina'] ?? 1));
        $total = $banco->consultar('SELECT COUNT(*) AS total FROM T162 LEFT JOIN C007 ON C007_Id = T162_C007_Id ' . $onde);
        $linhas = $banco->consultar(
            'SELECT T162_Id, T162_Acao, T162_DataHora, T162_Tabela, T162_Registro_Id, T162_IP, C007_Nome, C007_Login,'
            . ' (T162_Registro IS NOT NULL AND LENGTH(T162_Registro) > 0) AS detalhe'
            . ' FROM T162 LEFT JOIN C007 ON C007_Id = T162_C007_Id ' . $onde
            . ' ORDER BY T162_DataHora DESC, T162_Id DESC'
            . ' LIMIT ' . (($pagina - 1) * self::POR_PAGINA) . ', ' . self::POR_PAGINA
        );
        if (!is_array($total) || !is_array($linhas)) {
            return array('erro' => self::FALHA);
        }
        return array(
            'linhas' => array_map(static fn (array $linha): array => array(
                'id' => (string) $linha['T162_Id'],
                'acao' => self::ACOES[$linha['T162_Acao'] ?? ''] ?? (string) ($linha['T162_Acao'] ?? ''),
                'quem' => (string) ($linha['C007_Nome'] ?? ''),
                'login' => (string) ($linha['C007_Login'] ?? ''),
                'tabela' => (string) ($linha['T162_Tabela'] ?? ''),
                'registro' => (string) ($linha['T162_Registro_Id'] ?? ''),
                'quando' => self::data((string) ($linha['T162_DataHora'] ?? '')),
                'ip' => (string) ($linha['T162_IP'] ?? ''),
                'detalhe' => (string) ($linha['detalhe'] ?? '0') === '1',
            ), $linhas),
            'total' => (int) ($total[0]['total'] ?? 0),
            'pagina' => $pagina,
            'porPagina' => self::POR_PAGINA,
        );
    }

    /** null = não há esse registro de auditoria (404). */
    public static function detalhe(Contexto $contexto, string $id): ?array
    {
        $banco = $contexto->banco;
        if (!ctype_digit($id) || $banco === null) {
            return null;
        }
        $linhas = $banco->consultar(
            'SELECT T162_Id, T162_Acao, T162_DataHora, T162_Tabela, T162_Registro_Id, T162_IP, C007_Nome, C007_Login,'
            . ' UNCOMPRESS(T162_Registro) AS T162_Registro'
            . ' FROM T162 LEFT JOIN C007 ON C007_Id = T162_C007_Id'
            . " WHERE T162_Id = " . $id . " AND T162_Acao != 'S'"
        );
        if ($linhas === false) {
            return array('erro' => self::FALHA);
        }
        if (!isset($linhas[0])) {
            return null;
        }
        $linha = $linhas[0];
        $tabela = (string) ($linha['T162_Tabela'] ?? '');
        $registro = @unserialize((string) ($linha['T162_Registro'] ?? ''), array('allowed_classes' => false));
        $campos = array();
        foreach (is_array($registro) ? $registro : array() as $campo => $valor) {
            $nome = str_starts_with((string) $campo, $tabela . '_') ? substr((string) $campo, strlen($tabela) + 1) : (string) $campo;
            if (is_array($valor) && array_key_exists(0, $valor) && array_key_exists(1, $valor)) {
                $item = array('campo' => $nome, 'de' => self::texto($valor[0]), 'para' => self::texto($valor[1]));
            } else {
                $item = array('campo' => $nome, 'para' => self::texto($valor));
            }
            $item['longo'] = strlen($item['de'] ?? '') > self::LONGO || strlen($item['para']) > self::LONGO;
            $campos[] = $item;
        }
        return array(
            'id' => (string) $linha['T162_Id'],
            'acao' => self::ACOES[$linha['T162_Acao'] ?? ''] ?? (string) ($linha['T162_Acao'] ?? ''),
            'quem' => (string) ($linha['C007_Nome'] ?? ''),
            'login' => (string) ($linha['C007_Login'] ?? ''),
            'tabela' => $tabela,
            'registro' => (string) ($linha['T162_Registro_Id'] ?? ''),
            'quando' => self::data((string) ($linha['T162_DataHora'] ?? '')),
            'ip' => (string) ($linha['T162_IP'] ?? ''),
            'campos' => $campos,
        );
    }

    /** @return list<string> o WHERE dos filtros da geral (grid.php:155-163) */
    private static function filtros(array $dados): array
    {
        $onde = array("T162_Acao != 'S'");
        $tabela = strtoupper(trim((string) ($dados['tabela'] ?? '')));
        if ($tabela !== '' && preg_match('/^[A-Z0-9_]{1,100}$/', $tabela) === 1) {
            $onde[] = 'T162_Tabela = ' . Literal::texto($tabela);
        }
        $registro = trim((string) ($dados['registro'] ?? ''));
        if ($registro !== '' && ctype_digit($registro)) {
            $onde[] = 'T162_Registro_Id = ' . $registro;
        }
        $acao = (string) ($dados['acao'] ?? '');
        if (isset(self::ACOES[$acao])) {
            $onde[] = 'T162_Acao = ' . Literal::texto($acao);
        }
        $quem = trim((string) ($dados['quem'] ?? ''));
        if ($quem !== '') {
            $onde[] = '(C007_Login LIKE ' . Literal::contem($quem) . ' OR C007_Nome LIKE ' . Literal::contem($quem) . ')';
        }
        $de = self::dia((string) ($dados['de'] ?? ''));
        if ($de !== null) {
            $onde[] = 'T162_DataHora >= ' . Literal::texto($de . ' 00:00:00');
        }
        $ate = self::dia((string) ($dados['ate'] ?? ''));
        if ($ate !== null) {
            $onde[] = 'T162_DataHora <= ' . Literal::texto($ate . ' 23:59:59');
        }
        return $onde;
    }

    /** dd/mm/aaaa da tela para aaaa-mm-dd; outra coisa não filtra. */
    private static function dia(string $valor): ?string
    {
        if (preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', trim($valor), $partes) !== 1 || !checkdate((int) $partes[2], (int) $partes[1], (int) $partes[3])) {
            return null;
        }
        return $partes[3] . '-' . $partes[2] . '-' . $partes[1];
    }

    private static function data(string $valor): string
    {
        $data = \DateTime::createFromFormat('Y-m-d H:i:s', $valor);
        return $data === false ? $valor : $data->format('d/m/Y H:i:s');
    }

    private static function texto(mixed $valor): string
    {
        return is_scalar($valor) || $valor === null ? (string) $valor : (string) json_encode($valor, JSON_UNESCAPED_UNICODE);
    }
}
