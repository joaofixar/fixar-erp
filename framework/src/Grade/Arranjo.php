<?php

namespace Fx\Framework\Grade;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Literal;

/**
 * O arranjo da lista: a ordem das linhas, a ordem das colunas e as colunas escondidas.
 * Uma linha por usuário e por lista, em qualquer empresa (docs/adr/0023).
 */
final class Arranjo
{
    public const SEM_COLUNA = 'A grade precisa de ao menos uma coluna visível.';
    public const FALHA = 'Não foi possível gravar o arranjo.';

    /**
     * A linha gravada, ou null quando esta conta não tem arranjo nesta lista.
     * Linha que não tem o formato da tabela (a consulta de mentira de outra lista) também é null.
     *
     * @return array{ordem: string, colunas: list<string>, escondidas: list<string>}|null
     */
    public static function ler(Contexto $contexto, string $chave): ?array
    {
        if ($contexto->banco === null || $contexto->usuario <= 0 || $chave === '') {
            return null;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT ordem, colunas, escondidas FROM fx_arranjo_grade WHERE usuario_id = '
            . $contexto->usuario . ' AND lista = ' . Literal::texto($chave) . ' LIMIT 1'
        );
        if (!is_array($linhas) || !isset($linhas[0]) || !is_array($linhas[0]) || !array_key_exists('colunas', $linhas[0])) {
            return null;
        }
        $linha = $linhas[0];
        return array(
            'ordem' => is_string($linha['ordem'] ?? null) ? $linha['ordem'] : '',
            'colunas' => self::lista($linha['colunas'] ?? null),
            'escondidas' => self::lista($linha['escondidas'] ?? null),
        );
    }

    /**
     * Grava o arranjo inteiro da sessão, ou apaga quando o corpo pede para restaurar.
     * null = gravou. Esconder a última coluna visível não grava.
     *
     * @param array<string, mixed> $corpo
     */
    public static function gravar(Contexto $contexto, Definicao $definicao, string $chave, array $corpo): ?string
    {
        if ($contexto->banco === null || $contexto->usuario <= 0 || $chave === '') {
            return self::FALHA;
        }
        $usuario = $contexto->usuario;
        $lista = Literal::texto($chave);
        if (self::restaura($corpo)) {
            $ok = $contexto->banco->executar(
                'DELETE FROM fx_arranjo_grade WHERE usuario_id = ' . $usuario . ' AND lista = ' . $lista
            );
            return $ok === false ? self::FALHA : null;
        }
        $reconciliado = self::reconciliar(
            $definicao,
            self::ids($corpo['colunas'] ?? array()),
            self::ids($corpo['escondidas'] ?? array()),
            trim((string) ($corpo['ordem'] ?? '')),
        );
        if ($reconciliado === null) {
            return self::SEM_COLUNA;
        }
        $sql = 'INSERT INTO fx_arranjo_grade (usuario_id, lista, ordem, colunas, escondidas) VALUES ('
            . $usuario . ', ' . $lista . ', '
            . Literal::texto($reconciliado['ordem']) . ', '
            . Literal::texto(self::json($reconciliado['colunas'])) . ', '
            . Literal::texto(self::json($reconciliado['escondidas']))
            . ') ON DUPLICATE KEY UPDATE ordem = VALUES(ordem), colunas = VALUES(colunas), escondidas = VALUES(escondidas)';
        return $contexto->banco->executar($sql) === false ? self::FALHA : null;
    }

    /**
     * A ordem das linhas que esta resposta usa. A do pedido, se a coluna ordena. ordem= vazio
     * pede a ordem da tela nesta resposta e não cai na gravada. Sem o parâmetro, vale a gravada,
     * se a coluna ainda ordena; senão vazia, e a lista fica na ordem da tela.
     *
     * @param array{ordem: string, colunas: list<string>, escondidas: list<string>}|null $gravada
     */
    public static function ordemEmUso(Definicao $definicao, string $pedida, ?array $gravada, bool $pedeOrdemDaTela = false): string
    {
        $pedida = trim($pedida);
        if ($pedeOrdemDaTela && $pedida === '') {
            return '';
        }
        if (Sql::ordem($definicao, $pedida) !== '') {
            return $pedida;
        }
        $salva = trim((string) ($gravada['ordem'] ?? ''));
        return Sql::ordem($definicao, $salva) !== '' ? $salva : '';
    }

    /**
     * O arranjo que a lista leva. null quando não há linha gravada. A ordem é a que esta
     * resposta usou; as colunas já saíram as que a tela não tem, e a nova entrou no fim.
     *
     * @param array{ordem: string, colunas: list<string>, escondidas: list<string>}|null $gravada
     * @return array{colunas: list<string>, escondidas: list<string>, ordem?: string}|null
     */
    public static function paraResposta(Definicao $definicao, ?array $gravada, string $ordemEmUso): ?array
    {
        if ($gravada === null) {
            return null;
        }
        $reconciliado = self::reconciliar($definicao, $gravada['colunas'], $gravada['escondidas'], $gravada['ordem']);
        if ($reconciliado === null) {
            $reconciliado = array('ordem' => '', 'colunas' => self::idsDaTela($definicao), 'escondidas' => array());
        }
        $saida = array('colunas' => $reconciliado['colunas'], 'escondidas' => $reconciliado['escondidas']);
        if ($ordemEmUso !== '') {
            $saida['ordem'] = $ordemEmUso;
        }
        return $saida;
    }

