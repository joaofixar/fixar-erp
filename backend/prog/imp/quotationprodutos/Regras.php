<?php

namespace Fx\Prog\Imp\Quotationprodutos;

use Fx\Dominio\Comex\Compra;
use Fx\Dominio\Comex\SaldoDaQuotation;
use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Validacao;
use Fx\Framework\Pedido;
use Fx\Prog\Imp\Poprodutos\Regras as DaPo;
use Fx\Prog\Imp\Quotationoc\Grade as DaOc;
use Fx\Prog\Imp\Quotationoc\Trazer;

/** O item da Quotation (configuracoes/T294.php). O que já está numa PO não se exclui (Servico\Exclusao, pela T296_T294_Id). */
final class Regras extends DaPo
{
    public const REPETIDO = 'Já existe um item com este código nesta Quotation. Selecione outro.';
    public const OUTRA_PO = 'O item é de outra Quotation.';
    public const FALHA = 'Não foi possível ler os itens da Quotation.';

    protected const COMPRA = Compra::Quotation;

    /** A quantidade do item antes da alteração, lida em erros(). Só do que veio de uma OC. */
    private ?string $quantidadeAnterior = null;

    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $erros = parent::erros($contexto, $pedido);
        if ($erros !== array() || (string) $pedido->acaoId === '') {
            return $erros;
        }
        $linhas = $contexto->banco?->consultar("SELECT 'fx_item_da_oc' AS fx_origem, T294_Quantidade, " . DaOc::DISPONIVEL . ' AS Disponivel FROM T294 JOIN T225 ON T225_Id = T294_T225_Id WHERE T294_Id = ?', array((string) $pedido->acaoId));
        if (!is_array($linhas)) {
            return array('T294_Quantidade' => self::FALHA);
        }
        if ($linhas === array()) {
            return array();
        }
        $this->quantidadeAnterior = (string) $linhas[0]['T294_Quantidade'];
        $aMais = (float) (Validacao::convertido('moeda', (string) ($pedido->campos['T294_Quantidade'] ?? ''), 3) ?? '0') - (float) $this->quantidadeAnterior;
        return $aMais > 0 && $aMais > (float) $linhas[0]['Disponivel'] ? array('T294_Quantidade' => ucfirst(Trazer::ACIMA)) : array();
    }

    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        return array_merge(parent::depoisDeAlterar($contexto, $id), $this->quantidadeAnterior === null ? array() : array(
            'UPDATE T225 JOIN T294 ON T294_T225_Id = T225_Id SET T225_Quantidade_Dividido = GREATEST(IFNULL(T225_Quantidade_Dividido, 0) + T294_Quantidade - ' . (float) $this->quantidadeAnterior . ', 0) WHERE T294_Id = ' . (int) $id,
        ));
    }

    public function antesDeExcluir(Contexto $contexto, string $id, array $registro): array
    {
        return array(SaldoDaQuotation::devolverAOc('T294_Id IN (' . (int) $id . ')'));
    }

    /**
     * O total da Quotation (T293_Gravar_Totalizacao.sql) e o status da que já gerou PO.
     *
     * @param string $quotation o id, ou um SELECT de ids
     * @return list<string>
     */
    public static function totalizar(string $quotation): array
    {
        return array(...SaldoDaQuotation::status($quotation), self::total($quotation));
    }

    public static function total(string $quotation): string
    {
        return 'UPDATE T293 SET T293_Valor_VMLE = (SELECT IFNULL(SUM(T294_Valor_Total_Custo), 0) FROM T294 WHERE T294_T293_Id = T293_Id) WHERE T293_Id IN (' . $quotation . ')';
    }

    protected function aposSair(array $registro): array
    {
        return array();
    }

    protected function saldo(string $id): array
    {
        return SaldoDaQuotation::refazer($id);
    }

    protected function doDocumento(string $po): array
    {
        return self::totalizar($po);
    }

    /** Só a PO conta na OC do produto (D009_Quantidade_OC_3.sql). */
    protected static function ordemDeCompra(int $produto): array
    {
        return array();
    }
}
