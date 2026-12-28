<?php

namespace Fx\Prog\Crm\Crm;

use Fx\Framework\Contexto;
use Fx\Prog\Ven\Crm\Carteira;

/**
 * O resumo da bancada (crm001Resumo, outro.php:709). R1 aparece sempre; R2 só com a
 * permissão 200 ou alçada 4 (tab.php:521-523, grid.php:2601).
 */
final class Resumo
{
    /** Pedidos em aberto: outro.php:729-737. */
    private const ATIVOS = '0,14,15,13,6,1,2,3,10';

    /** @return array<string, mixed> */
    public static function ler(Contexto $contexto): array
    {
        $amplo = $contexto->pode(200) || $contexto->alcada === 4;
        $resumo = array(
            'amplo' => $amplo,
            'pedidos' => array(
                'ativos' => self::pedidos($contexto, self::ATIVOS),
                'pendentes' => self::pedidos($contexto, '0'),
                'aprovados' => self::pedidos($contexto, '14'),
                'negados' => self::pedidos($contexto, '15'),
                'analiseComercial' => self::pedidos($contexto, '13'),
                'analiseFinanceiro' => self::pedidos($contexto, '6'),
                'imprimir' => self::pedidos($contexto, '1'),
                'separando' => self::pedidos($contexto, '2'),
                'conferindo' => self::pedidos($contexto, '10'),
                'gerarNf' => self::pedidos($contexto, '3'),
                'aguardandoColeta' => self::pedidos($contexto, '4'),
                'vencidos' => self::pedidos($contexto, '26'),
            ),
            'clientes' => self::clientes($contexto),
            'mes' => self::mes($contexto),
            'cancelados' => self::cancelados($contexto),
            'ativosPorCliente' => self::ativosPorCliente($contexto),
        );
        if ($amplo) {
            $resumo['diario'] = self::diario($contexto);
        }
        return $resumo;
    }

    /** @return array{quantidade: string, valor: string} */
    private static function pedidos(Contexto $contexto, string $status): array
    {
        if ($contexto->banco === null) {
            return array('quantidade' => '0', 'valor' => '0');
        }
        $carteira = Carteira::filtro($contexto, 'T005_D024_Id');
        $linhas = $contexto->banco->consultar(
            'SELECT COUNT(*) AS quantidade, SUM(T005_Valor_Total) AS valor FROM T005'
            . ' WHERE T005_C004_Id = ? AND T005_Flag_Status IN (' . $status . ')'
            . ' AND (T005_T005_Id_Agrupado <= 0 OR T005_T005_Id_Agrupado IS NULL)'
            . ($carteira !== null ? ' AND ' . $carteira : ''),
            array((string) $contexto->empresa)
        );
        return self::par($linhas);
    }

    /** @return array{cadastrados: string, ativos: string, inativos: string} */
    private static function clientes(Contexto $contexto): array
    {
        return array(
            'cadastrados' => self::contaClientes($contexto, ''),
            // outro.php:911-918: ativos comerciais.
            'ativos' => self::contaClientes($contexto, " AND D024_Flag_Comercial = 'A'"),
            // outro.php:924-931: inativos comerciais.
            'inativos' => self::contaClientes($contexto, " AND D024_Flag_Comercial != 'A'"),
        );
    }

    private static function contaClientes(Contexto $contexto, string $extra): string
    {
        if ($contexto->banco === null) {
            return '0';
        }
        $carteira = Carteira::filtro($contexto, 'D024_Id');
        $linhas = $contexto->banco->consultar(
            "SELECT COUNT(*) AS quantidade FROM D024 WHERE D024_Flag_Ativo = 'S' AND D024_Flag_Cliente = 'S'"
            . $extra
            . ($carteira !== null ? ' AND ' . $carteira : '')
        );
        return (string) ((is_array($linhas) && isset($linhas[0])) ? ($linhas[0]['quantidade'] ?? '0') : '0');
    }

