<?php

namespace Fx\Prog\Est\Notasrecebidas;

use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Auditoria;
use Fx\Framework\Literal;

/**
 * O frete da NFS (EST004FreteNFS). distribuir reparte centavos; ratear grava o vínculo,
 * o frete de cada item e a totalização. A C029 189 é a do ratear (EST004FreteNFS.php:139).
 */
final class Frete
{
    public const SEM_PERMISSAO = 'Não possui permissão para alterar notas recebidas.';
    public const INFORME = 'Informe a NFS, a nota de produtos e a forma de rateio.';
    public const OUTRA = 'Salve a NFS e selecione outra nota, de produtos, para ratear o frete.';
    public const EMPRESA = 'As notas devem existir e pertencer à empresa atual.';
    public const ANTES = 'O rateio do frete NFS deve ser realizado antes da finalização das notas.';
    public const TIPO = 'A origem deve ser uma NFS e o destino uma nota de produtos.';
    public const VALOR = 'O valor da NFS foi alterado. Reabra a aba Frete e tente novamente.';
    public const VINCULO = 'O vínculo da NFS foi alterado. Reabra a aba Frete e tente novamente.';
    public const DIVERGENTE = 'O frete NFS de um item está divergente. Verifique o rateio anterior.';
    public const FORMA = 'Informe um valor positivo e a forma de rateio do frete.';
    public const ITENS = 'Corrija as quantidades e os preços dos itens antes de ratear o frete NFS.';
    public const BASE = 'A nota selecionada não possui itens com base para o rateio.';
    public const FALHA = 'Não foi possível processar o frete NFS. Verifique a atualização da base e tente novamente.';

    private const DESTINOS = array(1, 2, 3, 4, 5, 9);

    /**
     * @param list<array<string, mixed>> $itens
     * @return array<int, int>
     */
    public static function distribuir(array $itens, int $centavos, string $forma): array
    {
        if ($centavos <= 0 || !in_array($forma, array('1', '2'), true)) {
            throw new \RuntimeException(self::FORMA);
        }
        $pesos = array();
        foreach ($itens as $item) {
            $quantidade = (float) ($item['T014_Quantidade'] ?? 0);
            $preco = (float) ($item['T014_Valor_Custo_Unitario'] ?? 0);
            if (!is_finite($quantidade) || !is_finite($preco) || $quantidade <= 0 || $preco < 0) {
                throw new \RuntimeException(self::ITENS);
            }
            $pesos[(int) $item['T014_Id']] = $forma === '1' ? $quantidade * $preco : $quantidade;
        }
        $total = array_sum($pesos);
        if ($total <= 0 || !is_finite($total)) {
            throw new \RuntimeException(self::BASE);
        }
        $rateio = array();
        $fracoes = array();
        foreach ($pesos as $itemId => $peso) {
            $parcela = $centavos * ($peso / $total);
            $rateio[$itemId] = (int) floor($parcela);
            $fracoes[$itemId] = $parcela - $rateio[$itemId];
        }
        uksort($fracoes, static function (int $a, int $b) use ($fracoes): int {
            if ($fracoes[$a] == $fracoes[$b]) {
                return $a <=> $b;
            }
            return $fracoes[$b] <=> $fracoes[$a];
        });
        $restante = $centavos - array_sum($rateio);
        foreach ($fracoes as $itemId => $fracao) {
            if ($restante-- <= 0) {
                break;
            }
            $rateio[$itemId]++;
        }
        return $rateio;
    }

