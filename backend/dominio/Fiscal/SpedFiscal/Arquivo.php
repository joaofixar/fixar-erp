<?php

namespace Fx\Dominio\Fiscal\SpedFiscal;

use Fx\Framework\Banco\Conexao;

/**
 * O arquivo do SPED Fiscal, portado de src/hardness3/bibliotecas/SPED/Fiscal. O layout do Hardness é o
 * contrato: registros, ordem, casas decimais e CRLF. Só lê: a baixa do CIAP, que o Hardness fazia aqui
 * (fiscal.php:371-377), não acontece na geração.
 */
final class Arquivo
{
    /** Os blocos que ainda saem sem movimento (ticket 11). */
    public const BLOCOS_QUE_FALTAM = array('G');
    private const LOTE = 500;
    /** C031 dataNFRecebidaSPED e dataNFRecebidaLancarSPED (fiscal.php:18-28); o resto é a data de entrada. */
    private const DATAS_DA_NOTA_RECEBIDA = array('2' => 'T013_Data_Emissao', '3' => 'T013_Data_Entrada_Estoque');

    /** @var list<string> o que falta no cadastro */
    public array $pendencias = array();
    /** @var array<int|string, true> quem é citado num ajuste da apuração ou no estoque, pelo id */
    public array $participantes = array();
    /** @var array<int|string, true> quem tem saldo de terceiros na data do inventário, pelo id */
    public array $depositarios = array();
    /** @var list<string> os estados com apuração de ST, que pedem o 0015 */
    public array $estados = array();
    /** @var array<int|string, string> o código de cada produto citado, pelo id */
    public array $produtos = array();
    /** @var array<int|string, true> as unidades citadas, pelo id */
    public array $unidades = array();
    /** @var array<int|string, string> as informações complementares citadas (0450), pelo código */
    public array $informacoes = array();
    /** O 1.1 do último C110, até a primeira conta de energia: o Hardness reusa a variável no D100 (bloco_D.php:182). */
    public string $informacaoHerdada = '';
    /** @var array<int|string, string> as observações citadas (0460), pelo código */
    public array $observacoes = array();
    /** A data que põe a nota recebida no período, e a que sai escrita nela. */
    public readonly string $dataDaNotaRecebida;
    public readonly string $dataLancada;
    public readonly int $casas;

    /**
     * @param array<string, string> $opcoes a C031 da empresa
     * @param array<string, string> $pedido os campos da tela, com as datas em aaaa-mm-dd
     */
    public function __construct(
        private readonly Conexao $banco,
        public readonly int $empresa,
        public readonly array $opcoes,
        public readonly array $pedido,
    ) {
        $this->dataDaNotaRecebida = self::DATAS_DA_NOTA_RECEBIDA[$opcoes['dataNFRecebidaSPED'] ?? ''] ?? 'T013_Data_Entrada';
        $this->dataLancada = self::DATAS_DA_NOTA_RECEBIDA[$opcoes['dataNFRecebidaLancarSPED'] ?? ''] ?? 'T013_Data_Entrada';
        $this->casas = (int) ($opcoes['CasasDecimaisSPED'] ?? 2);
    }

    /** @throws LeituraFalhou */
    public function gerar(): string
    {
        // O bloco 0 é montado por último, porque cadastra o que os outros citam, e sai primeiro.
        $documentos = array(...BlocoC::linhas($this), ...BlocoD::linhas($this));
        $blocos = array(...self::semMovimento('B'), ...$documentos, ...BlocoE::linhas($this, $documentos));
        array_push($blocos, ...self::semMovimento('G'), ...Estoque::blocoH($this), ...Estoque::blocoK($this), ...Bloco1::linhas($this));
        return implode("\r\n", self::encerrar(array_merge(Bloco0::linhas($this), $blocos))) . "\r\n";
    }

    /**
     * As linhas, com todo valor em texto: a consulta preparada devolve inteiro nas colunas numéricas.
     *
     * @return list<array<string, ?string>>
     * @throws LeituraFalhou
     */
    public function ler(string $sql, array $valores): array
    {
        $linhas = $this->banco->consultar($sql, $valores);
        if (!is_array($linhas)) {
            throw new LeituraFalhou();
        }
        return array_map(static fn (array $linha): array => array_map(static fn (mixed $valor): ?string => $valor === null ? null : (string) $valor, $linha), $linhas);
    }