    /** @return array{vendas: array{quantidade: string, valor: string}, orcamentos: array{quantidade: string, valor: string}} */
    private static function mes(Contexto $contexto): array
    {
        $inicio = date('Y-m-01');
        $fim = date('Y-m-t');
        return array(
            'vendas' => self::vendasDoMes($contexto, $inicio, $fim),
            'orcamentos' => self::orcamentosDoMes($contexto, $inicio, $fim),
        );
    }

    /** @return array{quantidade: string, valor: string} */
    private static function vendasDoMes(Contexto $contexto, string $inicio, string $fim): array
    {
        if ($contexto->banco === null) {
            return array('quantidade' => '0', 'valor' => '0');
        }
        $carteira = Carteira::filtro($contexto, 'T007_D024_Id');
        $linhas = $contexto->banco->consultar(
            'SELECT COUNT(*) AS quantidade, SUM(T007_Valor_Total) AS valor FROM T007'
            . ' LEFT JOIN D006 ON D006_Id = T007_D006_Id'
            . ' WHERE T007_C004_Id = ? AND T007_Data_Emissao >= ? AND T007_Data_Emissao <= ?'
            . " AND T007_Flag_Cancelada != 'S' AND D006_Flag_Entrada_Saida = 'S'"
            . " AND D006_Flag_Venda_Compra_Outros = 'V' AND D006_Flag_Devolucao != 'S'"
            . ($carteira !== null ? ' AND ' . $carteira : ''),
            array((string) $contexto->empresa, $inicio, $fim)
        );
        return self::par($linhas);
    }

    /** @return array{quantidade: string, valor: string} */
    private static function orcamentosDoMes(Contexto $contexto, string $inicio, string $fim): array
    {
        if ($contexto->banco === null) {
            return array('quantidade' => '0', 'valor' => '0');
        }
        $carteira = Carteira::filtro($contexto, 'T003_D024_Id');
        $linhas = $contexto->banco->consultar(
            'SELECT COUNT(*) AS quantidade, SUM(T003_Valor_Total) AS valor FROM T003'
            . ' WHERE T003_C004_Id = ? AND T003_Data_Emissao >= ? AND T003_Data_Emissao <= ?'
            . ($carteira !== null ? ' AND ' . $carteira : ''),
            array((string) $contexto->empresa, $inicio, $fim)
        );
        return self::par($linhas);
    }

    /** @return list<array{motivo: string, quantidade: string, valor: string}> */
    private static function cancelados(Contexto $contexto): array
    {
        if ($contexto->banco === null) {
            return array();
        }
        $carteira = Carteira::filtro($contexto, 'T003_D024_Id');
        $linhas = $contexto->banco->consultar(
            'SELECT COUNT(*) AS quantidade, SUM(T003_Valor_Total) AS valor, D047_Descricao_Motivo FROM T003'
            . ' LEFT JOIN D047 ON D047_Id = T003_D047_Id'
            . ' WHERE T003_C004_Id = ? AND T003_Data_Emissao >= ? AND T003_Data_Emissao <= ?'
            . " AND T003_Flag_Perdido = 'S'"
            . ($carteira !== null ? ' AND ' . $carteira : '')
            . ' GROUP BY D047_Id',
            array((string) $contexto->empresa, date('Y-m-01'), date('Y-m-t'))
        );
        $saida = array();
        foreach (is_array($linhas) ? $linhas : array() as $linha) {
            $saida[] = array(
                'motivo' => (string) ($linha['D047_Descricao_Motivo'] ?? ''),
                'quantidade' => (string) ($linha['quantidade'] ?? '0'),
                'valor' => (string) ($linha['valor'] ?? '0'),
            );
        }
        return $saida;
    }

