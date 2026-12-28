<?php

namespace Fx\Prog\Est\Ordens;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * As ordens de compra da T224 (est016grid01, src/hardness3/prog/est/est016/grid.php:22-310) e os
 * produtos da T225 (est016GridProdutosPedido, 1602-2114, a variante sem modoModelo).
 *
 * Ficam de fora, até a escrita migrar: cancelar, dividir, XML, DANFE, as observações editáveis e a
 * cor da linha. A razão social e o status saem sem a observação que o legado põe embaixo em HTML.
 */
final class Grade implements Parte
{
    /** As OCs que não foram agrupadas em outra (grid.php:112). */
    public const SEM_AGRUPADAS = '(T224_T224_Id_Agrupado <= 0 OR T224_T224_Id_Agrupado IS NULL)';

    /** A data do último status na T228 (srm001/grid.php:343). */
    public const DATA_STATUS = '(SELECT T228_Data FROM T228 WHERE T228_T224_Id = T224_Id ORDER BY T228_Id DESC LIMIT 1) as Data_Status';

    public function definicao(Contexto $contexto): Definicao
    {
        $grade = Construtor::de('T224')
            ->juntar('LEFT JOIN D024 ON D024_Id=T224_D024_Id')
            ->juntar('LEFT JOIN D018 ON D018_Id=D024_D018_Id')
            ->juntar('LEFT JOIN C007 AS comprador ON comprador.C007_Id=T224_C007_Id_Vendedor_Interno')
            ->juntar('LEFT JOIN C007 AS analista ON analista.C007_Id=T224_Liberou_Alcada_C007_Id')
            ->juntar('left join C007 as Supervisor on Supervisor.C007_Id=comprador.C007_C007_Id')
            ->juntar('LEFT JOIN D022 ON D022_Id = T224_D022_Id')
            ->juntar('LEFT JOIN D013 ON D013_Id=T224_D013_Id')
            ->juntar('LEFT JOIN T139 ON T139_T224_Id=T224_Id')
            ->juntar('LEFT JOIN D006 ON D006_Id = T224_D006_Id')
            // grid.php:111-113.
            ->onde('T224_C004_Id = ' . $contexto->empresa)
            ->onde(self::SEM_AGRUPADAS)
            ->onde(self::doComprador($contexto))
            ->agrupar('T224_Id')
            // O legado não fixa a ordem. A mais nova primeiro.
            ->ordenar('T224_Id DESC')
            ->coluna('T224_Id', 'OC', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T224_T218_Id', 'Cot', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T224_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('T224_D024_Id', 'Cód.', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Razão social', array('titulo' => true))
            ->coluna("concat(substr(D013_Nome_Contato,1,10),' ',ifnull(D013_DDD_Telefone_1,''),'-',ifnull(D013_Telefone_1,'')) as Contato", 'Contato')
            ->coluna('D018_UF', 'UF', array('estreita' => true))
            ->coluna('D006_Codigo_CFOP', 'CFOP', array('estreita' => true))
            ->coluna('T224_Valor_Total_Produtos', 'Produtos', self::valor())
            ->coluna('T224_Valor_Total_IPI', 'IPI', self::valor())
            ->coluna('T224_Valor_Total_ICMS', 'ICMS', self::valor())
            ->coluna('T224_Valor_ICMS_Substituicao_Retencao', 'ST', self::valor())
            ->coluna('T224_Valor_Total', 'Valor total', self::total())
            ->coluna('T224_Valor_Pendente', 'Valor pend.', self::total())
            ->coluna('T224_Prazos(T224_Id) as Prazo', 'Prazo')
            ->coluna('T224_Nome_Status', 'Status')
            ->coluna(self::DATA_STATUS, 'Data status', array('estreita' => true))
            ->coluna("if(T139_Id>0,'Ok','--') as Mail", 'Mail', array('estreita' => true))
            ->coluna(self::NOTAS . ' as NF', 'NF')
            ->coluna('comprador.C007_Primeiro_Nome as Comprador', 'Comprador')
            // grid.php:70: MP (matéria-prima, com T075) ou PE (estoque).
            ->coluna("(SELECT GROUP_CONCAT(DISTINCT(IF(T225_T075_Id>0,'MP','PE'))) FROM T225 WHERE T225_T224_Id=T224_Id) as Estoque", 'Estoque', array('estreita' => true))
            ->coluna('analista.C007_Primeiro_Nome as Analista', 'Analista')
            ->coluna('T224_Liberou_Alcada_Data', 'Data análise', array('estreita' => true))
            ->coluna('D022_Nome_Empresa', 'Transportadora')
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia, D024_Id', 'Fornecedor')
            ->filtro('T224_Id', 'O.C.', 'numero')
            ->filtro('T224_Data_Emissao', 'Emissão', 'data')
            ->filtro('comprador.C007_Primeiro_Nome', 'Comprador')
            ->filtro('D006_Codigo_CFOP, D006_Descricao, D006_Tipo_CFOP', 'CFOP')
            ->filtro('T224_Nome_Status', 'Status')
            // A contagem por status acima da grade (modelo F); o clique filtra.
            ->contarPor('T224_Nome_Status')
            ->filtro('T224_Valor_Total', 'Valor total', 'numero')
            ->filtro('T224_Valor_Pendente', 'Valor pend.', 'numero')
            ->filtro(self::NOTAS, 'NF')
            ->filtro(self::PRODUTO_CODIGO . ', ' . self::PRODUTO_DESCRICAO, 'Produto')
            ->filtroEscolha('T224_Flag_Tipo', 'Tipo', array('1' => 'Compra', '2' => 'Transferência'), 'Todos')
            ->filtro('D018_UF', 'UF')
            ->filtro('analista.C007_Primeiro_Nome', 'Analista');
        // grid.php:23.
        if ($contexto->configuracao('obrigatorioFiltroTelaTransicao') === 'S') {
            $grade->filtroObrigatorio();
        }
        return $grade->definicao();
    }