    /**
     * As linhas da consulta, agrupadas pela nota. O %s da consulta recebe os marcadores do lote.
     *
     * @return array<int|string, list<array<string, ?string>>>
     */
    public function porNota(string $sql, array $ids, string $grupo = 'nota'): array
    {
        $porNota = array();
        foreach (array_chunk($ids, self::LOTE) as $lote) {
            foreach ($this->ler(sprintf($sql, implode(', ', array_fill(0, count($lote), '?'))), $lote) as $linha) {
                $porNota[$linha[$grupo]][] = $linha;
            }
        }
        return $porNota;
    }

    /** Os totais por CST, CFOP e alíquota das contas de energia e de comunicação, com a primeira observação da conta. */
    public function totaisDasContas(array $ids): array
    {
        $observacoes = $this->porNota(
            'SELECT T297_T013_Id AS nota, D188_Codigo_Observacao AS codigo, D188_Descricao_Observacao AS descricao FROM T297 LEFT JOIN D188 ON D188_Id = T297_D188_Id WHERE T297_T013_Id IN (%s) ORDER BY T297_Id',
            $ids,
        );
        $totais = $this->porNota(
            'SELECT T014_T013_Id AS nota, T014_Flag_Situacao_Tributaria AS cst, D006_Codigo_CFOP AS cfop, T014_Aliquota_ICMS AS aliquota, SUM(T014_Valor_Total_Custo) + SUM(T014_Valor_Despesas_Acessorias) AS operacao,'
            . ' SUM(T014_Valor_Total_Custo) + SUM(T014_Valor_Despesas_Acessorias) - SUM(T014_Valor_Total_Desconto) AS operacao_liquida,'
            . ' SUM(T014_Valor_Base_ICMS) AS base_icms, SUM(T014_Valor_ICMS) AS icms, SUM(T014_Valor_Base_ICMS_Substituicao) AS base_st, SUM(T014_Valor_ICMS_Substituicao) AS st,'
            . ' SUM(T014_Valor_Base_ICMS / ((100 - T014_Percentual_Reducao_ICMS) / 100)) AS base_sem_reducao'
            . ' FROM T014 LEFT JOIN D006 ON D006_Id = T014_D006_Id WHERE T014_T013_Id IN (%s)'
            . ' GROUP BY T014_T013_Id, T014_Flag_Situacao_Tributaria, D006_Codigo_CFOP, T014_Aliquota_ICMS ORDER BY T014_T013_Id, T014_Flag_Situacao_Tributaria, D006_Codigo_CFOP, T014_Aliquota_ICMS',
            $ids,
        );
        foreach ($totais as $id => &$linhas) {
            $observacao = $observacoes[$id][0] ?? array('codigo' => '', 'descricao' => '');
            foreach ($linhas as &$linha) {
                $linha += $observacao;
            }
            unset($linha);
        }
        return $totais;
    }

    /** Põe a observação da linha no 0460. */
    public function citarObservacao(array $linha): void
    {
        if ((string) $linha['codigo'] !== '') {
            $this->observacoes[(string) $linha['codigo']] ??= (string) $linha['descricao'];
        }
    }

    /** Início, fim e empresa, para a coluna de data sem hora. */
    public function dias(): array
    {
        return array($this->pedido['dataInicial'], $this->pedido['dataFinal'], $this->empresa);
    }

    /** O mesmo, para a coluna com hora. */
    public function horas(): array
    {
        return array($this->pedido['dataInicial'] . ' 00:00:00', $this->pedido['dataFinal'] . ' 23:59:59', $this->empresa);
    }

    public function valor(mixed $numero): string
    {
        return Texto::decimal($numero, $this->casas);
    }

    /** O bloco 9: a contagem de cada registro e do arquivo (fiscal.php:69-101). */
    public static function encerrar(array $linhas): array
    {
        $totais = array_count_values(array_map(static fn (string $linha): string => explode('|', $linha, 3)[1], $linhas));
        $linhas[] = '|9001|0|';
        foreach ($totais as $registro => $quantidade) {
            $linhas[] = '|9900|' . $registro . '|' . $quantidade . '|';
        }
        $do9900 = count($totais) + 4;
        array_push($linhas, '|9900|9001|1|', '|9900|9990|1|', '|9900|9999|1|', '|9900|9900|' . $do9900 . '|', '|9990|' . ($do9900 + 3) . '|');
        $linhas[] = '|9999|' . (count($linhas) + 1) . '|';
        return $linhas;
    }

    private static function semMovimento(string $bloco): array
    {
        return array('|' . $bloco . '001|1|', '|' . $bloco . '990|2|');
    }
}