    /** @return list<array{id: string, nome: string, pedidos: string, total: string}> */
    private static function ativosPorCliente(Contexto $contexto): array
    {
        if ($contexto->banco === null) {
            return array();
        }
        $carteira = Carteira::filtro($contexto, 'T005_D024_Id');
        $linhas = $contexto->banco->consultar(
            'SELECT COUNT(DISTINCT T005_Id) AS pedidos, SUM(T006_Valor_Total_Preco) AS totalProdutos,'
            . ' D024_Id, D024_Nome_Empresa FROM T005'
            . ' LEFT JOIN T006 ON T006_T005_Id = T005_Id'
            . ' LEFT JOIN D024 ON D024_Id = T005_D024_Id'
            . ' WHERE T005_C004_Id = ? AND T005_Flag_Status IN (0,14,15)'
            . ' AND (T005_T005_Id_Agrupado <= 0 OR T005_T005_Id_Agrupado IS NULL)'
            . ($carteira !== null ? ' AND ' . $carteira : '')
            . ' GROUP BY D024_Id ORDER BY SUM(T006_Valor_Total_Preco) DESC',
            array((string) $contexto->empresa)
        );
        $saida = array();
        foreach (is_array($linhas) ? $linhas : array() as $linha) {
            $saida[] = array(
                'id' => (string) ($linha['D024_Id'] ?? ''),
                'nome' => (string) ($linha['D024_Nome_Empresa'] ?? ''),
                'pedidos' => (string) ($linha['pedidos'] ?? '0'),
                'total' => (string) ($linha['totalProdutos'] ?? '0'),
            );
        }
        return $saida;
    }

    /**
     * O R2 diário (crm001GridResumo, grid.php:2724-2782): a linha geral, sem recorte de
     * vendedor, cliente, produto ou CFOP.
     *
     * @return list<array<string, mixed>>
     */
    private static function diario(Contexto $contexto): array
    {
        if ($contexto->banco === null) {
            return array();
        }
        $linhas = $contexto->banco->consultar(
            'SELECT R001_Data, R001_Clientes_Nr, R001_Orcamentos_Nr, R001_Orcamentos_Valor_Total,'
            . ' R001_Pedidos_Nr, R001_Pedidos_Valor_Total, R001_Faturados_Nr, R001_Faturados_Valor_Total'
            . ' FROM R001 WHERE R001_C007_Id_Vendedor = 0 AND R001_C007_Id_Supervisor = 0'
            . ' AND R001_D024_Id = 0 AND R001_D049_Id = 0 AND R001_D006_Id = 0'
            . ' GROUP BY R001_Data ORDER BY R001_Data DESC'
        );
        $saida = array();
        foreach (is_array($linhas) ? $linhas : array() as $linha) {
            $saida[] = array(
                'data' => (string) ($linha['R001_Data'] ?? ''),
                'clientes' => (string) ($linha['R001_Clientes_Nr'] ?? '0'),
                'orcamentos' => array(
                    'quantidade' => (string) ($linha['R001_Orcamentos_Nr'] ?? '0'),
                    'valor' => (string) ($linha['R001_Orcamentos_Valor_Total'] ?? '0'),
                ),
                'pedidos' => array(
                    'quantidade' => (string) ($linha['R001_Pedidos_Nr'] ?? '0'),
                    'valor' => (string) ($linha['R001_Pedidos_Valor_Total'] ?? '0'),
                ),
                'notas' => array(
                    'quantidade' => (string) ($linha['R001_Faturados_Nr'] ?? '0'),
                    'valor' => (string) ($linha['R001_Faturados_Valor_Total'] ?? '0'),
                ),
            );
        }
        return $saida;
    }

    /**
     * @param mixed $linhas
     * @return array{quantidade: string, valor: string}
     */
    private static function par(mixed $linhas): array
    {
        $linha = is_array($linhas) && isset($linhas[0]) ? $linhas[0] : array();
        return array(
            'quantidade' => (string) ($linha['quantidade'] ?? '0'),
            'valor' => (string) ($linha['valor'] ?? '0'),
        );
    }
}
