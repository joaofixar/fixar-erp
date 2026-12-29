<?php

namespace Fx\Prog\Imp\Po;

use Fx\Dominio\Comex\Compra;
use Fx\Dominio\Comex\CustoDaImportacao;
use Fx\Dominio\Comex\ItensCalculados;
use Fx\Framework\Contexto;

/**
 * O Calcular da PO (form_func-ajax.php:96-104 do imp005) e o da Quotation, com a conta da D.I. (ADR 0073): a T295, a T296
 * e a T300 têm as colunas da T075, da T055 e da T168, com outro prefixo.
 */
class Calculo
{
    protected const COMPRA = Compra::Po;

    public const FALHA = 'Não foi possível calcular a PO. Tente de novo.';

    /** Sem coluna na T296. O THC fica na T296_Valor_Aduaneira (form.php:419). */
    private const SEM_COLUNA = '/_(THC|Siscomex)$/';

    public static function gravar(Contexto $contexto, string $po): array
    {
        if ($contexto->banco === null) {
            return array('ok' => false, 'geral' => static::FALHA);
        }
        $calculado = ItensCalculados::gravar($contexto->banco, static::COMPRA->traduzir('T296'), static::COMPRA->traduzir('T296_T295_Id'), $po, static function () use ($contexto, $po): array|string {
            $lido = self::ler($contexto, 'T295_Id = ?', array($po), ' FOR UPDATE');
            return $lido === null || $lido['pos'] === array() ? static::FALHA : self::conta($lido['pos'][0], $lido['itens'][$po] ?? array(), $lido['despesas'][$po] ?? array());
        });
        return is_array($calculado)
            ? array('ok' => true, 'chave' => $po, 'mensagem' => ItensCalculados::mensagem($calculado, static::COMPRA->traduzir('T296')))
            : array('ok' => false, 'geral' => $calculado ?: static::FALHA);
    }

    /**
     * As POs em andamento com o cálculo velho: o gravado nos itens não é mais o resultado da conta, ou ela recusa a PO.
     * A finalizada, a cancelada e a sem itens não avisam.
     *
     * shortcut: a lista refaz a conta de todas as POs em andamento da empresa; com centenas delas, guardar a situação.
     *
     * @param string|null $po só esta
     * @return list<int>|null null: não deu para ler
     */
    public static function pendentes(Contexto $contexto, ?string $po = null): ?array
    {
        $chave = static::COMPRA->traduzir('T295_Id');
        $lido = self::ler($contexto, 'IFNULL(T295_Flag_Status, 0) NOT IN (5, 6)' . ($po === null ? '' : ' AND T295_Id = ?'), $po === null ? array() : array($po));
        if ($lido === null) {
            return null;
        }
        $pendentes = array();
        foreach ($lido['pos'] as $linha) {
            $itens = $lido['itens'][$linha[$chave]] ?? array();
            $calculado = $itens === array() ? null : self::conta($linha, $itens, $lido['despesas'][$linha[$chave]] ?? array());
            if (is_string($calculado) || ($calculado !== null && !ItensCalculados::emDia($itens, $calculado['itens'], static::COMPRA->traduzir('T296_Id')))) {
                $pendentes[] = (int) $linha[$chave];
            }
        }
        return $pendentes;
    }

