<?php

namespace Fx\Prog\Rel\Movimentacao;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Grade\Filtro;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Rel\Dre\Grade as Dre;
use Fx\Prog\Rel\Periodo;

/**
 * O saldo e o custo do estoque antes e no fim do período, e o que entrou e saiu, com uma coluna por
 * empresa e o total. O saldo é o do último movimento (T001) de cada produto; o negativo não conta, e
 * o balanço não é entrada nem saída, como no legado: por isso as linhas podem não fechar entre si.
 *
 * Diferente do legado, de propósito: o produto que zerou no primeiro dia conta no saldo anterior (lá o
 * corte olha o fim desse dia, grid.php:383), e a empresa que ficou sem saldo tem a diferença negativa
 * (lá ela sai positiva: a conta só é feita para quem tem saldo final, :448).
 */
final class Grade implements Parte
{
    /** Linha => o que ela mostra das somas de cada empresa. */
    private const LINHAS = array(
        'Saldo anterior' => 'Soma.Anterior',
        'Entradas' => 'Soma.Entradas',
        'Saídas' => 'Soma.Saidas',
        'Saldo final' => 'Soma.Final',
        'Saldo final - saldo anterior' => 'Soma.Final - Soma.Anterior',
        'Custo anterior' => 'Soma.Custo_Anterior',
        'Custo final' => 'Soma.Custo_Final',
        'Custo final - custo anterior' => 'Soma.Custo_Final - Soma.Custo_Anterior',
    );

    public function definicao(Contexto $contexto): Definicao
    {
        return self::com($contexto, array());
    }

    /** @param array<string, mixed> $filtro */
    private static function com(Contexto $contexto, array $filtro): Definicao
    {
        $dias = Periodo::dias($filtro['Periodo'] ?? '');
        $empresas = $dias === null ? array() : Dre::empresas($contexto, Filtro::clausula('C004_Nome_Abreviado', 'texto', $filtro['Empresa'] ?? ''));
        $opcoes = array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2, 'colunaTotal' => false, 'colunaOrdenar' => false);
        $linhas = array();
        $valor = 'CASE Linhas.Ordem';
        foreach (array_keys(self::LINHAS) as $indice => $nome) {
            $linhas[] = 'SELECT ' . ($indice + 1) . " AS Ordem, '{$nome}' AS Linha";
            $valor .= ' WHEN ' . ($indice + 1) . ' THEN ' . self::LINHAS[$nome];
        }
        $valor .= ' END';
        $grade = Construtor::de('(' . implode(' UNION ALL ', $linhas) . ') Linhas')
            ->juntar('LEFT JOIN (' . self::somas($dias ?? array('0001-01-01', '0001-01-01'), array_keys($empresas), Filtro::clausula('D024_Nome_Empresa', 'texto', $filtro['Fornecedor'] ?? '')) . ') Soma ON 1 = 1')
            ->agrupar('Linhas.Ordem')
            ->ordenar('Linhas.Ordem')
            ->coluna('Linhas.Ordem as Ordem', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('MAX(Linhas.Linha) as Linha', 'Estoque', array('titulo' => true, 'colunaOrdenar' => false));
        foreach ($empresas as $id => $nome) {
            $grade->coluna("SUM(IF(Soma.Empresa = {$id}, {$valor}, 0)) as Empresa_{$id}", $nome, $opcoes);
        }
        $grade->coluna("IFNULL(SUM({$valor}), 0) as Total", 'Total', $opcoes)
            ->parametro('Periodo', 'Data', 'data')
            ->parametro('Empresa', 'Empresa')
            ->parametro('Fornecedor', 'Fornecedor')
            ->conforme(static fn (array $valores): Definicao => self::com($contexto, $valores));
        // Sem período não se lê a base inteira; o CSV, que não pede filtro, sai vazio.
        return ($dias !== null ? $grade : $grade->filtroObrigatorio()->onde('1 = 0'))->definicao();
    }

    /**
     * Uma linha por empresa. O fornecedor é o do cadastro do produto (D049), não o do movimento.
     *
     * @param array{0: string, 1: string} $dias
     * @param list<int> $empresas
     */
    private static function somas(array $dias, array $empresas, string $fornecedor): string
    {
        [$inicio, $depois] = $dias;
        $ultimo = static fn (string $antesDe): string => "(SELECT T001_Id FROM T001 WHERE T001_D009_Id = D009_Id AND T001_Data_Lancamento < '{$antesDe}' ORDER BY T001_Data_Lancamento DESC, T001_Id DESC LIMIT 1)";
        $saldo = static fn (string $de): string => "GREATEST(IFNULL({$de}.T001_Quantidade_Saldo, 0), 0)";
        $custo = static fn (string $de): string => $saldo($de) . " * IFNULL({$de}.T001_Valor_Custo_Unitario, 0)";
        return "SELECT D009_C004_Id AS Empresa, SUM({$saldo('Antes')}) AS Anterior, SUM({$custo('Antes')}) AS Custo_Anterior,"
            . " SUM({$saldo('Fim')}) AS Final, SUM({$custo('Fim')}) AS Custo_Final, SUM(IFNULL(Movimento.Entradas, 0)) AS Entradas, SUM(IFNULL(Movimento.Saidas, 0)) AS Saidas"
            . ' FROM D009 LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D024 ON D024_Id = D049_D024_Id'
            . " LEFT JOIN T001 AS Antes ON Antes.T001_Id = {$ultimo($inicio)} LEFT JOIN T001 AS Fim ON Fim.T001_Id = {$ultimo($depois)}"
            . " LEFT JOIN (SELECT T001_D009_Id AS Dono, SUM(IF(T001_Flag_Operacao = 'E', T001_Quantidade, 0)) AS Entradas, SUM(IF(T001_Flag_Operacao = 'S', T001_Quantidade, 0)) AS Saidas"
            . " FROM T001 WHERE T001_Data_Lancamento >= '{$inicio}' AND T001_Data_Lancamento < '{$depois}' GROUP BY T001_D009_Id) Movimento ON Movimento.Dono = D009_Id"
            . ' WHERE D009_C004_Id IN (' . ($empresas === array() ? '0' : implode(', ', $empresas)) . ')' . ($fornecedor === '' ? '' : ' AND ' . $fornecedor)
            . ' GROUP BY D009_C004_Id';
    }
}
