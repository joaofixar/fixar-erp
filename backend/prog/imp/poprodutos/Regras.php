<?php

namespace Fx\Prog\Imp\Poprodutos;

use Fx\Dominio\Comex\ProdutoDaImportacao;
use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;
use Fx\Prog\Imp\Di\Regras as DaDi;
use Fx\Prog\Imp\Po\Regras as DaPo;

/**
 * O item da PO: a carga do produto (atualizarCamposProdutos, form_func-ajax.php:16-66), a trava do repetido
 * (form.php:776-792) e os gatilhos da configuracoes/T296.php. O item que já virou D.I. não se exclui
 * (Servico\Exclusao, pela T055_T296_Id).
 *
 * Do T296_Gravar_Totalizacao, gravar faz só os totais de custo e peso; impostos e custo final são do ticket 14.
 */
final class Regras extends Base
{
    public const REPETIDO = 'Já existe um item com este código nesta PO. Selecione outro.';
    public const OUTRA_PO = 'O item é de outra Purchase Order.';
    public const FALHA = 'Não foi possível ler os itens da PO.';

    /** O produto do item antes da alteração, lido em erros(). */
    private int $produtoAnterior = 0;

    public function pertence(Contexto $contexto, string $id): bool
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return false;
        }
        $linhas = $contexto->banco->consultar('SELECT T296_Id FROM T296 JOIN T295 ON T295_Id = T296_T295_Id WHERE T296_Id = ? AND T295_C004_Id = ?', array($id, $contexto->empresa));
        return is_array($linhas) && $linhas !== array();
    }

    /** Pela rota própria do item, a PO vem do navegador. O item não troca de PO: a antiga ficaria com o total velho. */
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        $po = $pedido->campos['T296_T295_Id'] ?? null;
        if ($po === null && (string) $pedido->acaoId !== '') {
            return null;
        }
        if (!(new DaPo())->pertence($contexto, (string) $po)) {
            return DaPo::SEM_PO;
        }
        $dela = (string) $pedido->acaoId === '' ? true
            : $contexto->banco?->consultar('SELECT T296_Id FROM T296 WHERE T296_Id = ? AND T296_T295_Id = ?', array($pedido->acaoId, $po));
        return $dela === true || (is_array($dela) && $dela !== array()) ? null : self::OUTRA_PO;
    }

    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $id = (string) $pedido->acaoId;
        if ($id !== '') {
            $linhas = $contexto->banco?->consultar('SELECT T296_D009_Id FROM T296 WHERE T296_Id = ?', array($id));
            if (!is_array($linhas)) {
                return array('T296_D009_Id' => self::FALHA);
            }
            $this->produtoAnterior = (int) ($linhas[0]['T296_D009_Id'] ?? 0);
            return array();
        }
        if ($contexto->configuracao('permitirProdutosDuplicadosImportacao') !== 'N') {
            return array();
        }
        // Pelo código: o mesmo produto em outra marca também repete.
        $iguais = $contexto->banco?->consultar(
            'SELECT T296_Id FROM T296 WHERE T296_T295_Id = ? AND T296_Codigo_Produto = (SELECT D001_Codigo_Produto FROM D009 JOIN D049 ON D049_Id = D009_D049_Id JOIN D001 ON D001_Id = D049_D001_Id WHERE D009_Id = ?) LIMIT 1',
            array((string) ($pedido->campos['T296_T295_Id'] ?? ''), (string) ($pedido->campos['T296_D009_Id'] ?? ''))
        );
        return $iguais === array() ? array() : array('T296_D009_Id' => self::REPETIDO);
    }

    /** Na gravação, só o código: é do cadastro, não do navegador. */
    public function calcular(Contexto $contexto, array $valores, string $campo): array
    {
        $p = in_array($campo, array('', 'T296_D009_Id'), true) ? ProdutoDaImportacao::cadastro($contexto, (string) ($valores['T296_D009_Id'] ?? '')) : null;
        if ($p === null) {
            return array();
        }
        $codigo = array('T296_Codigo_Produto' => (string) $p['D001_Codigo_Produto']);
        if ($campo === '') {
            return array('valores' => $codigo);
        }
        $po = (string) ($valores['T296_T295_Id'] ?? '');
        $linhas = $contexto->banco?->consultar(
            "SELECT 'fx_po_codigo' AS fx_origem, D083_Codigo_Produto_Fornecedor FROM D083 JOIN T295 ON T295_D024_Id = D083_D024_Id WHERE T295_Id = ? AND T295_C004_Id = ? AND D083_D001_Id = ? LIMIT 1",
            array($po, $contexto->empresa, (string) $p['D001_Id'])
        );
        return array('valores' => $codigo + array(
            // form_func-js.php:16: na PO, a descrição é a em inglês. As colunas são menores que as do cadastro.
            'T296_Descricao_Produto' => mb_substr((string) $p['D001_Descricao_Ingles'], 0, 120),
            'T296_Codigo_Produto_Fornecedor' => mb_substr((string) (is_array($linhas) ? ($linhas[0]['D083_Codigo_Produto_Fornecedor'] ?? '') : ''), 0, 20),
        ) + ProdutoDaImportacao::campos($contexto, $p, 'T296', 'T295', $po));
    }

    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return self::refazer($id);
    }

    /** O gatilho do banco refaz a OC só do produto novo (T296_trigger_apos_alteracao.sql:3). */
    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        return array_merge(
            self::refazer($id),
            self::codigoDoFornecedor($id),
            $this->produtoAnterior > 0 ? array(DaDi::refazerOc((string) $this->produtoAnterior)) : array(),
        );
    }

    /** O item volta ao saldo da Quotation, e ela com saldo volta ao status 4 (excluirItensMarcados, form_func-ajax.php:328-357). */
    public function antesDeExcluir(Contexto $contexto, string $id, array $registro): array
    {
        $quotation = (int) ($registro['T296_T294_Id'] ?? 0);
        if ($quotation <= 0) {
            return array();
        }
        $dela = ' WHERE T293_Id = (SELECT T294_T293_Id FROM T294 WHERE T294_Id = ' . $quotation . ')';
        return array(
            "CALL T296_Gravar_Saldo_Disponivel('" . $id . "', 'D')",
            "UPDATE T293 SET T293_Flag_Status = IF((SELECT SUM(T294_Quantidade_Saldo) FROM T294 WHERE T294_T293_Id = T293_Id AND T294_Flag_Finalizar_Compra != 'S') > 0, '4', '5')" . $dela,
            'UPDATE T293 SET T293_Nome_Status = T293_Status_Pedido(T293_Flag_Status, T293_Id)' . $dela,
        );
    }

    public function depoisDeExcluir(Contexto $contexto, string $id, array $registro): array
    {
        $produto = (int) ($registro['T296_D009_Id'] ?? 0);
        return array_merge(self::daPo((string) (int) ($registro['T296_T295_Id'] ?? 0)), $produto > 0 ? array(DaDi::refazerOc((string) $produto)) : array());
    }

    /** @return list<string> os totais e o saldo do item, e depois os da PO */
    private static function refazer(string $id): array
    {
        return array_merge(
            array(
                // T296_Gravar_Totalizacao.sql:55 e 73.
                'UPDATE T296 JOIN T295 ON T295_Id = T296_T295_Id SET T296_C004_Id = T295_C004_Id, T296_Valor_Total_Custo = T296_Valor_Custo_Unitario * T296_Quantidade,'
                . ' T296_Peso_Kg_Liquido_Total = T296_Peso_Kg_Liquido_Unitario * T296_Quantidade WHERE T296_Id = ' . $id,
                "CALL T296_Gravar_Saldo_Disponivel('" . $id . "', 'U')",
            ),
            self::daPo('(SELECT T296_T295_Id FROM T296 WHERE T296_Id = ' . $id . ')'),
        );
    }

    /**
     * O total da PO (T295_Gravar_Totalizacao.sql), que a aprovação confere, e o status da que já foi aprovada: com o saldo
     * todo recebido ou encerrado, finaliza (alteraStatusPO, IMP005.php:3176-3208; no Hardness, só na próxima D.I.).
     * Desfazer o encerramento devolve o status de antes, se o total ainda é o aprovado: a finalizada não reabre com
     * valor que ninguém aprovou. O status decide se a PO conta como OC, por isso ela é refeita no fim.
     *
     * @return list<string>
     */
    private static function daPo(string $po): array
    {
        $dela = ' WHERE T295_Id = ' . $po;
        return array(
            'UPDATE T295 SET T295_Valor_Total = (SELECT IFNULL(SUM(T296_Valor_Total_Custo), 0) FROM T296 WHERE T296_T295_Id = T295_Id),'
            . ' T295_Valor_VMLE = (SELECT IFNULL(SUM(T296_Valor_Total_Custo), 0) FROM T296 WHERE T296_T295_Id = T295_Id)' . $dela,
            "UPDATE T295 SET T295_Flag_Status = IF((SELECT SUM(T296_Quantidade_Saldo) FROM T296 WHERE T296_T295_Id = T295_Id AND T296_Flag_Finalizar_Compra != 'S') > 0,"
            . ' IF(T295_Flag_Status = 5 AND T295_Valor_Total = T295_Liberou_Alcada_Valor_Total, IF(EXISTS (SELECT 1 FROM T055 JOIN T296 ON T296_Id = T055_T296_Id WHERE T296_T295_Id = T295_Id), 4, 3), T295_Flag_Status), 5)'
            . $dela . ' AND T295_Flag_Status IN (3, 4, 5) AND EXISTS (SELECT 1 FROM T296 WHERE T296_T295_Id = T295_Id)',
            // Em outro UPDATE: no mesmo, o MariaDB calcula o nome com o status antigo.
            'UPDATE T295 SET T295_Nome_Status = T295_Status_Pedido(T295_Flag_Status, T295_Id)' . $dela . ' AND T295_Flag_Status IN (3, 4, 5)',
            DaDi::refazerOc('SELECT T296_D009_Id FROM T296 WHERE T296_T295_Id = ' . $po),
        );
    }

    /**
     * O código do produto no fornecedor da PO vai para o cadastro (definirCodigoFornecedor, CAD002.php:5288-5378).
     *
     * @return list<string>
     */
    private static function codigoDoFornecedor(string $id): array
    {
        $doItem = " FROM T296 JOIN T295 ON T295_Id = T296_T295_Id JOIN D009 ON D009_Id = T296_D009_Id JOIN D049 ON D049_Id = D009_D049_Id WHERE T296_Id = " . $id . " AND T295_D024_Id > 0 AND IFNULL(T296_Codigo_Produto_Fornecedor, '') != ''";
        return array(
            'UPDATE D083 JOIN (SELECT D049_D001_Id AS produto, T295_D024_Id AS fornecedor, T296_Codigo_Produto_Fornecedor AS codigo' . $doItem . ') AS item'
            . " ON D083_D001_Id = item.produto AND D083_D024_Id = item.fornecedor SET D083_Codigo_Produto_Fornecedor = item.codigo, D083_Flag_Fornecedor = 'S'",
            'INSERT INTO D083 (D083_D049_Id, D083_D001_Id, D083_D024_Id, D083_Data_Cadastro, D083_Flag_Cliente, D083_Flag_Fornecedor, D083_Codigo_Produto_Fornecedor, D083_Codigo_Barras)'
            . " SELECT D049_Id, D049_D001_Id, T295_D024_Id, CURDATE(), 'N', 'S', T296_Codigo_Produto_Fornecedor, ''" . $doItem
            . ' AND NOT EXISTS (SELECT 1 FROM D083 WHERE D083_D001_Id = D049_D001_Id AND D083_D024_Id = T295_D024_Id)',
        );
    }
}
