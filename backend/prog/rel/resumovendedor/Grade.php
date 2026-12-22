<?php

namespace Fx\Prog\Rel\Resumovendedor;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Grade\Filtro;
use Fx\Framework\Literal;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Ven\Crm\Carteira;

/**
 * As vendas da empresa atual por período, contra a cota da programação: os três meses até o
 * escolhido, com o total, e as semanas e os dias do mês escolhido. Quem só vê parte das vendas vê
 * as notas e a cota dos vendedores que enxerga.
 *
 * Diferente do legado (grid.php), de propósito:
 * - a devolução emitida pela Fixar conta: a consulta do legado falha (T007_C004_Id ambíguo, :2662) e
 *   ela sai sempre zerada; a do último dia do período também conta (T013_Data_Entrada tem hora);
 * - cliente novo é o que nunca comprou da empresa: no primeiro mês o legado conta todos (a
 *   conferência falha, :2693), e nos outros olha só as compras da equipe filtrada;
 * - o total conta cada cliente uma vez (o legado soma os meses, :2634) e a margem dele usa a mesma
 *   conta dos meses (o legado soma as razões das notas, :2748);
 * - a cota total soma todos os vendedores (o legado a zera a cada um, :2500);
 * - o vendedor sem cargo no cadastro entra (o legado o perde no LIKE com nulo);
 * - as semanas contam sábado e domingo.
 */
