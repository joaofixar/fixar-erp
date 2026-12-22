<?php

namespace Fx\Prog\Rel;

use Fx\Framework\Construtor\Grade;
use Fx\Framework\Contexto;
use Fx\Prog\Ven\Crm\Carteira;

/** O que os relatórios com uma coluna por mês têm em comum (Prazo médio e Analítico de vendas). */
final class Mensal
{
    /** A venda que vale nesses relatórios: não cancelada, sem devolução e com contas a receber. */
    public const VENDA = "T007_Flag_Cancelada <> 'S' AND D006_Flag_Entrada_Saida = 'S' AND D006_Flag_Gera_Contas = 'R' AND D006_Flag_Devolucao <> 'S' AND D006_Flag_Venda_Compra_Outros = 'V'";

    /** O mês da nota, como 202611. */
    public const MES = "DATE_FORMAT(T007_Data_Emissao, '%Y%m')";

    /** @return list<string> os meses do período com nota, como 202611 */
    public static function meses(Contexto $contexto, string $periodo): array
    {
        if ($periodo === '') {
            return array();
        }
        $linhas = $contexto->banco?->consultar('SELECT DISTINCT ' . self::MES . " AS Mes FROM T007 WHERE {$periodo} ORDER BY Mes");
        return array_values(array_filter(array_map('strval', array_column(is_array($linhas) ? $linhas : array(), 'Mes')), 'ctype_digit'));
    }

    public static function rotulo(string $mes): string
    {
        return substr($mes, 4) . '/' . substr($mes, 0, 4);
    }

    /** Os clientes ativos que a sessão vê, com os filtros. $comercial recorta a D024_Flag_Comercial; $periodo é o rótulo do período. */
    public static function clientes(Contexto $contexto, string $comercial, string $periodo = 'Vendas'): Grade
    {
        return Grade::de('D024')
            ->juntar('LEFT JOIN D018 ON D018_Id = D024_D018_Id')
            ->juntar('LEFT JOIN D020 ON D020_Id = D024_D020_Id')
            ->juntar('LEFT JOIN C007 AS Vendedor ON Vendedor.C007_Id = D024_C007_Vendedor_Interno')
            ->juntar('LEFT JOIN C007 AS Supervisor ON Supervisor.C007_Id = Vendedor.C007_C007_Id')
            ->juntar('LEFT JOIN C007 AS Supervisor_2 ON Supervisor_2.C007_Id = Vendedor.C007_C007_Id_2')
            ->onde("D024_Flag_Comercial {$comercial} AND D024_Flag_Cliente = 'S' AND D024_Flag_Ativo = 'S'")
            ->onde(Carteira::filtro($contexto, 'D024_Id') ?? '')
            ->coluna('D024_Id', 'Código', array('chavePrimaria' => true, 'estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Cliente', array('titulo' => true))
            ->coluna('D020_Nome_Cidade', 'Cidade')
            ->coluna('D018_UF', 'UF', array('estreita' => true))
            ->coluna('Vendedor.C007_Primeiro_Nome', 'Vendedor')
            ->parametro('Periodo', $periodo, 'data')
            ->filtro('Vendedor.C007_Primeiro_Nome', 'Vendedor')
            ->filtro('Supervisor.C007_Primeiro_Nome', 'Supervisor')
            ->filtro('Supervisor_2.C007_Primeiro_Nome', 'Supervisor 2')
            ->filtro('D024_Nome_Empresa,D024_Nome_Fantasia', 'Cliente')
            ->filtro('D024_Bairro', 'Bairro')
            ->filtro('D020_Nome_Cidade', 'Cidade')
            ->filtro('D018_UF', 'UF');
    }
}