    /**
     * @param list<string> $valores
     * @return array{pos: list<array<string, mixed>>, itens: array<string, list<array<string, mixed>>>, despesas: array<string, list<array<string, mixed>>>}|null
     */
    private static function ler(Contexto $contexto, string $onde, array $valores, string $trava = ''): ?array
    {
        $n = static::COMPRA->traduzir(...);
        $onde = ' WHERE T295_C004_Id = ? AND ' . $onde;
        array_unshift($valores, $contexto->empresa);
        $pos = $contexto->banco?->consultar($n("SELECT 'fx_po_calculo' AS fx_origem, T295.* FROM T295" . $onde . $trava), $valores);
        $itens = $contexto->banco?->consultar($n("SELECT 'fx_po_calculo_itens' AS fx_origem, T296.* FROM T296 JOIN T295 ON T295_Id = T296_T295_Id" . $onde . ' ORDER BY T296_Id' . $trava), $valores);
        // A D191 em subconsulta: num JOIN, o FOR UPDATE travaria o cadastro.
        $despesas = $contexto->banco?->consultar(
            $n("SELECT 'fx_po_calculo_despesas' AS fx_origem, T300.*, (SELECT D191_Descricao_Despesa FROM D191 WHERE D191_Id = T300_D191_Id) AS D191_Descricao_Despesa,"
            . ' (SELECT D191_Tipo_Despesa FROM D191 WHERE D191_Id = T300_D191_Id) AS D191_Tipo_Despesa, (SELECT D191_Tipo FROM D191 WHERE D191_Id = T300_D191_Id) AS D191_Tipo'
            . ' FROM T300 JOIN T295 ON T295_Id = T300_T295_Id' . $onde . ' ORDER BY T300_Ordem, T300_Id' . $trava),
            $valores
        );
        if (!is_array($pos) || !is_array($itens) || !is_array($despesas)) {
            return null;
        }
        $porPo = static function (array $linhas, string $coluna): array {
            $grupos = array();
            foreach ($linhas as $linha) {
                $grupos[(string) $linha[$coluna]][] = $linha;
            }
            return $grupos;
        };
        return array('pos' => $pos, 'itens' => $porPo($itens, $n('T296_T295_Id')), 'despesas' => $porPo($despesas, $n('T300_T295_Id')));
    }

    /**
     * Todos os impostos somam no custo, como no T296_Gravar_Totalizacao: as marcas T295_Somar_*_Custo são para a D.I.
     * que nasce da PO, e o Hardness não as mostra (tab.php:62). A T300 não tem base de rateio nem valor confirmado.
     *
     * @param array<string, mixed> $po
     * @param list<array<string, mixed>> $itens
     * @param list<array<string, mixed>> $despesas
     * @return array{itens: array<int|string, array<string, float>>, totais: array<string, float>}|string
     */
    private static function conta(array $po, array $itens, array $despesas): array|string
    {
        $n = static::COMPRA->traduzir(...);
        $calculado = CustoDaImportacao::calcular(
            array('T075_Modelo_Calculos' => '2', 'T075_Somar_PIS_Custo' => 'S', 'T075_Somar_COFINS_Custo' => 'S', 'T075_Somar_IPI_Custo' => 'S', 'T075_Somar_ICMS_Pagar_Custo' => 'S') + self::trocar($po, $n('T295_'), 'T075_'),
            array_map(static fn (array $item): array => self::trocar($item, $n('T296_'), 'T055_'), $itens),
            array_map(static fn (array $d): array => array('T168_Descricao' => $d['D191_Descricao_Despesa'] ?? '', 'T168_Tipo_Despesa' => $d['D191_Tipo_Despesa'] ?? '', 'T168_Tipo' => $d['D191_Tipo'] ?? '', 'T168_Flag_Base_Rateio' => '1')
                + self::trocar($d, $n('T300_'), 'T168_'), $despesas),
            afrmmSoMarcado: true
        );
        if (is_string($calculado)) {
            // A mensagem que cita uma despesa não cita a D.I., e o nome da despesa pode citar.
            return str_contains($calculado, ' despesa ') ? $calculado : str_replace('D.I.', static::COMPRA->nome(), $calculado);
        }
        return array(
            'itens' => array_map(static fn (array $item): array => array_filter(self::trocar($item, 'T055_', $n('T296_')), static fn (string $coluna): bool => preg_match(self::SEM_COLUNA, $coluna) !== 1, ARRAY_FILTER_USE_KEY), $calculado['itens']),
            'totais' => self::trocar($calculado['totais'], 'T055_', $n('T296_')),
        );
    }

    /**
     * @template V
     * @param array<string, V> $linha
     * @return array<string, V>
     */
    private static function trocar(array $linha, string $de, string $para): array
    {
        $trocada = array();
        foreach ($linha as $coluna => $valor) {
            $trocada[str_starts_with($coluna, $de) ? $para . substr($coluna, strlen($de)) : $coluna] = $valor;
        }
        return $trocada;
    }
}
