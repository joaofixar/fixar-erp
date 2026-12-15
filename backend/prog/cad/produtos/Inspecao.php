<?php

namespace Fx\Prog\Cad\Produtos;

use Fx\Framework\Contexto;
use Fx\Prog\Fin\Receber\Titulos;

/**
 * O produto no inspetor da bancada (modelo F, ADR 0053): PRODUTO, PREÇO E CUSTO, ESTOQUE, e no
 * painel as últimas vendas (itens de pedido da empresa). Tudo da D009 da empresa da sessão.
 */
final class Inspecao
{
    public const LINHAS = 30;

    /** @return array{secoes: list<array<string, mixed>>, tabelas: list<array<string, mixed>>}|null */
    public static function doProduto(Contexto $contexto, string $id): ?array
    {
        if (!ctype_digit($id) || $contexto->banco === null) {
            return null;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT D001_Codigo_Produto, D001_Descricao_Produto, D001_Codigo_Barras, D037_Unidade, D005_Classificacao_Fiscal, D003_Nome_Linha, D082_Marca,'
            . ' D009_Id, D009_Preco_1, D009_Valor_Custo_Unitario, D009_Quantidade_Estoque, D009_Quantidade_Estoque_Liquido, D009_Quantidade_OC,'
            . ' D009_Data_Ultima_Entrada, D009_Data_Ultima_Venda'
            . ' FROM D001 LEFT JOIN D009 ON D009_D001_Id = D001_Id AND D009_C004_Id = ' . $contexto->empresa
            . ' LEFT JOIN D037 ON D037_Id = D001_D037_Id LEFT JOIN D005 ON D005_Id = D001_D005_Id LEFT JOIN D003 ON D003_Id = D001_D003_Id'
            . ' LEFT JOIN D049 ON D049_D001_Id = D001_Id LEFT JOIN D082 ON D082_Id = D049_D082_Id'
            . ' WHERE D001_Id = ' . $id . ' LIMIT 1'
        );
        if (!is_array($linhas) || !isset($linhas[0])) {
            return null;
        }
        $p = $linhas[0];
        $texto = static fn (string $coluna): string => trim((string) ($p[$coluna] ?? ''));
        $preco = (float) ($p['D009_Preco_1'] ?? 0);
        $custo = (float) ($p['D009_Valor_Custo_Unitario'] ?? 0);
        $margem = $preco > 0 && $custo > 0 ? round(($preco - $custo) / $preco * 100, 1) : null;
        $livre = (float) ($p['D009_Quantidade_Estoque_Liquido'] ?? 0);
        $produto = array_values(array_filter(array(
            self::linha('Código', $texto('D001_Codigo_Produto')),
            self::linha('EAN', $texto('D001_Codigo_Barras')),
            self::linha('Unidade', $texto('D037_Unidade')),
            self::linha('NCM', $texto('D005_Classificacao_Fiscal')),
            self::linha('Grupo', $texto('D003_Nome_Linha')),
            self::linha('Marca', $texto('D082_Marca')),
        )));
        $secoes = array(
            array('titulo' => 'Produto', 'linhas' => $produto),
            array('titulo' => 'Preço e custo', 'linhas' => array_values(array_filter(array(
                array('rotulo' => 'Preço', 'valor' => Titulos::valor($preco)),
                array('rotulo' => 'Custo', 'valor' => Titulos::valor($custo)),
                $margem !== null ? array('rotulo' => 'Margem', 'valor' => number_format($margem, 1, ',', '.') . '%', 'destaque' => true) + ($margem < 0 ? array('tom' => 'perigo') : array()) : null,
            )))),
            array('titulo' => 'Estoque', 'linhas' => array_values(array_filter(array(
                array('rotulo' => 'Físico', 'valor' => self::quantidade($p['D009_Quantidade_Estoque'] ?? 0)),
                array('rotulo' => 'Livre', 'valor' => self::quantidade($livre), 'destaque' => true) + ($livre <= 0 ? array('tom' => 'perigo') : array()),
                (float) ($p['D009_Quantidade_OC'] ?? 0) > 0 ? array('rotulo' => 'Em compra', 'valor' => self::quantidade($p['D009_Quantidade_OC'])) : null,
                self::linha('Última entrada', Titulos::data($texto('D009_Data_Ultima_Entrada'))),
                self::linha('Última venda', Titulos::data($texto('D009_Data_Ultima_Venda'))),
            )))),
        );
        $d009 = $texto('D009_Id');
        $vendas = ctype_digit($d009) ? $contexto->banco->consultar(
            'SELECT T005_Id, T005_Data_Emissao, D024_Nome_Fantasia, T006_Quantidade, T006_Valor_Preco_Unitario, T006_Valor_Total_Preco FROM T006'
            . ' JOIN T005 ON T005_Id = T006_T005_Id LEFT JOIN D024 ON D024_Id = T005_D024_Id'
            . ' WHERE T006_D009_Id = ' . $d009 . ' AND T005_C004_Id = ' . $contexto->empresa . " AND IFNULL(T005_Flag_Status, '') <> '8'"
            . ' ORDER BY T005_Id DESC LIMIT ' . self::LINHAS
        ) : array();
        return array(
            'secoes' => $secoes,
            'tabelas' => array(array(
                'id' => 'vendas',
                'titulo' => 'Últimas vendas',
                'colunas' => array(
                    array('rotulo' => 'Pedido', 'numero' => true),
                    array('rotulo' => 'Emissão'),
                    array('rotulo' => 'Cliente'),
                    array('rotulo' => 'Qtde', 'numero' => true),
                    array('rotulo' => 'Unitário', 'numero' => true),
                    array('rotulo' => 'Total', 'numero' => true),
                ),
                'linhas' => array_map(static fn (array $l): array => array(
                    (string) ($l['T005_Id'] ?? ''),
                    Titulos::data((string) ($l['T005_Data_Emissao'] ?? '')),
                    trim((string) ($l['D024_Nome_Fantasia'] ?? '')),
                    self::quantidade($l['T006_Quantidade'] ?? 0),
                    Titulos::valor($l['T006_Valor_Preco_Unitario'] ?? 0),
                    Titulos::valor($l['T006_Valor_Total_Preco'] ?? 0),
                ), is_array($vendas) ? $vendas : array()),
            )),
        );
    }

    private static function quantidade(mixed $valor): string
    {
        $n = (float) $valor;
        return number_format($n, fmod($n, 1.0) === 0.0 ? 0 : 3, ',', '.');
    }

    /** @return array{rotulo: string, valor: string}|null */
    private static function linha(string $rotulo, string $valor): ?array
    {
        return trim($valor) === '' ? null : array('rotulo' => $rotulo, 'valor' => trim($valor));
    }
}
