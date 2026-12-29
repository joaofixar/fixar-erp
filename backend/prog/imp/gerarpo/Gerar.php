<?php

namespace Fx\Prog\Imp\Gerarpo;

use Fx\Dominio\Comex\Compra;
use Fx\Dominio\Comex\Geracao;
use Fx\Dominio\Comex\SaldoDaQuotation;
use Fx\Framework\Contexto;
use Fx\Prog\Imp\Didespesas\Formulario as DaDespesa;
use Fx\Prog\Imp\Gerardi\Gerar as DaDi;
use Fx\Prog\Imp\Po\Regras as DaPo;
use Fx\Prog\Imp\Po\Status;
use Fx\Prog\Imp\Quotation\Duplicar;

/**
 * A PO nova com os itens marcados (IMP004::gerarPO, IMP004.php:1911-2262), pendente. O cabeçalho, as despesas e o pacote
 * são os da Quotation mais antiga; a observação, a padrão da PO.
 *
 * Diferenças: recusa moedas diferentes, que a PO não guarda por item; leva os termos de embarque e pagamento, que a PO
 * imprime; não copia a data de estoque nem a do custo. Dos itens vêm as entradas do cálculo, sem os impostos e o custo
 * da Quotation: são da quantidade inteira dela, e o Calcular da PO os faz.
 */
final class Gerar extends Geracao
{
    public const FALHA = 'Não foi possível gerar a PO.';
    public const SEM_FORNECEDOR = 'A Quotation está sem fornecedor.';
    public const FORNECEDORES = 'Os itens são de fornecedores diferentes. Gere uma PO para cada fornecedor.';
    public const MOEDAS = 'Os itens são de Quotations em moedas diferentes. Gere uma PO para cada moeda.';
    public const SEM_PEDIDO = 'vem de um orçamento sem pedido. Gere o pedido antes da PO.';

    protected const ORIGEM = Compra::Quotation;
    protected const DESTINO = 'PO';
    protected const TABELA = 'T295';
    protected const PEDIDA = 'T294_Quantidade_PO';
    protected const PERMISSAO = 261;
    protected const ROTA = '/fx/imp/po/';
    protected const COLUNAS = ', (SELECT COUNT(*) FROM T299 WHERE T299_T293_Id = T293_Id) AS Despesas,'
        . ' (IFNULL(T294_T004_Id, 0) > 0 AND NOT EXISTS (SELECT 1 FROM T006 WHERE T006_T004_Id = T294_T004_Id)) AS SemPedido';

    public static function executar(Contexto $contexto, array $itens, bool $confirmado): array
    {
        $resposta = parent::executar($contexto, $itens, $confirmado);
        if ($resposta['ok']) {
            SaldoDaQuotation::auditar($contexto, implode(', ', array_map('intval', $itens)), 'gerar PO');
        }
        return $resposta;
    }

    protected static function recusaDaOrigem(array $linha): ?string
    {
        return (int) $linha['SemPedido'] > 0 ? 'o item ' . $linha['T294_Codigo_Produto'] . ' ' . self::SEM_PEDIDO : null;
    }

    protected static function aviso(array $linhas, array $origens): string
    {
        // Como no Hardness, a despesa vai inteira também na PO parcial.
        return match (true) {
            count($origens) > 1 => ' O cabeçalho e as despesas da PO vêm da ' . $origens[0] . '.',
            (int) $linhas[0]['Despesas'] > 0 => ' As despesas da ' . $origens[0] . ' vão inteiras: se a PO for parcial, acerte antes de calcular.',
            default => '',
        };
    }

    protected static function gravar(Contexto $contexto, array $linhas): ?string
    {
        $banco = $contexto->banco;
        $quotation = (string) $linhas[0]['T293_Id'];
        $cabecalho = array_merge(DaDi::DO_CABECALHO, Duplicar::TERMOS, array('D190_Id'));
        $po = $banco?->executar('INSERT INTO T295 (T295_Data_Emissao, ' . self::colunas('T295', $cabecalho) . ') SELECT CURDATE(), ' . self::colunas('T293', $cabecalho) . ' FROM T293 WHERE T293_Id = ?', array($quotation));
        if ($banco === null || !is_string($po) || (int) $po <= 0) {
            return null;
        }
        $itens = implode(', ', array_map('intval', array_column($linhas, 'T294_Id')));
        // O vínculo com a OC fica na Quotation, como no Hardness.
        $doItem = array_merge(array_diff(DaDi::DO_ITEM, array('T225_Id')), array('Descricao_Produto', 'Quantidade_Container'));
        $daDespesa = array_merge(array('D190_Id', 'D191_Id', 'Aliquota', 'Flag_Tipo', 'Valor', 'Formula', 'Data', 'Ordem', 'Cotacao_ME', 'Flag_Tipo_Rateio', 'Flag_ME'), array_map(static fn (string $c): string => 'Flag_Soma_' . $c, array_keys(DaDespesa::SOMAS)));
        $vai = 'IF(T294_Quantidade_PO > 0, T294_Quantidade_PO, T294_Quantidade_Saldo)';
        $passos = array(
            ...(new DaPo())->depoisDeIncluir($contexto, $po),
            'INSERT INTO T300 (T300_T295_Id, ' . self::colunas('T300', $daDespesa) . ') SELECT ' . (int) $po . ', ' . self::colunas('T299', $daDespesa) . ' FROM T299 WHERE T299_T293_Id = ' . (int) $quotation . ' ORDER BY T299_Ordem, T299_Id',
            'INSERT INTO T296 (T296_T295_Id, T296_T294_Id, T296_Quantidade, T296_Quantidade_Saldo, T296_Valor_Total_Custo, T296_Peso_Kg_Liquido_Total, T296_Peso_Lb_Liquido_Total, ' . self::colunas('T296', $doItem) . ') SELECT ' . (int) $po . ', T294_Id, '
                . $vai . ', ' . $vai . ', T294_Valor_Custo_Unitario * ' . $vai . ', T294_Peso_Kg_Liquido_Unitario * ' . $vai . ', T294_Peso_Lb_Liquido_Unitario * ' . $vai . ', ' . self::colunas('T294', $doItem) . ' FROM T294 WHERE T294_Id IN (' . $itens . ') ORDER BY T294_T293_Id, T294_Id',
            Status::totalizar($po),
            ...SaldoDaQuotation::refazer($itens),
            'UPDATE T294 SET T294_Quantidade_PO = 0 WHERE T294_Id IN (' . $itens . ')',
        );
        foreach ($passos as $passo) {
            if ($banco->executar($passo) === false) {
                return null;
            }
        }
        return $po;
    }
}
