<?php

namespace Fx\Prog\Rel;

use Fx\Framework\Construtor\Grade;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Grade\Filtro;
use Fx\Prog\Ven\Crm\Carteira;

/**
 * Os analíticos de vendas e de compras: por pessoa ou por produto, em reais ou em quantidade, de
 * todas as empresas, com uma coluna por mês com nota e o total do período. Quem não teve movimento
 * aparece zerado: é por onde se vê quem parou e o que perdeu giro.
 *
 * Diferente do legado (prog/rel/ven/grid.php), de propósito:
 * - por produto soma o item em todas as colunas (lá Preço R$ e Preço médio somam a nota inteira em
 *   cada produto dela, :2141 nas vendas, :1969 e :2300 nas compras);
 * - o produto soma as notas de todas as empresas (o D009 é por empresa, e lá o GROUP BY D001_Id fica
 *   com um só, :1736);
 * - o mix é percentual, e o vendedor de fato só vê a carteira dele também por produto.
 */
final class Analitico
{
    /** A nota, o que ela vale e o item dela: a tabela, a quantidade e o valor. */
    public const VENDAS = array('nota' => 'T007', 'vale' => Mensal::VENDA, 'item' => 'T008', 'valor' => 'T008_Valor_Total_Preco', 'periodo' => 'Vendas (até 24 meses)');
    public const COMPRAS = array('nota' => 'T013', 'vale' => Mensal::COMPRA, 'item' => 'T014', 'valor' => 'T014_Valor_Total_Custo_Final', 'periodo' => 'Compras (até 24 meses)');

