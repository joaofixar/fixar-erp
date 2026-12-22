<?php

namespace Fx\Prog\Rel\Dre;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Grade\Filtro;
use Fx\Framework\Tela\Parte;

/**
 * As onze linhas da DRE, com uma coluna por empresa e o total. Cada linha soma os lançamentos
 * (T019) das contas de um ou mais grupos DRE (D014_Grupo_DRE); a despesa aparece positiva, como no
 * legado. Diferente dele, o lançamento excluído não conta, e o sem empresa não entra no total (lá
 * ele entra só no total, :441, e some do lucro líquido, :577).
 */
final class Grade implements Parte
{
    /** Linha => os grupos que ela soma e o sinal com que aparece. */
    private const LINHAS = array(
        array('(+) Receita bruta', array(6), 1),
        array('(-) Impostos', array(4), -1),
        array('(-) Devoluções', array(7), -1),
        array('(=) Receita líquida', array(6, 4, 7), 1),
        array('(-) Fornecedores', array(8), -1),
        array('(-) Despesa venda', array(1), -1),
        array('(-) Despesa administrativa', array(2), -1),
        array('(=) Lucro bruto', array(6, 4, 7, 8, 1, 2), 1),
        array('(-) Participação sócios', array(3), -1),
        array('(-) Investimentos', array(5), -1),
        array('(=) Lucro líquido', array(6, 4, 7, 8, 1, 2, 3, 5), 1),
    );

    public function definicao(Contexto $contexto): Definicao
    {
        return self::com($contexto, array());
    }

    /** @param array<string, mixed> $filtro */
    private static function com(Contexto $contexto, array $filtro): Definicao
    {
        $periodo = Filtro::clausula('T019_Data_Lancamento', 'data', $filtro['Periodo'] ?? '');
        $empresas = $periodo === '' ? array() : self::empresas($contexto, Filtro::clausula('C004_Nome_Abreviado', 'texto', $filtro['Empresa'] ?? ''));
        $valor = array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2, 'colunaTotal' => false, 'colunaOrdenar' => false);
        $grade = Construtor::de(self::linhas())
            ->juntar('LEFT JOIN (' . self::somas($periodo, array_keys($empresas), Filtro::clausula('D024_Nome_Empresa', 'texto', $filtro['Cliente'] ?? '')) . ') Soma ON (Linhas.Grupos >> Soma.Grupo) & 1 = 1')
            ->agrupar('Linhas.Ordem')
            ->ordenar('Linhas.Ordem')
            ->coluna('Linhas.Ordem as Ordem', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('MAX(Linhas.Linha) as Linha', 'D.R.E.', array('titulo' => true, 'colunaOrdenar' => false));
        foreach ($empresas as $id => $nome) {
            $grade->coluna("MAX(Linhas.Sinal) * SUM(IF(Soma.Empresa = {$id}, Soma.Valor, 0)) as Empresa_{$id}", $nome, $valor);
        }
        $grade->coluna('MAX(Linhas.Sinal) * IFNULL(SUM(Soma.Valor), 0) as Total', 'Total', $valor)
            ->parametro('Periodo', 'Data', 'data')
            ->parametro('Empresa', 'Empresa')
            ->parametro('Cliente', 'Cliente')
            ->conforme(static fn (array $valores): Definicao => self::com($contexto, $valores));
        // Sem período não se lê a base inteira; o CSV, que não pede filtro, sai vazio.
        return ($periodo !== '' ? $grade : $grade->filtroObrigatorio()->onde('1 = 0'))->definicao();
    }

    /** @return array<int, string> id => nome abreviado */
    private static function empresas(Contexto $contexto, string $filtro): array
    {
        $linhas = $contexto->banco?->consultar('SELECT C004_Id, C004_Nome_Abreviado FROM C004' . ($filtro === '' ? '' : ' WHERE ' . $filtro) . ' ORDER BY C004_Id');
        $empresas = array();
        foreach (is_array($linhas) ? $linhas : array() as $linha) {
            $empresas[(int) $linha['C004_Id']] = (string) $linha['C004_Nome_Abreviado'];
        }
        return $empresas;
    }

    /** Os grupos vão como bits: comparar número com número não depende do charset da coluna. */
    private static function linhas(): string
    {
        $linhas = array();
        foreach (self::LINHAS as $indice => [$nome, $grupos, $sinal]) {
            $bits = array_sum(array_map(static fn (int $grupo): int => 1 << $grupo, $grupos));
            $linhas[] = 'SELECT ' . ($indice + 1) . " AS Ordem, '{$nome}' AS Linha, {$bits} AS Grupos, {$sinal} AS Sinal";
        }
        return '(' . implode(' UNION ALL ', $linhas) . ') Linhas';
    }

    /** @param list<int> $empresas */
    private static function somas(string $periodo, array $empresas, string $cliente): string
    {
        return 'SELECT D014_Grupo_DRE + 0 AS Grupo, T019_C004_Id AS Empresa, SUM(T019_Valor_Lancamento) AS Valor'
            . ' FROM T019 INNER JOIN D014 ON D014_Id = T019_D014_Id LEFT JOIN D024 ON D024_Id = T019_D024_Id'
            . ' WHERE ' . implode(' AND ', array_filter(array(
                Lancamentos::VALEM,
                $periodo,
                'T019_C004_Id IN (' . ($empresas === array() ? '0' : implode(', ', $empresas)) . ')',
                $cliente,
            ), static fn (string $parte): bool => $parte !== ''))
            . ' GROUP BY D014_Grupo_DRE, T019_C004_Id';
    }
}
