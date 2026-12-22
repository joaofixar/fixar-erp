<?php

namespace Fx\Prog\Rel\Relatorios;

use Fx\Framework\Tela\Base;

/**
 * Gerencial > Relatórios (prog/rel/menu/menu.php, C029 227). A primeira aba é o catálogo por assunto,
 * com o critério de cada relatório; as outras abrem a tela de cada um e somem sem a C029 dela.
 */
final class Tela extends Base
{
    private const VENDA = 'Notas não canceladas de CFOP de venda, sem devolução, que geram contas a receber';
    private const COMPRA = 'Notas não canceladas de CFOP de compra, sem devolução, que geram contas a pagar';

    /** Tela em rel/ => assunto, nome e o que conta, na ordem dos assuntos do legado. */
    public const CATALOGO = array(
        'faturamento' => array('Vendas', 'Faturamento', 'Notas não canceladas de CFOP de venda, sem devolução, pela emissão. Conta também a venda que não gera contas a receber: pode não fechar com os analíticos'),
        'resumovendedor' => array('Vendas', 'Resumo do vendedor', 'Notas não canceladas de CFOP de venda da empresa atual, pelo valor dos produtos, contra a cota. As devoluções têm coluna própria'),
        'prazomedio' => array('Vendas', 'Prazo médio', self::VENDA . ', de todas as empresas. Dias da emissão até o recebimento ou o vencimento, ponderados pelo valor do título'),
        'analiticovendas' => array('Vendas', 'Analítico de vendas', self::VENDA . ', de todas as empresas. Por cliente soma a nota; por produto, o item'),
        'analiticocompras' => array('Compras', 'Analítico de compras', self::COMPRA . ', de todas as empresas. Por fornecedor soma a nota; por produto, o custo final do item'),
        'inventario' => array('Estoque', 'Inventário', 'Saldo da empresa atual no fim da data base. Os custos tabela, manual e preenchido são os de hoje, mesmo em data passada'),
        'movimentacao' => array('Estoque', 'Movimentação sintética', 'Saldo, entradas e saídas por empresa. O saldo negativo não conta, e o balanço não é entrada nem saída'),
        'dre' => array('Financeiro', 'DRE', 'Lançamentos de caixas e bancos não excluídos, pela data do lançamento e pelo grupo DRE da conta. Conta sem grupo fica fora'),
        'fluxocaixa' => array('Financeiro', 'Fluxo de Caixa', 'Títulos em aberto pelo vencimento, pedidos em romaneio, projeções e lançamentos feitos. Cancelado e excluído não contam'),
        'balancete' => array('Financeiro', 'Balancete', 'Realizado pelos lançamentos não excluídos; em aberto pelos títulos não cancelados. Só aparece a conta com movimento'),
        'inadimplencia' => array('Financeiro', 'Inadimplência', 'Títulos a receber não cancelados da empresa atual, pelo mês de emissão da nota. Atrasado é o vencido antes de hoje'),
    );

    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Gerencial > Relatórios [227].
        return 227;
    }

    public function nome(): string
    {
        return 'Catálogo';
    }

    public function titulo(): string
    {
        return 'Relatórios';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function abasDaLista(): array
    {
        $abas = array();
        foreach (self::CATALOGO as $tela => [, $rotulo]) {
            $abas[$tela] = array('rotulo' => $rotulo, 'tela' => 'rel/' . $tela);
        }
        return $abas;
    }
}
