<?php

namespace Fx\Prog\Rel\Prazomedio;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Grade\Filtro;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Rel\Mensal;

/**
 * Os clientes comerciais ativos, com uma coluna por mês da nota e o total do período: os dias entre
 * a emissão e o recebimento (ou o vencimento) do título, ponderados pelo valor. Contam as notas não
 * canceladas de todas as empresas, com CFOP de venda sem devolução que gera contas a receber.
 *
 * Diferente do legado: todo mês do período com nota tem coluna (lá o último some quando o período
 * começa num dia maior do que termina, grid.php:774), e os maiores prazos vêm primeiro.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return self::por($contexto, 'T002_Data_Recebimento');
    }

    /** @param array<string, mixed> $filtro */
    public static function por(Contexto $contexto, string $data, array $filtro = array()): Definicao
    {
        $periodo = Filtro::clausula('T007_Data_Emissao', 'data', $filtro['Periodo'] ?? '');
        $dias = array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2, 'colunaTotal' => false);
        $grade = Mensal::clientes($contexto, "= 'A'")
            ->ordenar('Prazo.Total DESC, D024_Nome_Empresa, D024_Id');
        $meses = Mensal::meses($contexto, 'T007', $periodo);
        foreach ($meses as $mes) {
            $grade->coluna("Prazo.Mes_{$mes} as Prazo_{$mes}", Mensal::rotulo($mes), $dias);
        }
        $grade->juntar('LEFT JOIN (' . self::prazos($data, $periodo, $meses) . ') Prazo ON Prazo.Cliente = D024_Id')
            ->coluna('Prazo.Total as Prazo_Total', 'Prazo médio total', $dias)
            ->conforme(static fn (array $valores): Definicao => self::por($contexto, $data, $valores));
        // Sem período não se lê a base inteira; o CSV, que não pede filtro, sai vazio.
        return ($periodo !== '' ? $grade : $grade->filtroObrigatorio()->onde('1 = 0'))->definicao();
    }

    /** @param list<string> $meses */
    private static function prazos(string $data, string $periodo, array $meses): string
    {
        $media = static fn (string $valor): string => "ROUND(SUM(DATEDIFF({$data}, T002_Data_Emissao) * {$valor}) / SUM({$valor}), 2)";
        $colunas = array('T007_D024_Id AS Cliente', $media('T002_Valor_Total') . ' AS Total');
        foreach ($meses as $mes) {
            $colunas[] = $media('IF(' . Mensal::mes('T007') . " = '{$mes}', T002_Valor_Total, NULL)") . " AS Mes_{$mes}";
        }
        return 'SELECT ' . implode(', ', $colunas) . ' FROM T007'
            . ' INNER JOIN D006 ON D006_Id = T007_D006_Id INNER JOIN T002 ON T002_T007_Id = T007_Id'
            . ' WHERE ' . Mensal::VENDA . " AND {$data} <> '0000-00-00' AND " . ($periodo === '' ? '1 = 0' : $periodo)
            . ' GROUP BY T007_D024_Id';
    }
}