    /**
     * As colunas do CSV: só as visíveis, na ordem da pessoa. Sem arranjo, as da tela.
     *
     * @param array{ordem: string, colunas: list<string>, escondidas: list<string>}|null $gravada
     * @return list<array<string, mixed>>
     */
    public static function colunasDoCsv(Definicao $definicao, ?array $gravada): array
    {
        $visiveis = self::colunasDaTela($definicao);
        if ($gravada === null) {
            return $visiveis;
        }
        $reconciliado = self::reconciliar($definicao, $gravada['colunas'], $gravada['escondidas'], $gravada['ordem']);
        if ($reconciliado === null) {
            return $visiveis;
        }
        $porId = array();
        foreach ($visiveis as $coluna) {
            $porId[Sql::id($coluna)] = $coluna;
        }
        $saida = array();
        foreach ($reconciliado['colunas'] as $id) {
            if (!in_array($id, $reconciliado['escondidas'], true) && isset($porId[$id])) {
                $saida[] = $porId[$id];
            }
        }
        return $saida === array() ? $visiveis : $saida;
    }

    /**
     * @param list<string> $colunas
     * @param list<string> $escondidas
     * @return array{ordem: string, colunas: list<string>, escondidas: list<string>}|null
     */
    private static function reconciliar(Definicao $definicao, array $colunas, array $escondidas, string $ordem): ?array
    {
        $ids = self::idsDaTela($definicao);
        $conhecidas = array_fill_keys($ids, true);
        $vistas = array();
        $ordemColunas = array();
        foreach ($colunas as $id) {
            if (!isset($conhecidas[$id]) || isset($vistas[$id])) {
                continue;
            }
            $vistas[$id] = true;
            $ordemColunas[] = $id;
        }
        $ocultas = array();
        foreach ($escondidas as $id) {
            if (!isset($conhecidas[$id])) {
                continue;
            }
            $ocultas[$id] = true;
            if (!isset($vistas[$id])) {
                $vistas[$id] = true;
                $ordemColunas[] = $id;
            }
        }
        foreach ($ids as $id) {
            if (isset($vistas[$id])) {
                continue;
            }
            $ordemColunas[] = $id;
            unset($ocultas[$id]);
        }
        $listaOcultas = array();
        foreach ($ordemColunas as $id) {
            if (isset($ocultas[$id])) {
                $listaOcultas[] = $id;
            }
        }
        if (count($ordemColunas) - count($listaOcultas) < 1) {
            return null;
        }
        return array(
            'ordem' => Sql::ordem($definicao, $ordem) !== '' ? $ordem : '',
            'colunas' => $ordemColunas,
            'escondidas' => $listaOcultas,
        );
    }

    /** @return list<array<string, mixed>> */
    private static function colunasDaTela(Definicao $definicao): array
    {
        $colunas = array();
        foreach (Sql::visiveis($definicao->colunas) as $coluna) {
            if (($coluna['colunaTipo'] ?? '') === 'livre') {
                continue;
            }
            $colunas[] = $coluna;
        }
        return $colunas;
    }

    /** @return list<string> */
    private static function idsDaTela(Definicao $definicao): array
    {
        $ids = array();
        foreach (self::colunasDaTela($definicao) as $coluna) {
            $ids[] = Sql::id($coluna);
        }
        return $ids;
    }

    /** @param array<string, mixed> $corpo */
    private static function restaura(array $corpo): bool
    {
        $valor = $corpo['restaurar'] ?? null;
        return $valor === true || $valor === 1 || $valor === '1' || $valor === 'S';
    }

    /** @return list<string> */
    private static function ids(mixed $valor): array
    {
        if (is_string($valor)) {
            $valor = $valor === '' ? array() : array($valor);
        }
        if (!is_array($valor)) {
            return array();
        }
        $saida = array();
        foreach ($valor as $id) {
            if (is_string($id) && $id !== '') {
                $saida[] = $id;
            }
        }
        return $saida;
    }

    /** @return list<string> */
    private static function lista(mixed $valor): array
    {
        if (is_string($valor)) {
            $lido = json_decode($valor, true);
            return is_array($lido) ? self::ids($lido) : array();
        }
        return self::ids($valor);
    }

    /** @param list<string> $ids */
    private static function json(array $ids): string
    {
        $json = json_encode(array_values($ids), JSON_UNESCAPED_UNICODE);
        return $json === false ? '[]' : $json;
    }
}