    /** Os números das NFs não canceladas que receberam a OC (grid.php:77). */
    private const NOTAS = "(SELECT GROUP_CONCAT(DISTINCT T013.T013_Numero_Nota_Fiscal) FROM T225 LEFT JOIN T014 ON T014.T014_T225_Id = T225.T225_Id AND T014.T014_Flag_Cancelada != 'S' LEFT JOIN T013 ON T013.T013_Id = T014.T014_T013_Id AND T013.T013_Flag_Cancelada != 'S' WHERE T225.T225_T224_Id = T224_Id)";

    /** Os produtos da OC, para o filtro Produto (grid.php:157-173). */
    private const PRODUTOS_DA_OC = 'FROM T225 LEFT JOIN D009 ON D009_Id = T225.T225_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id WHERE T225.T225_T224_Id = T224_Id)';
    private const PRODUTO_CODIGO = '(SELECT GROUP_CONCAT(DISTINCT D001_Codigo_Produto) ' . self::PRODUTOS_DA_OC;
    private const PRODUTO_DESCRICAO = '(SELECT GROUP_CONCAT(DISTINCT D001_Descricao_Produto) ' . self::PRODUTOS_DA_OC;

    /** Os produtos das OCs da empresa, com filtro obrigatório (grid.php:1604). */
    public static function produtos(Contexto $contexto): Definicao
    {
        $grade = self::dosProdutos(Construtor::de('T225'), $contexto)
            ->juntar('left join T066 on T066_D009_Id=D009_Id')
            ->juntar('left join D004 on D004_Id=T066_D004_Id')
            ->juntar('left join C007 as Supervisor on Supervisor.C007_Id=Comprador.C007_C007_Id')
            // grid.php:1891-1892.
            ->onde('T224_C004_Id = ' . $contexto->empresa)
            ->onde(self::doComprador($contexto, 'Comprador'))
            ->agrupar('T225_Id');
        return self::custos($grade, $contexto, difal: true)
            ->coluna('T224_Nome_Status', 'Status')
            ->coluna('D009_Quantidade_Pedido(D009_Id,1) as Pedido', 'Pedidos', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('D004_Local', 'Locação')
            ->filtro('D004_Local', 'Locação')
            ->filtroObrigatorio()
            ->definicao();
    }

    /**
     * O que os produtos da OC e o srm001GridProdutosOrdensComprasFornecedor têm em comum
     * (grid.php:1723-1795; srm001/grid.php:1345-1548): JOINs, as colunas que todos veem e os filtros.
     */
    public static function dosProdutos(Construtor $grade, Contexto $contexto): Construtor
    {
        return $grade
            ->juntar('left join T224 on T224_Id=T225_T224_Id')
            ->juntar('left join D024 on D024_Id=T224_D024_Id')
            // O legado filtra por D018_UF sem juntar a D018 (grid.php:1806-1822); aqui ela entra.
            ->juntar('left join D018 on D018_Id=D024_D018_Id')
            ->juntar('left join D037 on D037_Id=T225_D037_Id')
            ->juntar('left join D009 on D009_Id=T225_D009_Id')
            ->juntar('left join D049 on D049_Id=D009_D049_Id')
            ->juntar('left join D082 on D082_Id=D049_D082_Id')
            ->juntar('left join D006 on D006_Id=T225_D006_Id')
            ->juntar('left join D005 on D005_Id=T225_D005_Id')
            ->juntar('left join C007 as Comprador on Comprador.C007_Id=T224_C007_Id_Vendedor_Interno')
            ->ordenar('T225_Id DESC')
            // O legado põe a chave no D001_Id, que se repete; aqui a chave é o item da OC.
            ->coluna('T225_Id', 'Item', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T224_Id', 'OC', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T224_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Fornecedor')
            ->coluna('T225_Codigo_Produto', 'Código', array('estreita' => true))
            ->coluna('D049_Modelo', 'Sub-item', array('estreita' => true))
            ->coluna('T225_Codigo_Substituto', 'Cód. fornec.', array('estreita' => true))
            ->coluna('T225_Descricao_Produto', 'Produto', array('titulo' => true))
            ->coluna('D037_Unidade', 'UN', array('estreita' => true))
            ->coluna('D009_Quantidade_Estoque', 'Estoque', self::valor())
            ->coluna('T225_Quantidade', 'Qtde', self::total(3))
            ->coluna('T225_Valor_Preco_Unitario', 'Unitário', self::valor(4))
            ->coluna('T225_Valor_Total_Preco', 'Total', self::total())
            ->coluna('T225_Observacao_Entrega', 'Entrega dias', array('estreita' => true))
            ->coluna('T225_Observacao', 'Observação')
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia', 'Fornecedor')
            ->filtro('T224_Id', 'OC', 'numero')
            ->filtro('T224_Data_Emissao', 'Emissão', 'data')
            ->filtro('D018_UF', 'UF')
            ->filtro('D006_Descricao, D006_Tipo_CFOP', 'CFOP')
            ->filtro('Comprador.C007_Primeiro_Nome', 'Comprador')
            ->filtro('T225_Codigo_Produto', 'Código produto')
            ->filtro('T225_Descricao_Produto', 'Descrição produto')
            ->filtro('D082_Marca', 'Marca');
    }

    /**
     * As colunas de custo e imposto, que o legado só mostra para a alçada 4 (colunaExibirNivel 4,
     * grid.php:1723-1785). $difal: a lista dos produtos tem o DIFAL no meio delas, que todos veem.
     */
    public static function custos(Construtor $grade, Contexto $contexto, bool $difal): Construtor
    {
        if ($contexto->alcada === 4) {
            $grade
                ->coluna('T225_Valor_ICMS', 'ICMS R$', self::valor())
                ->coluna('T225_Valor_IPI', 'IPI R$', self::valor())
                ->coluna('T225_Valor_ICMS_Substituicao_Retencao', 'ST R$', self::valor())
                ->coluna('T225_Valor_Frete', 'Frete R$', self::valor(4))
                ->coluna('T225_Valor_Financeiro', 'Finan R$', self::valor(4))
                ->coluna('T225_Valor_Custo_Unitario', 'Custo cot.', self::valor(4))
                ->coluna('T225_IPV', 'IPV', self::valor(4))
                ->coluna('T225_Valor_Preco_Venda', 'Preço venda', self::valor(4))
                ->coluna('D009_Valor_Custo_Medio_Unitario', 'Custo médio', self::valor(5))
                ->coluna('D006_Codigo_CFOP', 'CFOP', array('estreita' => true))
                ->coluna("concat(D005_Classificacao_Fiscal,'-',D005_Flag_Aplicacao) as NCM", 'NCM', array('estreita' => true))
                ->coluna('T225_Flag_Origem_Produto', 'Origem', array('estreita' => true))
                ->coluna('T225_Aliquota_IPI', '%IPI', self::valor())
                ->coluna('T225_Aliquota_ICMS', '%ICM', self::valor())
                ->coluna('T225_Percentual_Reducao_ICMS', '% Red', self::valor())
                ->coluna('T225_Percentual_Frete', '% Frete', self::valor(4))
                ->coluna('T225_Percentual_Financeiro', '% Finan', self::valor(4))
                ->coluna('T225_Flag_ST', 'ST', array('estreita' => true))
                ->coluna('T225_ICMS_Inter_Estadual', 'ICMS IE', self::valor())
                ->coluna('T225_ST_ICMS_Interno', 'ICMS Int', self::valor())
                ->coluna('T225_ST_VA', 'MVA', self::valor())
                ->coluna('T225_ST_VA_Ajustada', 'Ajustada', self::valor());
        }
        if ($difal) {
            $grade
                ->coluna('T225_Aliquota_ICMS_Diferenca_Aliquotas', '%DIFAL ICMS', self::valor())
                ->coluna('D006_Flag_Somar_DIFAL_Custo', 'Calcular DIFAL', array('estreita' => true));
        }
        if ($contexto->alcada === 4) {
            // O legado chama de "Base ST" também a base do ICMS (grid.php:1780); aqui cada uma com o nome dela.
            $grade
                ->coluna('T225_Valor_Base_ICMS_Substituicao', 'Base ST', self::valor())
                ->coluna('T225_Valor_Base_IPI', 'Base IPI', self::valor())
                ->coluna('T225_Valor_Base_ICMS', 'Base ICMS', self::valor())
                ->coluna('T225_Numero_Pedido_Compra', 'Num. ped.', array('estreita' => true))
                ->coluna('T225_Item_Pedido_Compra', 'Item ped.', array('estreita' => true));
        }
        return $grade;
    }

    /**
     * O IF do C007_Flag_Vendedor de quem está na sessão (grid.php:113): o vendedor (V) vê as OCs dele,
     * o supervisor (S) as dele e da equipe, os outros todas. $apelido é o do C007 do comprador.
     */
    private static function doComprador(Contexto $contexto, string $apelido = 'comprador'): string
    {
        $usuario = (int) $contexto->usuario;
        $linhas = $contexto->banco?->consultar('SELECT C007_Flag_Vendedor FROM C007 WHERE C007_Id = ?', array($usuario));
        $tipo = is_array($linhas) ? (string) ($linhas[0]['C007_Flag_Vendedor'] ?? '') : '';
        return match ($tipo) {
            'V' => $apelido . '.C007_Id = ' . $usuario,
            'S' => '(Supervisor.C007_Id = ' . $usuario . ' OR ' . $apelido . '.C007_Id = ' . $usuario . ')',
            default => '1 = 1',
        };
    }

    /**
     * Recebimento da NF com divergência (est016GridProdutosPedido modo RECEBIMENTO, grid.php:1664 e
     * o filtro em 1847). As colunas de custo e imposto com callback ficam de fora.
     */
    public static function divergencias(Contexto $contexto): Definicao
    {
        return Construtor::de('T225')
            ->juntar('LEFT JOIN T224 ON T224_Id = T225_T224_Id')
            ->juntar('LEFT JOIN D024 ON D024_Id = T224_D024_Id')
            ->juntar('LEFT JOIN D009 ON D009_Id = T225_D009_Id')
            ->juntar('LEFT JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('LEFT JOIN D001 ON D001_Id = D049_D001_Id')
            ->juntar('LEFT JOIN D005 ON D005_Id = T225_D005_Id')
            ->juntar('LEFT JOIN T014 ON T014_T225_Id = T225_Id')
            ->juntar('LEFT JOIN T013 ON T013_Id = T014_T013_Id')
            ->juntar('LEFT JOIN D006 AS D6OC ON T225_D006_Id = D6OC.D006_Id')
            ->juntar('LEFT JOIN D006 AS D6NF ON T014_D006_Id_Original = D6NF.D006_Id')
            ->juntar('LEFT JOIN C007 AS Comprador ON Comprador.C007_Id = T224_C007_Id_Vendedor_Interno')
            ->juntar('LEFT JOIN C007 AS Supervisor ON Supervisor.C007_Id = Comprador.C007_C007_Id')
            ->onde("T014_Flag_Divergencia = 'S'")
            ->onde('T224_C004_Id = ' . $contexto->empresa)
            ->onde("T013_Flag_Travar_Nota != 'S'")
            ->onde(self::doComprador($contexto, 'Comprador'))
            ->agrupar('T014_Id')
            ->coluna('T014_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T224_Id', 'OC', array('estreita' => true))
            ->coluna('Comprador.C007_Primeiro_Nome', 'Comprador')
            ->coluna('D001_Codigo_Produto', 'Código', array('estreita' => true))
            ->coluna('T225_Descricao_Produto', 'Descrição', array('titulo' => true))
            ->coluna('D005_Classificacao_Fiscal', 'NCM OC', array('estreita' => true))
            ->coluna('T014_Classificacao_Fiscal', 'NCM NF', array('estreita' => true))
            // Com apelido: o total da grade põe as colunas numa subconsulta, que recusa nome repetido.
            ->coluna('D6OC.D006_Codigo_CFOP as CFOP_OC', 'CFOP OC', array('estreita' => true))
            ->coluna('D6NF.D006_Codigo_CFOP as CFOP_NF', 'CFOP NF', array('estreita' => true))
            ->coluna('T225_Quantidade', 'Qte OC', self::valor())
            ->coluna('T014_Quantidade', 'Qte NF', self::valor())
            ->coluna('T225_Valor_Preco_Sem_Desconto_Unitario', 'Unitário OC', self::valor(6))
            ->coluna('T014_Valor_Custo_Unitario', 'Unitário NF', self::valor(6))
            ->coluna('T014_Flag_Divergencia', 'Divergência', array('estreita' => true))
            ->definicao();
    }

    /** Itens de OC ligados a um produto com defeito (est016GridPedidoProdutosDefeito, grid.php:2435). */
    public static function defeitos(Contexto $contexto): Definicao
    {
        return Construtor::de('T225')
            ->juntar('LEFT JOIN T224 ON T224_Id = T225_T224_Id')
            ->juntar('LEFT JOIN D024 ON D024_Id = T224_D024_Id')
            ->onde('T225_T206_Id > 0')
            ->onde('T224_C004_Id = ' . $contexto->empresa)
            ->ordenar('T225_Id')
            ->coluna('T225_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T225_T224_Id', 'Pedido', array('estreita' => true))
            ->coluna('T224_Data_Emissao', 'Data', array('tipo' => 'data', 'estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Cliente', array('titulo' => true))
            ->coluna('T225_Quantidade', 'Quantidade', self::valor())
            ->definicao();
    }

    /** Número com $casas casas. */
    public static function valor(int $casas = 2): array
    {
        return array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => (string) $casas);
    }

    /** Número que o rodapé soma (os $totais do legado). */
    public static function total(int $casas = 2): array
    {
        return self::valor($casas) + array('colunaTotal' => true);
    }
}
