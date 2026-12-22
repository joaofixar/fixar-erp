<?php

namespace Fx\Prog\Rel\Analiticovendas;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Grade\Filtro;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Rel\Mensal;
use Fx\Prog\Ven\Crm\Carteira;

/**
 * As vendas de todas as empresas (Mensal::VENDA) por cliente ou por produto, em reais ou em
 * quantidade, com uma coluna por mês com nota e o total do período. Quem não vendeu aparece zerado:
 * é por onde se vê quem parou de comprar e o que perdeu giro.
 *
 * Diferente do legado, de propósito:
 * - por produto soma o item em todas as colunas (lá Preço R$ e Preço médio da aba em reais somam a
 *   nota inteira em cada produto dela, grid.php:2141);
 * - o produto soma as vendas de todas as empresas (o D009 é por empresa, e lá o GROUP BY D001_Id fica
 *   com um só, grid.php:1736);
 * - Cliente Qtde traz o cliente uma vez, sem a CFOP (lá ele se repete a cada nota, grid.php:1409);
 * - o mix é percentual, e o vendedor de fato só vê as vendas da carteira dele também por produto.
 */
final class Grade implements Parte
{
    private const LIMITE = 24;
    private const PERIODO = 'Vendas (até 24 meses)';
    private const NUMERO = array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2);

    public function definicao(Contexto $contexto): Definicao
    {
        return self::cliente($contexto, false);
    }

    /** @param array<string, mixed> $filtro */
    public static function cliente(Contexto $contexto, bool $quantidade, array $filtro = array()): Definicao
    {
        // As duas abas recortam os clientes de um jeito, como no legado (grid.php:1066 e :1414).
        $grade = Mensal::clientes($contexto, $quantidade ? "= 'A'" : "<> 'I'", self::PERIODO)
            ->ordenar('IFNULL(Venda.' . ($quantidade ? 'Quantidade' : 'Valor') . ', 0) DESC, D024_Nome_Empresa, D024_Id');
        // Cada nota vem uma vez sozinha (0) e, para a quantidade, uma vez com os itens (1): o total dela não se repete por item.
        $itens = $quantidade
            ? 'INNER JOIN (SELECT 0 AS Item UNION ALL SELECT 1) Parte LEFT JOIN T008 ON Parte.Item = 1 AND T008_T007_Id = T007_Id'
            : '';
        $totais = $quantidade
            ? array('Quantidade' => 'SUM(T008_Quantidade)', 'Valor' => 'SUM(IF(Parte.Item = 0, T007_Valor_Total, 0))')
            : array('Valor' => 'SUM(T007_Valor_Total)');
        $periodo = self::somar($grade, $contexto, $filtro, 'T007_D024_Id', 'D024_Id', $itens, $quantidade ? 'T008_Quantidade' : 'T007_Valor_Total', $totais);
        if ($quantidade) {
            $grade->coluna('IFNULL(Venda.Quantidade, 0) as Quantidade', 'Total Qtde', self::NUMERO);
        }
        $grade->coluna('IFNULL(Venda.Valor, 0) as Valor', 'Total R$', self::NUMERO)
            ->conforme(static fn (array $valores): Definicao => self::cliente($contexto, $quantidade, $valores));
        return self::fechar($grade, $periodo);
    }

    /** @param array<string, mixed> $filtro */
    public static function produto(Contexto $contexto, bool $quantidade, array $filtro = array()): Definicao
    {
        $grade = Construtor::de('D001')
            ->juntar('LEFT JOIN D003 ON D003_Id = D001_D003_Id')
            ->onde("D001_Flag_Ativo = 'S'")
            ->ordenar('IFNULL(Venda.' . ($quantidade ? 'Quantidade' : 'Valor') . ', 0) DESC, D001_Codigo_Produto, D001_Id')
            ->coluna('D001_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D001_Codigo_Produto', 'Código', array('estreita' => true))
            ->coluna('D001_Descricao_Produto', 'Descrição', array('titulo' => true))
            ->coluna('D003_Nome_Linha', 'Grupo')
            ->parametro('Periodo', self::PERIODO, 'data')
            ->filtro('D001_Codigo_Produto', 'Código')
            ->filtro('D001_Descricao_Produto', 'Descrição')
            ->filtro('D003_Nome_Linha', 'Grupo');
        $periodo = self::somar(
            $grade,
            $contexto,
            $filtro,
            'D049_D001_Id',
            'D001_Id',
            'INNER JOIN T008 ON T008_T007_Id = T007_Id LEFT JOIN D009 ON D009_Id = T008_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id',
            $quantidade ? 'T008_Quantidade' : 'T008_Valor_Total_Preco',
            // O mix é sobre tudo o que se vendeu no período, não só sobre o que o filtro mostra.
            array('Quantidade' => 'SUM(T008_Quantidade)', 'Valor' => 'SUM(T008_Valor_Total_Preco)', 'Geral' => 'SUM(SUM(T008_Quantidade)) OVER ()')
        );
        $grade->coluna('IFNULL(Venda.Quantidade, 0) as Quantidade', 'Total Qtde', self::NUMERO)
            ->coluna('IFNULL(Venda.Valor, 0) as Valor', 'Preço R$', self::NUMERO)
            ->coluna('Venda.Valor / Venda.Quantidade as Medio', 'Preço médio', self::NUMERO + array('colunaTotal' => false))
            ->coluna('IFNULL(Venda.Quantidade / Venda.Geral * 100, 0) as Mix', 'Mix %', self::NUMERO + array('colunaTotal' => false))
            ->conforme(static fn (array $valores): Definicao => self::produto($contexto, $quantidade, $valores));
        return self::fechar($grade, $periodo);
    }

    /**
     * Junta as vendas somadas numa consulta só e põe uma coluna por mês. Devolve se o período serve:
     * preenchido e com até 24 meses.
     *
     * @param array<string, mixed> $filtro
     * @param array<string, string> $totais apelido => soma do período
     */
    private static function somar(Construtor $grade, Contexto $contexto, array $filtro, string $chave, string $dono, string $itens, string $valor, array $totais): bool
    {
        $periodo = Filtro::clausula('T007_Data_Emissao', 'data', $filtro['Periodo'] ?? '');
        $meses = Mensal::meses($contexto, $periodo);
        $serve = $periodo !== '' && count($meses) <= self::LIMITE;
        $colunas = array("{$chave} AS Dono");
        foreach ($totais as $apelido => $soma) {
            $colunas[] = "{$soma} AS {$apelido}";
        }
        foreach ($serve ? $meses : array() as $mes) {
            $colunas[] = 'SUM(IF(' . Mensal::MES . " = '{$mes}', {$valor}, 0)) AS Mes_{$mes}";
            $grade->coluna("IFNULL(Venda.Mes_{$mes}, 0) as Venda_{$mes}", Mensal::rotulo($mes), self::NUMERO);
        }
        $carteira = Carteira::filtro($contexto, 'T007_D024_Id');
        $grade->juntar('LEFT JOIN (SELECT ' . implode(', ', $colunas) . ' FROM T007 INNER JOIN D006 ON D006_Id = T007_D006_Id ' . $itens
            . ' WHERE ' . Mensal::VENDA . ' AND ' . ($serve ? $periodo : '1 = 0') . ($carteira === null ? '' : ' AND ' . $carteira)
            . " GROUP BY {$chave}) Venda ON Venda.Dono = {$dono}");
        return $serve;
    }

    /** Sem período que sirva não se lê a base inteira; o CSV, que não pede filtro, sai vazio. */
    private static function fechar(Construtor $grade, bool $serve): Definicao
    {
        return ($serve ? $grade : $grade->filtroObrigatorio()->onde('1 = 0'))->definicao();
    }
}
