<?php

namespace Fx\Dominio\Fiscal\SpedFiscal;

/** O que os dois SPEDs leem do mesmo jeito. A classe tem $banco, $empresa e $pedido. */
trait Leitura
{
    /** A data que põe a nota recebida no período, e a que sai escrita nela. */
    public readonly string $dataDaNotaRecebida;
    public readonly string $dataLancada;

    /** C031 dataNFRecebidaSPED e dataNFRecebidaLancarSPED (fiscal.php:18-28, contribuicoes.php:18-28); o resto é a data de entrada. */
    private function escolherDatas(array $opcoes): void
    {
        $datas = array('2' => 'T013_Data_Emissao', '3' => 'T013_Data_Entrada_Estoque');
        $this->dataDaNotaRecebida = $datas[$opcoes['dataNFRecebidaSPED'] ?? ''] ?? 'T013_Data_Entrada';
        $this->dataLancada = $datas[$opcoes['dataNFRecebidaLancarSPED'] ?? ''] ?? 'T013_Data_Entrada';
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
        foreach (array_chunk($ids, 500) as $lote) {
            foreach ($this->ler(sprintf($sql, implode(', ', array_fill(0, count($lote), '?'))), $lote) as $linha) {
                $porNota[$linha[$grupo]][] = $linha;
            }
        }
        return $porNota;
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
}
