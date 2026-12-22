<?php

namespace Fx\Prog\Rel\Prazomedio;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Grade\Filtro;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Ven\Crm\Carteira;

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
        $grade = Construtor::de('D024')
            ->juntar('LEFT JOIN D018 ON D018_Id = D024_D018_Id')
            ->juntar('LEFT JOIN D020 ON D020_Id = D024_D020_Id')
            ->juntar('LEFT JOIN C007 AS Vendedor ON Vendedor.C007_Id = D024_C007_Vendedor_Interno')
            ->juntar('LEFT JOIN C007 AS Supervisor ON Supervisor.C007_Id = Vendedor.C007_C007_Id')
            ->juntar('LEFT JOIN C007 AS Supervisor_2 ON Supervisor_2.C007_Id = Vendedor.C007_C007_Id_2')
            ->onde("D024_Flag_Comercial = 'A' AND D024_Flag_Cliente = 'S' AND D024_Flag_Ativo = 'S'")
            ->onde(Carteira::filtro($contexto, 'D024_Id') ?? '')
            ->ordenar('Prazo.Total DESC, D024_Nome_Empresa, D024_Id')
            ->coluna('D024_Id', 'Código', array('chavePrimaria' => true, 'estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Cliente', array('titulo' => true))
            ->coluna('D020_Nome_Cidade', 'Cidade')
            ->coluna('D018_UF', 'UF', array('estreita' => true))
            ->coluna('Vendedor.C007_Primeiro_Nome', 'Vendedor');
        $meses = $periodo === '' ? array() : self::meses($contexto, $periodo);
        foreach ($meses as $mes) {
            $grade->coluna("Prazo.Mes_{$mes} as Prazo_{$mes}", substr($mes, 4) . '/' . substr($mes, 0, 4), $dias);
        }
        $grade->juntar('LEFT JOIN (' . self::prazos($data, $periodo, $meses) . ') Prazo ON Prazo.Cliente = D024_Id')
            ->coluna('Prazo.Total as Prazo_Total', 'Prazo médio total', $dias)
            ->parametro('Periodo', 'Vendas', 'data')
            ->filtro('Vendedor.C007_Primeiro_Nome', 'Vendedor')
            ->filtro('Supervisor.C007_Primeiro_Nome', 'Supervisor')
            ->filtro('Supervisor_2.C007_Primeiro_Nome', 'Supervisor 2')
            ->filtro('D024_Nome_Empresa,D024_Nome_Fantasia', 'Cliente')
            ->filtro('D024_Bairro', 'Bairro')
            ->filtro('D020_Nome_Cidade', 'Cidade')
            ->filtro('D018_UF', 'UF')
            ->conforme(static fn (array $valores): Definicao => self::por($contexto, $data, $valores));
        // Sem período não se lê a base inteira; o CSV, que não pede filtro, sai vazio.
        return ($periodo !== '' ? $grade : $grade->filtroObrigatorio()->onde('1 = 0'))->definicao();
    }

    /** @return list<string> os meses do período com nota, como 202611 */
    private static function meses(Contexto $contexto, string $periodo): array
    {
        $linhas = $contexto->banco?->consultar("SELECT DISTINCT DATE_FORMAT(T007_Data_Emissao, '%Y%m') AS Mes FROM T007 WHERE {$periodo} ORDER BY Mes");
        return array_values(array_filter(array_map('strval', array_column(is_array($linhas) ? $linhas : array(), 'Mes')), 'ctype_digit'));
    }

    /** @param list<string> $meses */
    private static function prazos(string $data, string $periodo, array $meses): string
    {
        $media = static fn (string $valor): string => "ROUND(SUM(DATEDIFF({$data}, T002_Data_Emissao) * {$valor}) / SUM({$valor}), 2)";
        $colunas = array('T007_D024_Id AS Cliente', $media('T002_Valor_Total') . ' AS Total');
        foreach ($meses as $mes) {
            $colunas[] = $media("IF(DATE_FORMAT(T007_Data_Emissao, '%Y%m') = '{$mes}', T002_Valor_Total, NULL)") . " AS Mes_{$mes}";
        }
        return 'SELECT ' . implode(', ', $colunas) . ' FROM T007'
            . ' INNER JOIN D006 ON D006_Id = T007_D006_Id INNER JOIN T002 ON T002_T007_Id = T007_Id'
            . " WHERE T007_Flag_Cancelada <> 'S' AND D006_Flag_Entrada_Saida = 'S' AND D006_Flag_Gera_Contas = 'R' AND D006_Flag_Devolucao <> 'S'"
            . " AND D006_Flag_Venda_Compra_Outros = 'V' AND {$data} <> '0000-00-00' AND " . ($periodo === '' ? '1 = 0' : $periodo)
            . ' GROUP BY T007_D024_Id';
    }
}
