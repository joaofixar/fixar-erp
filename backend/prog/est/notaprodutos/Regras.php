<?php

namespace Fx\Prog\Est\Notaprodutos;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;
use Fx\Prog\Est\Notasrecebidas\Nota;

/**
 * O item: a carga do produto (form_func-ajax.php:38), a inclusão (EST004.php:128) e a trava da
 * configuracoes/T014.php. Excluir apaga o histórico e a extensão (EST004.php:17).
 *
 * shortcut: o reprocesso do produto (CAD002::D001_reprocessa_historico, modo 10) não é o Historico
 * de venda; entra com a finalização do estoque.
 */
final class Regras extends Base
{
    public const QUANTIDADE = 'Informe a quantidade.';

    public function pertence(Contexto $contexto, string $id): bool
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return false;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT T014_Id FROM T014 JOIN T013 ON T013_Id = T014_T013_Id WHERE T014_Id = ' . $id . ' AND T013_C004_Id = ' . $contexto->empresa
        );
        return is_array($linhas) && $linhas !== array();
    }

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        if (!$contexto->pode(189)) {
            return Nota::SEM_PERMISSAO;
        }
        $id = (string) $pedido->acaoId;
        $nota = $id === '' ? (string) ($pedido->campos['T014_T013_Id'] ?? '') : self::nota($contexto, $id);
        return self::trava($contexto, $nota);
    }

    public function recusaExcluir(Contexto $contexto, string $id): ?string
    {
        if (!$contexto->pode(189)) {
            return Nota::SEM_PERMISSAO;
        }
        return self::trava($contexto, self::nota($contexto, $id));
    }

    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $quantidade = str_replace(',', '.', (string) ($pedido->campos['T014_Quantidade'] ?? ''));
        return (float) $quantidade <= 0 ? array('T014_Quantidade' => self::QUANTIDADE) : array();
    }

    /** Unidade, código do fornecedor e NCM, mais o que incluirProdutoNota copia do produto e da nota. */
    public function calcular(Contexto $contexto, array $valores, string $campo): array
    {
        if ($campo !== 'T014_D009_Id' || $contexto->banco === null) {
            return array();
        }
        $produto = (int) ($valores['T014_D009_Id'] ?? 0);
        if ($produto <= 0) {
            return array();
        }
        $linhas = $contexto->banco->consultar(
            'SELECT D001_Codigo_Produto, D049_Codigo_Produto_Fornecedor, D001_Descricao_Produto, D037_Id,'
            . ' D005_Classificacao_Fiscal, D049_Origem_Mercadoria, D149_Aliquota_IPI'
            . ' FROM D009 LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id'
            . ' LEFT JOIN D037 ON D037_Id = D001_D037_Id LEFT JOIN D005 ON D005_Id = D009_D005_Id(D009_Id)'
            . ' LEFT JOIN D149 ON D149_D005_Id = D005_Id AND D149_C004_Id = ' . $contexto->empresa
            . ' WHERE D009_Id = ' . $produto
        );
        $p = is_array($linhas) ? ($linhas[0] ?? array()) : array();
        if ($p === array()) {
            return array();
        }
        $notaId = (int) ($valores['T014_T013_Id'] ?? 0);
        $nota = $notaId > 0 ? $contexto->banco->consultar('SELECT T013_D006_Id, T013_Aliquota_ICMS FROM T013 WHERE T013_Id = ' . $notaId) : array();
        $cab = is_array($nota) ? ($nota[0] ?? array()) : array();
        return array('valores' => array(
            'T014_Codigo_Produto' => (string) ($p['D001_Codigo_Produto'] ?? ''),
            'T014_Codigo_Produto_Fornecedor' => (string) ($p['D049_Codigo_Produto_Fornecedor'] ?? ''),
            'T014_Descricao_Produto' => (string) ($p['D001_Descricao_Produto'] ?? ''),
            'T014_D037_Id' => (string) ($p['D037_Id'] ?? ''),
            'T014_Classificacao_Fiscal' => (string) ($p['D005_Classificacao_Fiscal'] ?? ''),
            'T014_Flag_Origem_Produto' => (string) ($p['D049_Origem_Mercadoria'] ?? ''),
            'T014_Aliquota_IPI' => (string) ($p['D149_Aliquota_IPI'] ?? ''),
            'T014_D006_Id' => (string) ($cab['T013_D006_Id'] ?? ''),
            'T014_Aliquota_ICMS' => (string) ($cab['T013_Aliquota_ICMS'] ?? ''),
        ));
    }

    /** A cópia do produto (EST004.php:181) e a totalização do insertAfter (T014.php:30-37). */
    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        $nota = self::nota($contexto, $id);
        return array(
            'UPDATE T014 JOIN T013 ON T013_Id = T014_T013_Id'
            . ' LEFT JOIN D009 ON D009_Id = T014_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id'
            . ' LEFT JOIN D001 ON D001_Id = D049_D001_Id LEFT JOIN D037 ON D037_Id = D001_D037_Id'
            . ' LEFT JOIN D005 ON D005_Id = D009_D005_Id(D009_Id)'
            . ' LEFT JOIN D149 ON D149_D005_Id = D005_Id AND D149_C004_Id = T013_C004_Id'
            . ' SET T014_C004_Id = T013_C004_Id, T014_D037_Id = D037_Id, T014_Codigo_Produto = D001_Codigo_Produto,'
            . ' T014_Codigo_Produto_Fornecedor = D049_Codigo_Produto_Fornecedor, T014_Descricao_Produto = D001_Descricao_Produto,'
            . ' T014_Classificacao_Fiscal = D005_Classificacao_Fiscal, T014_Flag_Origem_Produto = D049_Origem_Mercadoria,'
            . ' T014_Aliquota_IPI = D149_Aliquota_IPI, T014_Aliquota_ICMS = T013_Aliquota_ICMS,'
            . ' T014_D006_Id = IF(T014_D006_Id > 0, T014_D006_Id, T013_D006_Id) WHERE T014_Id = ' . $id,
            "CALL T014_Gravar_Totalizacao('" . $id . "')",
            'UPDATE T013 JOIN T014 ON T014_T013_Id = T013_Id SET T013_D006_Id = T014_D006_Id'
            . ' WHERE T014_Id = ' . $id . ' AND (T013_D006_Id IS NULL OR T013_D006_Id <= 0)',
            "CALL T013_Gravar_Totalizacao('" . ($nota === '' ? '0' : $nota) . "')",
        );
    }

    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        $nota = self::nota($contexto, $id);
        return array(
            "CALL T014_Gravar_Totalizacao('" . $id . "')",
            "CALL T013_Gravar_Totalizacao('" . ($nota === '' ? '0' : $nota) . "')",
        );
    }

    /** excluirProduto (EST004.php:40-46): o histórico e a extensão, antes do item. */
    public function antesDeExcluir(Contexto $contexto, string $id, array $registro): array
    {
        return array(
            'DELETE FROM T001 WHERE T001_T014_Id = ' . $id,
            'DELETE FROM T014A WHERE T014A_T014_Id = ' . $id,
        );
    }

    public function depoisDeExcluir(Contexto $contexto, string $id, array $registro): array
    {
        $nota = (int) ($registro['T014_T013_Id'] ?? 0);
        return $nota > 0 ? array("CALL T013_Gravar_Totalizacao('" . $nota . "')") : array();
    }

    private static function nota(Contexto $contexto, string $id): string
    {
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar('SELECT T014_T013_Id FROM T014 WHERE T014_Id = ' . $id) : null;
        return is_array($linhas) ? (string) ($linhas[0]['T014_T013_Id'] ?? '') : '';
    }

    private static function trava(Contexto $contexto, string $nota): ?string
    {
        if (!ctype_digit($nota) || $nota === '') {
            return null;
        }
        $linha = Nota::daEmpresa($contexto, $nota);
        return $linha === null ? null : Nota::travada($linha);
    }
}
