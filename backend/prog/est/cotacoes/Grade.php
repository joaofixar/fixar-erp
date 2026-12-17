<?php

namespace Fx\Prog\Est\Cotacoes;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * As cotações da T218 (est015GridPrincipalOrcamentos, src/hardness3/prog/est/est015/grid.php:23-366),
 * as canceladas por motivo (est015GridPrincipalOrcamentosCancelados, 1406-1508) e os produtos
 * cotados da T219 (est015GridPrincipalProdutos, 1664-2088).
 *
 * Cancelar é comando da ficha. Ficam de fora: excluir, a edição do Grupo na célula, a cor da linha e
 * Processar Vencidos, que no legado não faz nada (EST015::EST015ProcessarCotacaoVencida, EST015.php:8244-8248,
 * "basta personalizá-lo em cada empresa"). shortcut: o rodapé soma só as colunas que aparecem; as somas de abertas e
 * fechadas (grid.php:307-314) e de itens, quantidade e valor comprados nos produtos (1943-1950) são de
 * colunas ocultas, que o rodapé ainda não mostra. Entram quando o rodapé somar coluna oculta.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        $grade = Construtor::de('T218')
            ->juntar('left join D024 on D024_Id=T218_D024_Id')
            ->juntar('left join D013 as Orcamento on Orcamento.D013_Id=T218_D013_Id')
            ->juntar('left join T219 on T219_T218_Id=T218_Id')
            ->juntar('left join T225 on T225_T219_Id=T219_Id')
            ->juntar('left join C007 as Comprador on Comprador.C007_Id=T218_C007_Id_Vendedor_Interno')
            ->juntar('left join C007 as Supervisor on Supervisor.C007_Id=Comprador.C007_C007_Id')
            ->juntar('left join T224 on T224_T218_Id=T218_Id')
            ->juntar('left join T014 on T014_T225_Id = T225_Id')
            ->juntar('left join T013 on T013_Id=T014_T013_Id')
            ->juntar('left join D006 on D006_Id=T218_D006_Id')
            ->juntar('left join D018 on D018_Id=D024_D018_Id')
            ->juntar('left join T004 on T004_Id=T219_T004_Id')
            ->juntar('left join T139 on T139_T218_Id=T218_Id')
            // grid.php:113-114.
            ->onde('T218_C004_Id = ' . $contexto->empresa)
            ->onde(self::doComprador($contexto))
            ->agrupar('T218_Id')
            // O legado não fixa a ordem. A mais nova primeiro.
            ->ordenar('T218_Id DESC')
            ->coluna('T218_Grupo', 'Grupo', array('estreita' => true))
            ->coluna('T218_Id', 'Cot', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T218_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('T218_D024_Id', 'Cód.', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Fornecedor', array('titulo' => true))
            ->coluna(self::CONTATO, 'Contato')
            ->coluna('D018_UF', 'UF', array('estreita' => true))
            ->coluna('D006_Codigo_CFOP', 'CFOP', array('estreita' => true))
            ->coluna('count(distinct T219_Id) as Itens', 'Itens', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T218_Valor_Total_Produtos', 'Produtos', self::valor())
            ->coluna('T218_Valor_Total_IPI', 'IPI', self::valor())
            ->coluna('T218_Valor_Total_ICMS', 'ICMS', self::valor())
            ->coluna('T218_Valor_ST', 'ST', self::valor())
            ->coluna('T218_Valor_Total', 'Total', self::total())
            // grid.php:59: o e-mail enviado ao fornecedor (T139).
            ->coluna("if(T139_Id>0,'Ok','--') as Mail", 'Mail', array('estreita' => true))
            ->coluna(self::OC, 'O.C.')
            ->coluna("group_concat(distinct T013_Numero_Nota_Fiscal separator ', ') as NF", 'NF')
            ->coluna('T218_Data_Finalizado_Fornecedor', 'Retorno link', array('estreita' => true))
            ->coluna('Comprador.C007_Primeiro_Nome as Comprador', 'Comprador')
            ->coluna('group_concat(distinct T004_T003_Id) as Orcamento', 'Orçamento', array('estreita' => true))
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia, D024_Id', 'Fornecedor')
            ->filtro('T218_Grupo', 'Grupo')
            ->filtro('T218_Id', 'Cotação', 'numero')
            ->filtro('T218_Data_Emissao', 'Emissão', 'data')
            ->filtro('Comprador.C007_Primeiro_Nome', 'Comprador')
            ->filtro('D006_Codigo_CFOP, D006_Descricao, D006_Tipo_CFOP', 'CFOP')
            ->filtro('T218_Valor_Total', 'Valor total', 'numero')
            // grid.php:250-257.
            ->filtroEscolha('T218_Flag_Status_Orcamento', 'Status', array('F' => 'Finalizado', 'P' => 'Pendente', 'C' => 'Cancelado', 'V' => 'Vencido'), 'Todos')
            ->filtroEscolha('T218_Flag_Perdido', 'Cancelada', array('S' => 'Sim', 'N' => 'Não'), 'Todas')
            // A contagem por status acima da grade (modelo F); o clique filtra.
            ->contarPor('T218_Flag_Status_Orcamento', array('Pendente' => 'info', 'Finalizado' => 'neutro', 'Vencido' => 'atencao', 'Cancelado' => 'apagado'))
            ->filtro('Orcamento.D013_Nome_Contato', 'Contato')
            ->filtro('D018_UF', 'UF');
        // grid.php:24.
        if ($contexto->configuracao('obrigatorioFiltroTelaTransicao') === 'S') {
            $grade->filtroObrigatorio();
        }
        return $grade->definicao();
    }

    /** O contato da cotação com o telefone (grid.php:39). */
    private const CONTATO = "concat(substr(Orcamento.D013_Nome_Contato,1,10),' ',ifnull(Orcamento.D013_DDD_Telefone_1,''),'-',ifnull(Orcamento.D013_Telefone_1,'')) as Contato";

    /** As OCs geradas, com status e valor (grid.php:61). */
    public const OC = "group_concat(distinct concat(T224_Id,' - ',ifnull(T224_Nome_Status,''),' - ',T224_Valor_Total) separator ', ') as Pedido";

    /** As canceladas da empresa, contadas e somadas por motivo (grid.php:1406-1508). */
    public static function canceladas(Contexto $contexto): Definicao
    {
        return Construtor::de('T218')
            ->juntar('left join D024 on D024_Id=T218_D024_Id')
            ->juntar('left join D013 on D013_Id=T218_D013_Id')
            ->juntar('left join D047 on D047_Id=T218_D047_Id')
            ->juntar('left join C007 as Vendedor on Vendedor.C007_Id=T218_C007_Id_Vendedor_Interno')
            ->juntar('left join C007 as Supervisor on Supervisor.C007_Id=Vendedor.C007_C007_Id')
            ->onde('T218_C004_Id = ' . $contexto->empresa)
            ->onde("T218_Flag_Perdido = 'S'")
            ->agrupar('T218_D047_Id')
            ->ordenar('D047_Descricao_Motivo')
            ->coluna('count(distinct T218_Id) as Total', 'Cotações', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('D047_Descricao_Motivo', 'Motivo', array('titulo' => true))
            ->coluna('sum(T218_Valor_Total) as Valor_Total', 'Valor total', self::valor())
            ->filtro('Vendedor.C007_Primeiro_Nome', 'Comprador')
            ->filtro('D013_Nome_Contato', 'Contato')
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia', 'Fornecedor')
            ->filtro('Supervisor.C007_Primeiro_Nome', 'Supervisor')
            ->filtro('T218_Data_Emissao', 'Emissão', 'data')
            ->filtro('T218_Id', 'Cotação', 'numero')
            ->definicao();
    }

    /**
     * Os produtos cotados, com filtro obrigatório (grid.php:1666). O legado agrupa a grade por
     * produto (o filtro "Produto" do tipo agrupar, grid.php:1916); a lista nova é plana e mostra o
     * código e a descrição que o agrupamento punha no cabeçalho.
     */
    public static function produtos(Contexto $contexto): Definicao
    {
        return self::dosProdutos(Construtor::de('T219'))
            ->juntar('LEFT JOIN T006 ON T006_Id=T219_T006_Id')
            ->juntar('LEFT JOIN T005 ON T005_Id=T006_T005_Id')
            ->juntar('left join C007 as Comprador on Comprador.C007_Id=T218_C007_Id_Vendedor_Interno')
            ->juntar('left join C007 as Supervisor on Supervisor.C007_Id=Comprador.C007_C007_Id')
            ->juntar('LEFT JOIN C007 AS Vendedor ON Vendedor.C007_Id=T005_C007_Id_Vendedor_Interno')
            // grid.php:1871-1872.
            ->onde('T218_C004_Id = ' . $contexto->empresa)
            ->onde(self::doComprador($contexto))
            ->coluna('T219_Aliquota_ICMS_Diferenca_Aliquotas', '%DIFAL ICMS', self::valor())
            ->coluna('D006_Flag_Somar_DIFAL_Custo', 'Calcular DIFAL', array('estreita' => true))
            ->coluna('Vendedor.C007_Primeiro_Nome as Vendedor', 'Vendedor')
            ->coluna('T005_Id', 'Pedido venda', array('tipo' => 'numero', 'estreita' => true))
            ->filtro('T218_Grupo', 'Grupo', 'numero')
            ->filtro('D006_Descricao, D006_Tipo_CFOP', 'CFOP')
            ->filtro('Vendedor.C007_Primeiro_Nome', 'Vendedor')
            ->filtro('T005_Id', 'Pedido venda', 'numero')
            ->filtro('D006_Flag_Somar_DIFAL_Custo', 'Calcular DIFAL')
            ->filtro('T219_Aliquota_ICMS_Diferenca_Aliquotas', '% DIFAL', 'numero')
            ->filtroObrigatorio()
            ->definicao();
    }

    /**
     * Os JOINs, as colunas e os filtros que a aba Produtos e o srm001GridProdutosCotacaoFornecedor
     * têm em comum (grid.php:1788-1880; srm001/grid.php:948-1221). O comprador entra como
     * C007 AS Comprador, que cada grade junta.
     */
    public static function dosProdutos(Construtor $grade): Construtor
    {
        return $grade
            ->juntar('left join D009 on D009_Id=T219_D009_Id')
            ->juntar('left join D049 on D049_Id=D009_D049_Id')
            ->juntar('left join D082 on D082_Id=D049_D082_Id')
            ->juntar('left join D006 on D006_Id=T219_D006_Id')
            ->juntar('left join T218 on T218_Id=T219_T218_Id')
            ->juntar('left join T225 on T225_T219_Id=T219_Id')
            ->juntar('left join D024 on D024_Id=T218_D024_Id')
            ->juntar('left join D018 on D018_Id=D024_D018_Id')
            ->ordenar('T219_Id DESC')
            // O legado põe a chave na cotação (T218_Id), que se repete por item; aqui a chave é o item.
            ->coluna('T219_Id', 'Item', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T218_Id', 'Cot', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T225_T224_Id', 'OC', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T218_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('D024_Id', 'Cód', array('tipo' => 'numero', 'estreita' => true))
            ->coluna("concat(D024_Nome_Empresa,'-',ifnull(D018_UF,'')) as Fornecedor", 'Fornecedor')
            ->coluna('T219_Codigo_Produto', 'Produto', array('estreita' => true))
            ->coluna('T219_Descricao_Produto', 'Descrição produto', array('titulo' => true))
            ->coluna('D082_Marca', 'Marca')
            ->coluna('T219_Quantidade', 'Quant', self::total())
            ->coluna('T219_Valor_Preco_Sem_Desconto_Unitario', 'Preço', self::valor(5))
            ->coluna('T219_Valor_Total_Preco_Sem_Desconto', 'Total', self::total())
            ->coluna('T219_Observacao_Entrega', 'Entrega')
            ->coluna('T219_Valor_Custo_Unitario', 'Custo', self::valor(4))
            ->coluna('T219_IPV', 'IPV', self::valor(4))
            ->coluna('T219_Valor_Preco_Venda', 'Venda', self::valor(4))
            ->coluna('D009_Valor_Custo_Medio_Unitario', 'Médio', self::valor())
            ->coluna('T219_Valor_ICMS', 'ICMS R$', self::valor())
            ->coluna('T219_Valor_IPI', 'IPI R$', self::valor())
            ->coluna('T219_Valor_ST', 'ST R$', self::valor())
            ->coluna('T219_Valor_Frete', 'Frete R$', self::valor(4))
            ->coluna('T219_Valor_Financeiro', 'Finan R$', self::valor(4))
            ->coluna('Comprador.C007_Primeiro_Nome as Comprador', 'Comprador')
            ->coluna('T219_Classificacao_Fiscal', 'NCM', array('estreita' => true))
            ->coluna('T219_Aliquota_IPI', '%IPI', self::valor())
            ->coluna('T219_Aliquota_ICMS', '%ICM', self::valor())
            ->coluna('T219_Percentual_Frete', '%Frete', self::valor(4))
            ->coluna('T219_Percentual_Financeiro', '%Finan', self::valor(4))
            ->coluna('T219_Flag_ST', 'ST', array('estreita' => true))
            ->coluna('T219_ICMS_Inter_Estadual', '%ICMS IE', self::valor())
            ->coluna('T219_ST_ICMS_Interno', '%ICMS Int', self::valor())
            ->coluna('T219_ST_VA', 'MVA', self::valor())
            ->coluna('T219_ST_VA_Ajustada', 'Ajustada', self::valor())
            ->filtro('T218_Id', 'Cotação', 'numero')
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia, D024_Id', 'Fornecedor')
            ->filtro('T218_Data_Emissao', 'Emissão', 'data')
            ->filtro('T219_Codigo_Produto', 'Código')
            ->filtro('T219_Descricao_Produto', 'Descrição')
            ->filtro('D082_Marca', 'Marca')
            ->filtro('Comprador.C007_Primeiro_Nome', 'Comprador')
            ->filtro('D018_UF', 'UF')
            ->filtroEscolha('T219_Flag_Cancelado', 'Cancelado', array('S' => 'Sim', 'N' => 'Não'), 'Todos')
            ->filtro('T225_T224_Id', 'O.C.', 'numero')
            ->filtro('T219_Valor_Preco_Sem_Desconto_Unitario', 'Preço', 'numero');
    }

    /**
     * O IF do C007_Flag_Vendedor de quem está na sessão (grid.php:114): o vendedor (V) vê as cotações
     * dele, o supervisor (S) as dele e da equipe, os outros todas. Diferente das notas recebidas, a
     * cotação sem comprador não aparece para o vendedor.
     */
    private static function doComprador(Contexto $contexto): string
    {
        $usuario = (int) $contexto->usuario;
        $linhas = $contexto->banco?->consultar('SELECT C007_Flag_Vendedor FROM C007 WHERE C007_Id = ?', array($usuario));
        $tipo = is_array($linhas) ? (string) ($linhas[0]['C007_Flag_Vendedor'] ?? '') : '';
        return match ($tipo) {
            'V' => 'Comprador.C007_Id = ' . $usuario,
            'S' => '(Supervisor.C007_Id = ' . $usuario . ' OR Comprador.C007_Id = ' . $usuario . ')',
            default => '1 = 1',
        };
    }

    /** Número com $casas casas. */
    public static function valor(int $casas = 2): array
    {
        return array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => (string) $casas);
    }

    /** Número que o rodapé soma (os $totais do legado: grid.php:307-314 e 1943-1948). */
    public static function total(int $casas = 2): array
    {
        return self::valor($casas) + array('colunaTotal' => true);
    }
}