    private const LIMITE = 24;
    private const NUMERO = array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2);

    /**
     * @param array<string, string> $de self::VENDAS ou self::COMPRAS
     * @param \Closure(): Grade $pessoas a lista de clientes ou de fornecedores (Mensal)
     * @param array<string, mixed> $filtro
     */
    public static function pessoa(Contexto $contexto, array $de, \Closure $pessoas, bool $quantidade, array $filtro = array()): Definicao
    {
        ['nota' => $nota, 'item' => $item] = $de;
        $grade = $pessoas()->ordenar('IFNULL(Soma.' . ($quantidade ? 'Quantidade' : 'Valor') . ', 0) DESC, D024_Nome_Empresa, D024_Id');
        // Cada nota vem uma vez sozinha (0) e, para a quantidade, uma vez com os itens (1): o total dela não se repete por item.
        $itens = $quantidade
            ? "INNER JOIN (SELECT 0 AS Item UNION ALL SELECT 1) Parte LEFT JOIN {$item} ON Parte.Item = 1 AND {$item}_{$nota}_Id = {$nota}_Id"
            : '';
        $totais = $quantidade
            ? array('Quantidade' => "SUM({$item}_Quantidade)", 'Valor' => "SUM(IF(Parte.Item = 0, {$nota}_Valor_Total, 0))")
            : array('Valor' => "SUM({$nota}_Valor_Total)");
        $serve = self::somar($grade, $contexto, $de, $filtro, "{$nota}_D024_Id", 'D024_Id', $itens, $quantidade ? "{$item}_Quantidade" : "{$nota}_Valor_Total", $totais);
        if ($quantidade) {
            $grade->coluna('IFNULL(Soma.Quantidade, 0) as Quantidade', 'Total Qtde', self::NUMERO);
        }
        $grade->coluna('IFNULL(Soma.Valor, 0) as Valor', 'Total R$', self::NUMERO)
            ->conforme(static fn (array $valores): Definicao => self::pessoa($contexto, $de, $pessoas, $quantidade, $valores));
        return self::fechar($grade, $serve);
    }

    /**
     * @param array<string, string> $de self::VENDAS ou self::COMPRAS
     * @param array<string, mixed> $filtro
     */
    public static function produto(Contexto $contexto, array $de, bool $quantidade, array $filtro = array()): Definicao
    {
        ['nota' => $nota, 'item' => $item, 'valor' => $valor] = $de;
        $grade = Grade::de('D001')
            ->juntar('LEFT JOIN D003 ON D003_Id = D001_D003_Id')
            ->onde("D001_Flag_Ativo = 'S'")
            ->ordenar('IFNULL(Soma.' . ($quantidade ? 'Quantidade' : 'Valor') . ', 0) DESC, D001_Codigo_Produto, D001_Id')
            ->coluna('D001_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D001_Codigo_Produto', 'Código', array('estreita' => true))
            ->coluna('D001_Descricao_Produto', 'Descrição', array('titulo' => true))
            ->coluna('D003_Nome_Linha', 'Grupo')
            ->parametro('Periodo', $de['periodo'], 'data')
            ->filtro('D001_Codigo_Produto', 'Código')
            ->filtro('D001_Descricao_Produto', 'Descrição')
            ->filtro('D003_Nome_Linha', 'Grupo');
        $serve = self::somar(
            $grade,
            $contexto,
            $de,
            $filtro,
            'D049_D001_Id',
            'D001_Id',
            "INNER JOIN {$item} ON {$item}_{$nota}_Id = {$nota}_Id LEFT JOIN D009 ON D009_Id = {$item}_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id",
            $quantidade ? "{$item}_Quantidade" : $valor,
            // O mix é sobre tudo o que se movimentou no período, não só sobre o que o filtro mostra.
            array('Quantidade' => "SUM({$item}_Quantidade)", 'Valor' => "SUM({$valor})", 'Geral' => "SUM(SUM({$item}_Quantidade)) OVER ()")
        );
        $grade->coluna('IFNULL(Soma.Quantidade, 0) as Quantidade', 'Total Qtde', self::NUMERO)
            ->coluna('IFNULL(Soma.Valor, 0) as Valor', 'Preço R$', self::NUMERO)
            ->coluna('Soma.Valor / Soma.Quantidade as Medio', 'Preço médio', self::NUMERO + array('colunaTotal' => false))
            ->coluna('IFNULL(Soma.Quantidade / Soma.Geral * 100, 0) as Mix', 'Mix %', self::NUMERO + array('colunaTotal' => false))
            ->conforme(static fn (array $valores): Definicao => self::produto($contexto, $de, $quantidade, $valores));
        return self::fechar($grade, $serve);
    }

    /**
     * Junta as notas somadas numa consulta só e põe uma coluna por mês. Devolve se o período serve:
     * preenchido e com até 24 meses.
     *
     * @param array<string, string> $de
     * @param array<string, mixed> $filtro
     * @param array<string, string> $totais apelido => soma do período
     */
    private static function somar(Grade $grade, Contexto $contexto, array $de, array $filtro, string $chave, string $dono, string $itens, string $valor, array $totais): bool
    {
        $nota = $de['nota'];
        $periodo = Filtro::clausula("{$nota}_Data_Emissao", 'data', $filtro['Periodo'] ?? '');
        $meses = Mensal::meses($contexto, $nota, $periodo);
        $serve = $periodo !== '' && count($meses) <= self::LIMITE;
        $colunas = array("{$chave} AS Dono");
        foreach ($totais as $apelido => $soma) {
            $colunas[] = "{$soma} AS {$apelido}";
        }
        foreach ($serve ? $meses : array() as $mes) {
            $colunas[] = 'SUM(IF(' . Mensal::mes($nota) . " = '{$mes}', {$valor}, 0)) AS Mes_{$mes}";
            $grade->coluna("IFNULL(Soma.Mes_{$mes}, 0) as Soma_{$mes}", Mensal::rotulo($mes), self::NUMERO);
        }
        $carteira = Carteira::filtro($contexto, "{$nota}_D024_Id");
        $grade->juntar('LEFT JOIN (SELECT ' . implode(', ', $colunas) . " FROM {$nota} INNER JOIN D006 ON D006_Id = {$nota}_D006_Id {$itens}"
            . " WHERE {$de['vale']} AND " . ($serve ? $periodo : '1 = 0') . ($carteira === null ? '' : ' AND ' . $carteira)
            . " GROUP BY {$chave}) Soma ON Soma.Dono = {$dono}");
        return $serve;
    }

    /** Sem período que sirva não se lê a base inteira; o CSV, que não pede filtro, sai vazio. */
    private static function fechar(Grade $grade, bool $serve): Definicao
    {
        return ($serve ? $grade : $grade->filtroObrigatorio()->onde('1 = 0'))->definicao();
    }
}
