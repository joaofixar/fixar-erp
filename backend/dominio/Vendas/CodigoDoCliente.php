<?php

declare(strict_types=1);

namespace Fx\Dominio\Vendas;

use Fx\Framework\Banco\Conexao;

/**
 * O código que o cliente usa para o nosso produto (o "Código cliente" do item no ven001/ven002).
 * O Hardness guarda no item (T004/T006_Codigo_Substituto, copiado para a T008 na nota) e lembra por
 * cliente e produto na D083, a mesma tabela dos códigos do fornecedor, com D083_Flag_Cliente = 'S'
 * (CAD002::definirCodigoFornecedor, CAD002.php:5288; VEN001.php:4626). O item novo já nasce com o
 * código lembrado (ven001/form_func-ajax.php:44-68, que também procura nas filiais da mesma matriz).
 * Sai no PDF (embaixo da descrição) e na NF-e, no texto adicional do produto (infAdProd).
 */
final class CodigoDoCliente
{
    // A T006 e a T008 têm 18 (a T004 tem 25): o Gerar Pedido e a nota copiam o item inteiro, e o
    // banco estrito recusa o texto maior que a coluna.
    public const LARGURA = 18;

    /** O código lembrado do cliente para o produto do D009, ou vazio. */
    public static function lembrado(Conexao $banco, string $cliente, string $d009): string
    {
        if ((int) $cliente <= 0 || (int) $d009 <= 0) {
            return '';
        }
        $doProduto = 'SELECT D049_D001_Id FROM D009 INNER JOIN D049 ON D049_Id = D009_D049_Id WHERE D009_Id = ?';
        $linhas = $banco->consultar(
            'SELECT D083_Codigo_Produto_Fornecedor AS codigo FROM D083 WHERE D083_D001_Id = (' . $doProduto . ')'
            . " AND D083_D024_Id = ? AND IFNULL(D083_Codigo_Produto_Fornecedor, '') != '' LIMIT 1",
            array($d009, $cliente)
        );
        if (is_array($linhas) && isset($linhas[0])) {
            return self::cabido((string) $linhas[0]['codigo']);
        }
        // Sem código para o próprio cliente, vale o de outra filial da mesma matriz.
        $linhas = $banco->consultar(
            'SELECT D083_Codigo_Produto_Fornecedor AS codigo FROM D083 WHERE D083_D001_Id = (' . $doProduto . ')'
            . ' AND D083_D024_Id IN (SELECT m.D024_Id FROM D024 m INNER JOIN D024 c ON c.D024_Cnpj_Matriz = m.D024_Cnpj_Matriz'
            . " WHERE c.D024_Id = ? AND IFNULL(c.D024_Cnpj_Matriz, '') != '')"
            . " AND IFNULL(D083_Codigo_Produto_Fornecedor, '') != '' LIMIT 1",
            array($d009, $cliente)
        );
        return is_array($linhas) && isset($linhas[0]) ? self::cabido((string) $linhas[0]['codigo']) : '';
    }

    /**
     * Grava o código no item do documento e, se não for vazio, lembra para o cliente e o produto.
     * null = gravou; a string é o motivo.
     */
    public static function gravar(Conexao $banco, string $tipo, string $documento, string $item, string $codigo): ?string
    {
        $pedido = $tipo === 'pedido';
        $d = $pedido ? 'T005' : 'T003';
        $i = $pedido ? 'T006' : 'T004';
        $linhas = $banco->consultar(
            'SELECT ' . $d . '_D024_Id AS cliente, D049_Id AS d049, D049_D001_Id AS produto FROM ' . $i
            . ' INNER JOIN ' . $d . ' ON ' . $d . '_Id = ' . $i . '_' . $d . '_Id'
            . ' LEFT JOIN D009 ON D009_Id = ' . $i . '_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id'
            . ' WHERE ' . $i . '_Id = ? AND ' . $i . '_' . $d . '_Id = ?',
            array($item, $documento)
        );
        if (!is_array($linhas)) {
            return 'Não foi possível ler o item.';
        }
        if (!isset($linhas[0])) {
            return 'Item não encontrado.';
        }
        $linha = $linhas[0];
        $codigo = self::cabido($codigo);
        $falhou = static function () use ($banco): string {
            error_log('[fx crm] o banco recusou o código do cliente: ' . $banco->erro());
            return 'Não foi possível gravar na base local.';
        };
        if ($banco->executar('UPDATE ' . $i . ' SET ' . $i . '_Codigo_Substituto = ? WHERE ' . $i . '_Id = ?', array($codigo === '' ? null : $codigo, $item)) === false) {
            return $falhou();
        }
        $cliente = (int) ($linha['cliente'] ?? 0);
        $produto = (int) ($linha['produto'] ?? 0);
        if ($codigo === '' || $cliente <= 0 || $produto <= 0) {
            return null;
        }
        $existe = $banco->consultar('SELECT D083_Id FROM D083 WHERE D083_D001_Id = ? AND D083_D024_Id = ? LIMIT 1', array($produto, $cliente));
        if (!is_array($existe)) {
            return $falhou();
        }
        $feito = isset($existe[0])
            ? $banco->executar("UPDATE D083 SET D083_Codigo_Produto_Fornecedor = ?, D083_Flag_Cliente = 'S' WHERE D083_Id = ?", array($codigo, $existe[0]['D083_Id']))
            : $banco->executar(
                'INSERT INTO D083 (D083_D049_Id, D083_D001_Id, D083_D024_Id, D083_Data_Cadastro, D083_Flag_Cliente, D083_Flag_Fornecedor, D083_Codigo_Produto_Fornecedor, D083_Codigo_Barras)'
                . " VALUES (?, ?, ?, CURDATE(), 'S', 'N', ?, '')",
                array((int) ($linha['d049'] ?? 0), $produto, $cliente, $codigo)
            );
        return $feito === false ? $falhou() : null;
    }

    /** O texto adicional do item da NF-e com o código do cliente na frente do que a CFOP já pôs. */
    public static function textoDaNota(string $codigo, string $adicional): string
    {
        $codigo = self::cabido($codigo);
        $adicional = trim($adicional);
        if ($codigo === '') {
            return $adicional;
        }
        return mb_substr('Cod. cliente: ' . $codigo . ($adicional !== '' ? ' - ' . $adicional : ''), 0, 500);
    }

    /** As tabelas são latin1 e o banco é estrito: o que não cabe no latin1 vira o parecido (ou some). */
    public static function cabido(string $codigo): string
    {
        $latin1 = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $codigo);
        $limpo = $latin1 === false ? $codigo : (string) iconv('ISO-8859-1', 'UTF-8', $latin1);
        return mb_substr(trim($limpo), 0, self::LARGURA);
    }
}
