<?php

namespace Fx\Prog\Imp\Poprodutos;

use Fx\Dominio\Comex\Compra;
use Fx\Dominio\Comex\ProdutoDaImportacao;
use Fx\Dominio\Comex\SaldoDaQuotation;
use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;
use Fx\Prog\Imp\Di\Regras as DaDi;
use Fx\Prog\Imp\Po\Status;

/**
 * O item da PO: a carga do produto (atualizarCamposProdutos, form_func-ajax.php:16-66), a trava do repetido
 * (form.php:776-792) e os gatilhos da configuracoes/T296.php. O item que já virou D.I. não se exclui
 * (Servico\Exclusao, pela T055_T296_Id).
 *
 * Do T296_Gravar_Totalizacao, gravar faz só os totais de custo e peso; impostos e custo final são do Calcular da PO.
 */
class Regras extends Base
{
    protected const COMPRA = Compra::Po;

    public const REPETIDO = 'Já existe um item com este código nesta PO. Selecione outro.';
    public const OUTRA_PO = 'O item é de outra Purchase Order.';
    public const FALHA = 'Não foi possível ler os itens da PO.';

    /** O produto do item antes da alteração, lido em erros(). */
    private int $produtoAnterior = 0;

    public function pertence(Contexto $contexto, string $id): bool
    {
        $n = static::COMPRA->traduzir(...);
        if ($contexto->banco === null || !ctype_digit($id)) {
            return false;
        }
        $linhas = $contexto->banco->consultar($n('SELECT T296_Id FROM T296 JOIN T295 ON T295_Id = T296_T295_Id WHERE T296_Id = ? AND T295_C004_Id = ?'), array($id, $contexto->empresa));
        return is_array($linhas) && $linhas !== array();
    }