final class Grade implements Parte
{
    private const NUMERO = array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 0, 'colunaTotal' => false);
    private const VALOR = array('colunaCasasDecimais' => 2) + self::NUMERO;
    private const VENDA = "INNER JOIN D006 ON D006_Id = T007_D006_Id AND D006_Flag_Venda_Compra_Outros = 'V' LEFT JOIN C007 ON C007.C007_Id = T007_C007_Id_Vendedor_Interno";

    public function definicao(Contexto $contexto): Definicao
    {
        return self::meses($contexto, array());
    }

    /** @param array<string, mixed> $filtro */
    private static function meses(Contexto $contexto, array $filtro): Definicao
    {
        $quem = self::quem($contexto, $filtro);
        $meses = self::programacao($contexto, $filtro, $quem);
        $linhas = array();
        foreach ($meses as $indice => $mes) {
            $linhas[] = array('nome' => $mes['nome'], 'uteis' => Programacao::diasUteis($mes['inicio'], $mes['fim'])) + $mes + array('ordem' => $indice + 1);
        }
        $mensais = self::periodo($linhas);
        $cotas = array_filter(array_column($meses, 'cota'), static fn (?float $cota): bool => $cota !== null);
        // O total é um período de ponta a ponta (grid.php:2583): os meses podem se cruzar ou deixar dias de fora.
        $linhas[] = array(
            'nome' => 'Total',
            'uteis' => Programacao::diasUteis($meses[0]['inicio'], $meses[2]['fim']),
            'inicio' => $meses[0]['inicio'],
            'fim' => $meses[2]['fim'],
            'cota' => $cotas === array() ? null : array_sum($cotas),
            'ordem' => 4,
        );
        $periodo = self::periodo($linhas);
        $empresa = $contexto->empresa;
        $venda = "INNER JOIN T007 ON T007_Data_Emissao BETWEEN Periodo.Inicio AND Periodo.Fim " . self::VENDA;
        $onde = "WHERE T007_C004_Id = {$empresa} AND T007_Flag_Cancelada <> 'S'{$quem}";
        $porPeriodo = ' GROUP BY Periodo.Ordem';
        $grade = Construtor::de($periodo)
            ->juntar("LEFT JOIN (SELECT Periodo.Ordem, SUM(T007_Valor_Total_Produtos) AS Realizado, COUNT(DISTINCT T007_D024_Id) AS Clientes, COUNT(*) AS Notas, SUM(T007_Valor_Total_Custo) AS Custo, SUM(" . self::liquido($contexto) . ") AS Liquido FROM {$periodo} {$venda} {$onde}{$porPeriodo}) Venda ON Venda.Ordem = Periodo.Ordem")
            // O novo é do mês em que comprou primeiro, então o total dele vem dos meses (a linha nula do ROLLUP).
            ->juntar("LEFT JOIN (SELECT Periodo.Ordem, COUNT(DISTINCT T007_D024_Id) AS Clientes, SUM(T007_Valor_Total_Produtos) AS Valor FROM {$mensais} {$venda} {$onde} AND NOT EXISTS (SELECT 1 FROM T007 Antes INNER JOIN D006 Cfop ON Cfop.D006_Id = Antes.T007_D006_Id AND Cfop.D006_Flag_Venda_Compra_Outros = 'V' WHERE Antes.T007_D024_Id = T007.T007_D024_Id AND Antes.T007_C004_Id = {$empresa} AND Antes.T007_Data_Emissao < Periodo.Inicio){$porPeriodo} WITH ROLLUP) Novo ON IFNULL(Novo.Ordem, 4) = Periodo.Ordem")
            // A nota sem parcelas no pedido entra na conta com zero dia, como no legado (:2735).
            ->juntar("LEFT JOIN (SELECT Periodo.Ordem, SUM(T090_Prazos_Dias) / COUNT(*) AS Dias FROM {$periodo} {$venda} LEFT JOIN T090 ON T090_T005_Id = T007_T005_Id {$onde}{$porPeriodo}) Prazo ON Prazo.Ordem = Periodo.Ordem")
            ->juntar('LEFT JOIN (SELECT Periodo.Ordem, COUNT(DISTINCT Nota) AS Notas, SUM(Valor) AS Valor FROM ' . self::devolucoes($empresa, $periodo, $meses[0]['inicio'], $meses[2]['fim'], $quem) . "{$porPeriodo}) Devolucao ON Devolucao.Ordem = Periodo.Ordem")
            ->ordenar('Periodo.Posicao')
            ->coluna('Periodo.Posicao as Posicao', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('Periodo.Nome as Nome', 'Mês', array('titulo' => true, 'colunaOrdenar' => false))
            ->coluna('Periodo.Inicio as Inicio', 'De', array('estreita' => true))
            ->coluna('Periodo.Fim as Fim', 'Até', array('estreita' => true))
            ->coluna('Periodo.Uteis as Uteis', 'Dias úteis', self::NUMERO)
            ->coluna('Periodo.Cota as Cota', 'Cota', self::VALOR)
            ->coluna('IFNULL(Venda.Realizado, 0) as Realizado', 'Realizado', self::VALOR)
            ->coluna('IFNULL(Venda.Realizado, 0) / Periodo.Cota * 100 as Atingido', '% atingido', self::VALOR)
            ->coluna('IFNULL(Venda.Clientes, 0) as Clientes', 'Clientes atendidos', self::NUMERO)
            ->coluna('IFNULL(Novo.Clientes, 0) as Novos', 'Clientes novos', self::NUMERO)
            ->coluna('IFNULL(Novo.Valor, 0) as Valor_Novos', 'Valor dos novos', self::VALOR)
            ->coluna('IFNULL(Venda.Notas, 0) as Notas', 'Notas emitidas', self::NUMERO)
            ->coluna('IFNULL(Devolucao.Notas, 0) as Devolucoes', 'Devoluções', self::NUMERO)
            ->coluna('IFNULL(Devolucao.Valor, 0) as Devolvido', 'Valor devolvido', self::VALOR)
            ->coluna('(Venda.Liquido - Venda.Custo) / Venda.Liquido * 100 as Margem', 'Margem média %', self::VALOR)
            ->coluna('IFNULL(Prazo.Dias, 0) as Prazo', 'Prazo médio', self::NUMERO);
        return self::filtros($grade)
            ->conforme(static fn (array $valores): Definicao => self::meses($contexto, $valores))
            ->definicao();
    }

    /**
     * O mês escolhido aberto em semanas (as da programação, com a cota) ou em dias.
     *
     * @param array<string, mixed> $filtro
     */
    public static function doMes(Contexto $contexto, string $aba, array $filtro = array()): Definicao
    {
        $quem = self::quem($contexto, $filtro);
        $mes = self::programacao($contexto, $filtro, $quem)[2];
        $linhas = array();
        if ($aba === 'semanas') {
            foreach ($mes['semanas'] as $indice => $semana) {
                $linhas[] = array('nome' => 'Semana ' . ($indice + 1), 'ordem' => $indice + 1) + $semana;
            }
        } else {
            foreach (Programacao::dias($mes['inicio'], $mes['fim']) as $indice => $dia) {
                $nome = array('Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb')[(int) date('w', (int) strtotime($dia))];
                $linhas[] = array('nome' => $nome, 'ordem' => $indice + 1, 'inicio' => $dia, 'fim' => $dia, 'cota' => null);
            }
        }
        $periodo = self::periodo($linhas);
        $valor = array('colunaTotal' => true) + self::VALOR;
        $liquido = 'IFNULL(Venda.Valor, 0) - IFNULL(Devolucao.Valor, 0)';
        $grade = Construtor::de($periodo)
            ->juntar("LEFT JOIN (SELECT Periodo.Ordem, SUM(T007_Valor_Total_Produtos) AS Valor FROM {$periodo} INNER JOIN T007 ON T007_Data_Emissao BETWEEN Periodo.Inicio AND Periodo.Fim " . self::VENDA . " WHERE T007_C004_Id = {$contexto->empresa} AND T007_Flag_Cancelada <> 'S'{$quem} GROUP BY Periodo.Ordem) Venda ON Venda.Ordem = Periodo.Ordem")
            ->juntar('LEFT JOIN (SELECT Periodo.Ordem, SUM(Valor) AS Valor FROM ' . self::devolucoes($contexto->empresa, $periodo, $mes['inicio'], $mes['fim'], $quem) . ' GROUP BY Periodo.Ordem) Devolucao ON Devolucao.Ordem = Periodo.Ordem')
            ->ordenar('Periodo.Posicao')
            ->coluna('Periodo.Posicao as Posicao', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false));
        if ($aba === 'semanas') {
            $grade->coluna('Periodo.Nome as Nome', 'Semana', array('titulo' => true, 'colunaOrdenar' => false))
                ->coluna('Periodo.Inicio as Inicio', 'De', array('estreita' => true))
                ->coluna('Periodo.Fim as Fim', 'Até', array('estreita' => true));
        } else {
            $grade->coluna('Periodo.Inicio as Inicio', 'Dia', array('titulo' => true, 'estreita' => true))
                ->coluna('Periodo.Nome as Nome', '', array('estreita' => true, 'colunaOrdenar' => false));
        }
        $grade->coluna('IFNULL(Venda.Valor, 0) as Vendas', 'Vendas', $valor)
            ->coluna('IFNULL(Devolucao.Valor, 0) as Devolvido', 'Devoluções', $valor)
            ->coluna($liquido . ' as Liquido', 'Líquido', $valor);
        if ($aba === 'semanas') {
            // Aqui o percentual desconta a devolução; no mês, não (grid.php:2999 e :2646).
            $grade->coluna('Periodo.Cota as Cota', 'Cota', $valor)
                ->coluna("({$liquido}) / Periodo.Cota * 100 as Atingido", '% atingido', self::VALOR);
        }
        return self::filtros($grade)
            ->conforme(static fn (array $valores): Definicao => self::doMes($contexto, $aba, $valores))
            ->definicao();
    }

    private static function filtros(Construtor $grade): Construtor
    {
        $ano = (int) date('Y');
        return $grade
            ->parametro('Mes', 'Mês', opcoes: array_combine(range(1, 12), Programacao::MESES), todos: 'Atual')
            ->parametro('Ano', 'Ano', opcoes: array_combine(range($ano + 1, $ano - 3), array_map('strval', range($ano + 1, $ano - 3))), todos: 'Atual')
            ->parametro('Vendedor', 'Vendedor')
            ->parametro('Cargo', 'Cargo')
            ->parametro('Supervisor', 'Supervisor');
    }

    /**
     * De quem são as vendas, pelo vendedor da nota (a cota é dele; a Carteira iria pelo cliente): o recorte da sessão e os filtros, como mais condições do WHERE.
     *
     * @param array<string, mixed> $filtro
     */
    private static function quem(Contexto $contexto, array $filtro): string
    {
        $vendedores = Carteira::vendedores($contexto);
        $supervisor = Filtro::clausula('Chefe.C007_Primeiro_Nome', 'texto', $filtro['Supervisor'] ?? '');
        $partes = array(
            $vendedores === null ? '' : 'C007.C007_Id IN (' . ($vendedores === array() ? '0' : implode(', ', $vendedores)) . ')',
            Filtro::clausula('C007.C007_Primeiro_Nome', 'texto', $filtro['Vendedor'] ?? ''),
            Filtro::clausula('C007.C007_Cargo', 'texto', $filtro['Cargo'] ?? ''),
            $supervisor === '' ? '' : "C007.C007_C007_Id IN (SELECT Chefe.C007_Id FROM C007 Chefe WHERE {$supervisor})",
        );
        return implode('', array_map(static fn (string $parte): string => $parte === '' ? '' : ' AND ' . $parte, $partes));
    }

    /**
     * @param array<string, mixed> $filtro
     * @return list<array{nome: string, inicio: string, fim: string, cota: float|null, semanas: list<array{inicio: string, fim: string, cota: float|null}>}>
     */
    private static function programacao(Contexto $contexto, array $filtro, string $quem): array
    {
        $mes = (int) ($filtro['Mes'] ?? 0);
        $ano = (int) ($filtro['Ano'] ?? 0);
        // A 63 é o usuário do fornecedor (grid.php:2492).
        $linhas = $contexto->banco?->consultar("SELECT C007.C007_Programacao_Vendas FROM C007 WHERE C007.C007_Programacao_Vendas <> '' AND C007.C007_Ativo <> 'N' AND C007.C007_Id <> 63{$quem} ORDER BY C007.C007_Id");
        return Programacao::ler(
            array_map('strval', array_column(is_array($linhas) ? $linhas : array(), 'C007_Programacao_Vendas')),
            $mes >= 1 && $mes <= 12 ? $mes : (int) date('n'),
            $ano >= 2000 && $ano <= 2100 ? $ano : (int) date('Y')
        );
    }

    /**
     * Os períodos como tabela. Só entra o que a Programacao montou: datas conferidas e números.
     *
     * @param list<array<string, mixed>> $linhas
     */
    private static function periodo(array $linhas): string
    {
        $partes = array();
        foreach ($linhas as $indice => $linha) {
            $partes[] = sprintf(
                "SELECT %d AS Posicao, %d AS Ordem, %s AS Nome, %s AS Inicio, %s AS Fim, %d AS Uteis, %s AS Cota",
                $indice + 1,
                $linha['ordem'],
                Literal::texto($linha['nome']),
                Literal::texto($linha['inicio']),
                Literal::texto($linha['fim']),
                $linha['uteis'] ?? 0,
                $linha['cota'] === null ? 'NULL' : number_format($linha['cota'], 2, '.', '')
            );
        }
        return '(' . implode(' UNION ALL ', $partes) . ') Periodo';
    }

    /** O valor dos produtos sem os impostos que a empresa soma no preço (C031), base da margem. */
    private static function liquido(Contexto $contexto): string
    {
        $conta = 'T007_Valor_Total_Produtos';
        foreach (array('ICMS', 'PIS', 'COFINS', 'IRPJ', 'CSLL') as $imposto) {
            if ($contexto->configuracao("somar{$imposto}PrecoVenda") === 'S') {
                $conta .= " - IFNULL(T007_Valor_Total_{$imposto}, 0)";
            }
        }
        return $conta;
    }

    /** As devoluções do período: as recebidas do cliente (T013) e as emitidas pela Fixar (T007), do vendedor da venda. */
    private static function devolucoes(int $empresa, string $periodo, string $inicio, string $fim, string $quem): string
    {
        // As datas entram em cada leitura para não varrer o histórico inteiro.
        $entre = static fn (string $data): string => " AND {$data} >= '{$inicio}' AND {$data} < DATE_ADD('{$fim}', INTERVAL 1 DAY)";
        $recebidas = "SELECT T013_Data_Entrada AS Data, CONCAT('R', T013_Id) AS Nota, T014_Valor_Total_Custo AS Valor FROM T013"
            . " INNER JOIN T014 ON T014_T013_Id = T013_Id INNER JOIN D006 ON D006_Id = T014_D006_Id AND D006_Flag_Venda_Compra_Outros = 'DV'"
            . ' INNER JOIN T008 ON T008_Id = T014_T008_Id INNER JOIN T007 ON T007_Id = T008_T007_Id'
            . ' LEFT JOIN C007 ON C007.C007_Id = T007_C007_Id_Vendedor_Interno'
            . " WHERE T013_C004_Id = {$empresa} AND T013_Flag_Cancelada <> 'S' AND T007_Flag_Cancelada <> 'S'" . $entre('T013_Data_Entrada') . $quem;
        $emitidas = "SELECT Nota.T007_Data_Emissao, CONCAT('E', Nota.T007_Id), Item.T008_Valor_Total_Preco FROM T007 Nota"
            . " INNER JOIN T008 Item ON Item.T008_T007_Id = Nota.T007_Id INNER JOIN D006 ON D006_Id = Item.T008_D006_Id AND D006_Flag_Venda_Compra_Outros = 'DV'"
            . ' INNER JOIN T008 Vendido ON Vendido.T008_Id = Item.T008_T008_Id INNER JOIN T007 Venda ON Venda.T007_Id = Vendido.T008_T007_Id'
            . ' LEFT JOIN C007 ON C007.C007_Id = Venda.T007_C007_Id_Vendedor_Interno'
            . " WHERE Nota.T007_C004_Id = {$empresa} AND Nota.T007_Flag_Cancelada <> 'S' AND Venda.T007_Flag_Cancelada <> 'S'" . $entre('Nota.T007_Data_Emissao') . $quem;
        return "{$periodo} INNER JOIN ({$recebidas} UNION ALL {$emitidas}) Devolvido ON Devolvido.Data >= Periodo.Inicio AND Devolvido.Data < DATE_ADD(Periodo.Fim, INTERVAL 1 DAY)";
    }
}