    /** @return array{ok: bool, geral?: string, valor?: float, numeroNota?: string} */
    public static function ratear(Contexto $contexto, string $origemId, string $destinoId, string $forma, string $valorEsperado): array
    {
        if (!$contexto->pode(189)) {
            return array('ok' => false, 'geral' => self::SEM_PERMISSAO);
        }
        $valorEsperado = str_replace(',', '.', $valorEsperado);
        if (!ctype_digit($origemId) || !ctype_digit($destinoId) || !in_array($forma, array('1', '2'), true) || !is_numeric($valorEsperado)) {
            return array('ok' => false, 'geral' => self::INFORME);
        }
        $origem = (int) $origemId;
        $destino = (int) $destinoId;
        if ($origem <= 0 || $destino <= 0 || $origem === $destino) {
            return array('ok' => false, 'geral' => self::OUTRA);
        }
        $banco = $contexto->banco;
        if ($banco === null || !$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        try {
            $anterior = self::linhas($banco->consultar(
                'SELECT T013A_T013_Id_Frete_NFS FROM T013A INNER JOIN T013 ON T013_Id = T013A_T013_Id'
                . " WHERE T013A_T013_Id = '" . $origem . "' AND T013_C004_Id = '" . $contexto->empresa . "' LIMIT 1"
            ));
            $anteriorId = (int) ($anterior[0]['T013A_T013_Id_Frete_NFS'] ?? 0);
            $ids = array_values(array_unique(array_filter(array($origem, $destino, $anteriorId))));
            sort($ids, SORT_NUMERIC);
            $notas = array();
            foreach (self::linhas($banco->consultar(
                "SELECT 'fx_frete_notas' AS fx_origem, T013_Id, T013_Tipo, T013_Numero_Nota_Fiscal, T013_Valor_Total,"
                . ' T013_Flag_Travar_Nota, T013_Flag_Financeiro_Finalizado, T013_Flag_Estoque_Finalizado, T013_Flag_Cancelada'
                . ' FROM T013 WHERE T013_C004_Id = ' . $contexto->empresa . ' AND T013_Id IN (' . implode(',', $ids) . ')'
                . ' ORDER BY T013_Id FOR UPDATE'
            )) as $nota) {
                $notas[(int) $nota['T013_Id']] = $nota;
            }
            if (count($notas) !== count($ids)) {
                throw new \RuntimeException(self::EMPRESA);
            }
            foreach ($notas as $nota) {
                if (($nota['T013_Flag_Cancelada'] ?? '') === 'S' || ($nota['T013_Flag_Travar_Nota'] ?? '') === 'S'
                    || ($nota['T013_Flag_Estoque_Finalizado'] ?? '') === 'S' || ($nota['T013_Flag_Financeiro_Finalizado'] ?? '') === 'S') {
                    throw new \RuntimeException(self::ANTES);
                }
            }
            if ((int) ($notas[$origem]['T013_Tipo'] ?? 0) !== 10 || !in_array((int) ($notas[$destino]['T013_Tipo'] ?? 0), self::DESTINOS, true)) {
                throw new \RuntimeException(self::TIPO);
            }
            $valor = (int) round((float) $notas[$origem]['T013_Valor_Total'] * 100);
            if ($valor !== (int) round((float) $valorEsperado * 100)) {
                throw new \RuntimeException(self::VALOR);
            }
            $extensao = self::linhas($banco->consultar(
                'SELECT T013A_Id, T013A_T013_Id_Frete_NFS, T013A_JSON FROM T013A WHERE T013A_T013_Id = ' . $origem . ' LIMIT 1 FOR UPDATE'
            ));
            $json = json_decode((string) ($extensao[0]['T013A_JSON'] ?? ''), true);
            $rateioAnterior = is_array($json) && isset($json['freteNFS']) && is_array($json['freteNFS']) ? $json['freteNFS'] : array();
            if ((int) ($extensao[0]['T013A_T013_Id_Frete_NFS'] ?? 0) !== $anteriorId) {
                throw new \RuntimeException(self::VINCULO);
            }
            $destinos = array_values(array_unique(array_filter(array($destino, $anteriorId))));
            $itens = array();
            $doDestino = array();
            foreach (self::linhas($banco->consultar(
                'SELECT T014_Id, T014_T013_Id, T014_Quantidade, T014_Valor_Custo_Unitario FROM T014'
                . ' WHERE T014_T013_Id IN (' . implode(',', $destinos) . ') AND T014_C004_Id = ' . $contexto->empresa
                . ' ORDER BY T014_Id FOR UPDATE'
            )) as $item) {
                $itens[(int) $item['T014_Id']] = $item;
                if ((int) $item['T014_T013_Id'] === $destino) {
                    $doDestino[] = $item;
                }
            }
            $rateio = self::distribuir($doDestino, $valor, $forma);
            $parcelasAnteriores = is_array($rateioAnterior['itens'] ?? null) ? $rateioAnterior['itens'] : array();
            $sql = array();
            foreach (array_unique(array_merge(array_keys($parcelasAnteriores), array_keys($rateio))) as $itemId) {
                $itemId = (int) $itemId;
                if (!isset($itens[$itemId])) {
                    continue;
                }
                $antes = (int) ($parcelasAnteriores[$itemId] ?? $parcelasAnteriores[(string) $itemId] ?? 0);
                $nova = $rateio[$itemId] ?? 0;
                $sql[] = 'INSERT INTO T014A (T014A_T014_Id, T014A_Valor_Frete_NFS) SELECT ' . $itemId . ', 0 WHERE NOT EXISTS'
                    . ' (SELECT 1 FROM T014A WHERE T014A_T014_Id = ' . $itemId . ')';
                $atual = self::linhas($banco->consultar('SELECT T014A_Valor_Frete_NFS FROM T014A WHERE T014A_T014_Id = ' . $itemId . ' LIMIT 1 FOR UPDATE'));
                $centavos = (int) round((float) ($atual[0]['T014A_Valor_Frete_NFS'] ?? 0) * 100) - $antes + $nova;
                if ($centavos < 0) {
                    throw new \RuntimeException(self::DIVERGENTE);
                }
                $sql[] = "UPDATE T014A SET T014A_Valor_Frete_NFS = '" . number_format($centavos / 100, 2, '.', '') . "' WHERE T014A_T014_Id = " . $itemId;
                $sql[] = "CALL T014_Gravar_Totalizacao_Custo('" . $itemId . "')";
            }
            $dados = array(
                'valorCentavos' => $valor, 'forma' => $forma, 'itens' => $rateio,
                'usuarioId' => $contexto->usuario, 'data' => date('Y-m-d H:i:s'),
            );
            if ((int) ($extensao[0]['T013A_Id'] ?? 0) === 0) {
                $sql[] = "INSERT INTO T013A (T013A_T013_Id) VALUES ('" . $origem . "')";
            }
            // EST004FreteNFS.php:232 usa CAST AS JSON, que o MariaDB não tem.
            $sql[] = 'UPDATE T013A SET T013A_T013_Id_Frete_NFS = ' . $destino
                . ", T013A_JSON = JSON_SET(COALESCE(T013A_JSON, JSON_OBJECT()), '$.freteNFS', JSON_EXTRACT(" . Literal::texto((string) json_encode($dados)) . ", '$'))"
                . ' WHERE T013A_T013_Id = ' . $origem;
            $sql[] = "UPDATE T013 SET T013_Flag_Frete = '4', T013_Flag_Rateio_Frete = '" . $forma . "' WHERE T013_Id = " . $origem;
            foreach ($destinos as $notaId) {
                $sql[] = "CALL T013_Gravar_Totalizacao('" . $notaId . "')";
            }
            foreach ($sql as $passo) {
                if ($banco->executar($passo) === false) {
                    throw new \RuntimeException(self::FALHA);
                }
            }
            if (!$banco->confirmar()) {
                throw new \RuntimeException(self::FALHA);
            }
            foreach (array(
                array('U', 'T014A', (string) $destino, array('T014A_Valor_Frete_NFS' => array(null, $valor / 100))),
                array('U', 'T013A', (string) $origem, array('T013A_T013_Id_Frete_NFS' => array($anteriorId ?: null, $destino))),
                array('U', 'T013', (string) $origem, array('T013_Flag_Frete' => array(null, '4'))),
            ) as [$acao, $tabela, $registroId, $alterados]) {
                $registro = Auditoria::sql($acao, $tabela, $registroId, $alterados, implode('; ', $sql), $contexto->usuario, $contexto->ip);
                if ($registro !== '') {
                    $banco->executar($registro);
                }
            }
            return array('ok' => true, 'valor' => $valor / 100, 'numeroNota' => (string) ($notas[$destino]['T013_Numero_Nota_Fiscal'] ?? ''));
        } catch (\Throwable $erro) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => $erro->getMessage());
        }
    }

    /**
     * EST004FreteNFS::validarFinalizacao. true quando pode finalizar.
     *
     * @return true|string
     */
    public static function validarFinalizacao(Contexto $contexto, string $nota): bool|string
    {
        if ($contexto->banco === null || !ctype_digit($nota)) {
            return Nota::NAO_ENCONTRADA;
        }
        try {
            $linhas = self::linhas($contexto->banco->consultar("SELECT 'fx_frete_final' AS fx_origem, T013_Tipo, T013_Flag_Frete, T013_Valor_Total, T013A_T013_Id_Frete_NFS, T013A_JSON"
                . ' FROM T013 LEFT JOIN T013A ON T013A_T013_Id = T013_Id WHERE T013_Id = ' . $nota . ' AND T013_C004_Id = ' . $contexto->empresa . ' LIMIT 1'));
            $cab = $linhas[0] ?? null;
            if (!is_array($cab)) {
                return Nota::NAO_ENCONTRADA;
            }
            if (($cab['T013_Flag_Frete'] ?? '') === '4' || (int) ($cab['T013A_T013_Id_Frete_NFS'] ?? 0) > 0) {
                $json = json_decode((string) ($cab['T013A_JSON'] ?? ''), true);
                $centavos = (int) round((float) ($cab['T013_Valor_Total'] ?? 0) * 100);
                if ((int) ($cab['T013_Tipo'] ?? 0) !== 10 || ($cab['T013_Flag_Frete'] ?? '') !== '4'
                    || (int) ($cab['T013A_T013_Id_Frete_NFS'] ?? 0) <= 0 || !isset($json['freteNFS']['valorCentavos'])
                    || (int) $json['freteNFS']['valorCentavos'] !== $centavos) {
                    return 'Selecione Frete NFS e clique em Ratear antes de finalizar a nota de serviço.';
                }
            }
            $fontes = self::linhas($contexto->banco->consultar("SELECT 'fx_frete_fontes' AS fx_origem, T013_Id, T013_Tipo, T013_Flag_Frete, T013_Flag_Cancelada, T013_Valor_Total, T013A_JSON"
                . ' FROM T013A INNER JOIN T013 ON T013_Id = T013A_T013_Id WHERE T013A_T013_Id_Frete_NFS = ' . $nota . ' AND T013_C004_Id = ' . $contexto->empresa));
            if ($fontes === array()) {
                return true;
            }
            $itens = self::linhas($contexto->banco->consultar("SELECT 'fx_frete_itens' AS fx_origem, T014_Id, T014_Quantidade, T014_Valor_Custo_Unitario, IFNULL(T014A_Valor_Frete_NFS,0) AS T014A_Valor_Frete_NFS"
                . ' FROM T014 LEFT JOIN T014A ON T014A_T014_Id = T014_Id WHERE T014_T013_Id = ' . $nota . ' AND T014_C004_Id = ' . $contexto->empresa . ' ORDER BY T014_Id'));
            $porId = array();
            foreach ($itens as $item) {
                $porId[(int) $item['T014_Id']] = $item;
            }
            $esperado = array_fill_keys(array_keys($porId), 0);
            foreach ($fontes as $fonte) {
                $json = json_decode((string) ($fonte['T013A_JSON'] ?? ''), true);
                $rateio = is_array($json['freteNFS'] ?? null) ? $json['freteNFS'] : array();
                $valor = (int) round((float) ($fonte['T013_Valor_Total'] ?? 0) * 100);
                if (($fonte['T013_Flag_Cancelada'] ?? '') === 'S' || (int) ($fonte['T013_Tipo'] ?? 0) !== 10 || ($fonte['T013_Flag_Frete'] ?? '') !== '4'
                    || !isset($rateio['valorCentavos'], $rateio['forma'], $rateio['itens']) || $valor !== (int) $rateio['valorCentavos']) {
                    return 'Uma NFS vinculada foi alterada. Refaça o rateio antes de finalizar a nota de produtos.';
                }
                $novo = self::distribuir($porId, $valor, (string) $rateio['forma']);
                if ($novo != $rateio['itens']) {
                    return 'Os itens foram alterados após o rateio. Clique em Ratear na NFS vinculada antes de finalizar.';
                }
                foreach ($novo as $id => $centavos) {
                    $esperado[$id] += $centavos;
                }
            }
            foreach ($porId as $id => $item) {
                if ($esperado[$id] !== (int) round((float) $item['T014A_Valor_Frete_NFS'] * 100)) {
                    return 'O frete NFS dos itens está divergente. Refaça o rateio antes de finalizar.';
                }
            }
            return true;
        } catch (\Throwable $erro) {
            return $erro->getMessage();
        }
    }

    /** EST004FreteNFS::validarRemocao. @return true|string */
    public static function validarRemocao(Contexto $contexto, string $nota): bool|string
    {
        if ($contexto->banco === null || !ctype_digit($nota)) {
            return Nota::NAO_ENCONTRADA;
        }
        $linhas = $contexto->banco->consultar("SELECT 'fx_frete_remocao' AS fx_origem, T013A_Id FROM T013A INNER JOIN T013 ON T013_Id = T013A_T013_Id"
            . ' WHERE T013_C004_Id = ' . $contexto->empresa . ' AND ((T013A_T013_Id = ' . $nota . ' AND T013A_T013_Id_Frete_NFS > 0) OR T013A_T013_Id_Frete_NFS = ' . $nota . ') LIMIT 1');
        if (!is_array($linhas)) {
            return self::FALHA;
        }
        return $linhas === array() ? true : 'Nota com frete NFS rateado não pode ser excluída ou cancelada.';
    }

    /** @param array<int, array<string, mixed>>|false $linhas */
    private static function linhas(array|false $linhas): array
    {
        if (!is_array($linhas)) {
            throw new \RuntimeException(self::FALHA);
        }
        return $linhas;
    }
}