    /** Pela rota própria do item, a PO vem do navegador. O item não troca de PO: a antiga ficaria com o total velho. */
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        $n = static::COMPRA->traduzir(...);
        $po = $pedido->campos[$n('T296_T295_Id')] ?? null;
        if ($po === null && (string) $pedido->acaoId !== '') {
            return null;
        }
        if (!static::COMPRA->pertence($contexto, (string) $po)) {
            return static::COMPRA->naoEncontrada();
        }
        $dela = (string) $pedido->acaoId === '' ? true
            : $contexto->banco?->consultar($n('SELECT T296_Id FROM T296 WHERE T296_Id = ? AND T296_T295_Id = ?'), array($pedido->acaoId, $po));
        return $dela === true || (is_array($dela) && $dela !== array()) ? null : static::OUTRA_PO;
    }

    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $n = static::COMPRA->traduzir(...);
        $id = (string) $pedido->acaoId;
        if ($id !== '') {
            $linhas = $contexto->banco?->consultar($n('SELECT T296_D009_Id FROM T296 WHERE T296_Id = ?'), array($id));
            if (!is_array($linhas)) {
                return array($n('T296_D009_Id') => static::FALHA);
            }
            $this->produtoAnterior = (int) ($linhas[0][$n('T296_D009_Id')] ?? 0);
            return array();
        }
        if ($contexto->configuracao('permitirProdutosDuplicadosImportacao') !== 'N') {
            return array();
        }
        // Pelo código: o mesmo produto em outra marca também repete.
        $iguais = $contexto->banco?->consultar(
            $n('SELECT T296_Id FROM T296 WHERE T296_T295_Id = ? AND T296_Codigo_Produto = (SELECT D001_Codigo_Produto FROM D009 JOIN D049 ON D049_Id = D009_D049_Id JOIN D001 ON D001_Id = D049_D001_Id WHERE D009_Id = ?) LIMIT 1'),
            array((string) ($pedido->campos[$n('T296_T295_Id')] ?? ''), (string) ($pedido->campos[$n('T296_D009_Id')] ?? ''))
        );
        return $iguais === array() ? array() : array($n('T296_D009_Id') => static::REPETIDO);
    }

    /** Na gravação, só o código: é do cadastro, não do navegador. */
    public function calcular(Contexto $contexto, array $valores, string $campo): array
    {
        $n = static::COMPRA->traduzir(...);
        $p = in_array($campo, array('', $n('T296_D009_Id')), true) ? ProdutoDaImportacao::cadastro($contexto, (string) ($valores[$n('T296_D009_Id')] ?? '')) : null;
        if ($p === null) {
            return array();
        }
        $codigo = array($n('T296_Codigo_Produto') => (string) $p['D001_Codigo_Produto']);
        if ($campo === '') {
            return array('valores' => $codigo);
        }
        $po = (string) ($valores[$n('T296_T295_Id')] ?? '');
        $linhas = $contexto->banco?->consultar(
            $n("SELECT 'fx_po_codigo' AS fx_origem, D083_Codigo_Produto_Fornecedor FROM D083 JOIN T295 ON T295_D024_Id = D083_D024_Id WHERE T295_Id = ? AND T295_C004_Id = ? AND D083_D001_Id = ? LIMIT 1"),
            array($po, $contexto->empresa, (string) $p['D001_Id'])
        );
        return array('valores' => $codigo + array(
            // form_func-js.php:16: na PO, a descrição é a em inglês. As colunas são menores que as do cadastro.
            $n('T296_Descricao_Produto') => mb_substr((string) $p['D001_Descricao_Ingles'], 0, 120),
            $n('T296_Codigo_Produto_Fornecedor') => mb_substr((string) (is_array($linhas) ? ($linhas[0]['D083_Codigo_Produto_Fornecedor'] ?? '') : ''), 0, 20),
        ) + ProdutoDaImportacao::campos($contexto, $p, $n('T296'), $n('T295'), $po));
    }

    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return $this->refazer($id);
    }

    /** O gatilho do banco refaz a OC só do produto novo (T296_trigger_apos_alteracao.sql:3). */
    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        return array_merge(
            $this->refazer($id),
            self::codigoDoFornecedor($id),
            static::ordemDeCompra($this->produtoAnterior),
        );
    }

    public function depoisDeExcluir(Contexto $contexto, string $id, array $registro): array
    {
        $n = static::COMPRA->traduzir(...);
        return array_merge(
            $this->aposSair($registro),
            $this->doDocumento((string) (int) ($registro[$n('T296_T295_Id')] ?? 0)),
            static::ordemDeCompra((int) ($registro[$n('T296_D009_Id')] ?? 0)),
        );
    }

    /**
     * O item volta ao saldo da Quotation, e ela com saldo volta ao status 4 (excluirItensMarcados, form_func-ajax.php:328-357).
     *
     * @param array<string, mixed> $registro
     * @return list<string>
     */
    protected function aposSair(array $registro): array
    {
        $daQuotation = (int) ($registro['T296_T294_Id'] ?? 0);
        return $daQuotation > 0 ? SaldoDaQuotation::refazer((string) $daQuotation) : array();
    }

    /** @return list<string> os totais e o saldo do item, e depois os do documento */
    private function refazer(string $id): array
    {
        $n = static::COMPRA->traduzir(...);
        return array_merge(
            // T296_Gravar_Totalizacao.sql:55 e 73.
            array($n('UPDATE T296 JOIN T295 ON T295_Id = T296_T295_Id SET T296_C004_Id = T295_C004_Id, T296_Valor_Total_Custo = T296_Valor_Custo_Unitario * T296_Quantidade,'
                . ' T296_Peso_Kg_Liquido_Total = T296_Peso_Kg_Liquido_Unitario * T296_Quantidade WHERE T296_Id = ' . $id)),
            $this->saldo($id),
            $this->doDocumento($n('SELECT T296_T295_Id FROM T296 WHERE T296_Id = ' . $id)),
        );
    }

    /**
     * O saldo do item, e o da Quotation de onde ele veio. A rotina do banco conta a PO cancelada, e a segunda conta acerta.
     *
     * @return list<string>
     */
    protected function saldo(string $id): array
    {
        return array("CALL T296_Gravar_Saldo_Disponivel('" . $id . "', 'U')", ...SaldoDaQuotation::refazer('SELECT T296_T294_Id FROM T296 WHERE T296_Id = ' . $id));
    }

    /**
     * O total da PO (T295_Gravar_Totalizacao.sql), que a aprovação confere, e o status da que já foi aprovada.
     *
     * @param string $po o id, ou um SELECT de ids
     * @return list<string>
     */
    protected function doDocumento(string $po): array
    {
        return array(Status::guardarAprovado($po), Status::totalizar($po), ...Status::refazer($po));
    }

    /** @return list<string> a OC do produto, que conta a PO */
    protected static function ordemDeCompra(int $produto): array
    {
        return $produto > 0 ? array(DaDi::refazerOc((string) $produto)) : array();
    }

    /**
     * O código do produto no fornecedor da PO vai para o cadastro (definirCodigoFornecedor, CAD002.php:5288-5378).
     *
     * @return list<string>
     */
    private static function codigoDoFornecedor(string $id): array
    {
        $n = static::COMPRA->traduzir(...);
        $doItem = $n(" FROM T296 JOIN T295 ON T295_Id = T296_T295_Id JOIN D009 ON D009_Id = T296_D009_Id JOIN D049 ON D049_Id = D009_D049_Id WHERE T296_Id = ") . $id . $n(" AND T295_D024_Id > 0 AND IFNULL(T296_Codigo_Produto_Fornecedor, '') != ''");
        return array(
            $n('UPDATE D083 JOIN (SELECT D049_D001_Id AS produto, T295_D024_Id AS fornecedor, T296_Codigo_Produto_Fornecedor AS codigo') . $doItem . ') AS item'
            . " ON D083_D001_Id = item.produto AND D083_D024_Id = item.fornecedor SET D083_Codigo_Produto_Fornecedor = item.codigo, D083_Flag_Fornecedor = 'S'",
            'INSERT INTO D083 (D083_D049_Id, D083_D001_Id, D083_D024_Id, D083_Data_Cadastro, D083_Flag_Cliente, D083_Flag_Fornecedor, D083_Codigo_Produto_Fornecedor, D083_Codigo_Barras)'
            . $n(" SELECT D049_Id, D049_D001_Id, T295_D024_Id, CURDATE(), 'N', 'S', T296_Codigo_Produto_Fornecedor, ''") . $doItem
            . $n(' AND NOT EXISTS (SELECT 1 FROM D083 WHERE D083_D001_Id = D049_D001_Id AND D083_D024_Id = T295_D024_Id)'),
        );
    }
}
