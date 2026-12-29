<?php

namespace Fx\Prog\Est\Comprasemergencia;

use Fx\Dominio\Comex\VinculoDaQuotation;
use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Comprasestoque\Grade as Estoque;

/**
 * Os itens de pedido de venda que faltam no estoque, em três momentos (src/hardness3/prog/est/est009/grid.php):
 * Cotar, sem cotação (est009GridComprasEmergencia, 1480-2004); Cotando, cotados e sem fornecedor
 * escolhido (est009GridComprasEmergenciaCotando, 2342-2614); Comprar, com o fornecedor escolhido e sem
 * OC (est009GridComprasEmergenciaComprar, 2005-2341). Ficam de fora a foto, a coluna de fornecedores e
 * o ícone de custo (callbacks), o contador da linha e a cor do pré-cadastro.
 */
final class Grade implements Parte
{
    /** Cotar (grid.php:1551-1588). */
    public function definicao(Contexto $contexto): Definicao
    {
        $grade = self::base($contexto)
            ->juntar('LEFT JOIN T219 ON T006_Id=T219_T006_Id')
            ->juntar('LEFT JOIN T218 ON T218_Id=T219_T218_Id')
            ->juntar('LEFT JOIN T225 ON T225_Id=T006_T225_Id')
            ->onde('T219_Id IS NULL')
            ->onde('T225_Id IS NULL');
        self::colunasAntes($grade)
            ->coluna("IF(T006_Flag_Gerar_Cotacao = 'S', 'Sim', '') as Cotar", 'Cotar', array('estreita' => true));
        return self::filtros(self::colunasDepois($grade))
            // Só o Cotar filtra pelo fornecedor (grid.php:1633).
            ->filtro('Fornecedor.D024_Nome_Empresa, Fornecedor.D024_Nome_Fantasia', 'Fornecedor')
            ->filtroEscolha('Fornecedor.D024_Flag_Contribuinte', 'Tipo fornecedor', Estoque::TIPOS_DE_FORNECEDOR, 'Todos')
            ->filtro('T005_Id', 'Pedido')
            ->filtro('T006_Flag_Gerar_Cotacao', 'Marcados? (S/N)')
            ->definicao();
    }

    /** Cotar das compras internacionais (est019GridComprasEmergencia, est019/grid.php:1436-1640): os importados que não estão em Quotation. */
    public static function internacional(Contexto $contexto): Definicao
    {
        $grade = Estoque::importados(self::base($contexto), $contexto)->onde('T006_Id NOT IN (' . VinculoDaQuotation::PEDIDOS . ')');
        return self::filtros(self::colunasDepois(self::colunasAntes($grade)), cotacao: false)
            ->filtro('Fornecedor.D024_Nome_Empresa, Fornecedor.D024_Nome_Fantasia', 'Fornecedor')
            ->filtro('T005_Id', 'Pedido')
            ->definicao();
    }

    /** Cotando (grid.php:2402-2440). */
    public static function cotando(Contexto $contexto): Definicao
    {
        $grade = self::base($contexto)
            ->juntar('LEFT JOIN T219 ON T006_Id=T219_T006_Id')
            ->juntar('LEFT JOIN T218 ON T218_Id=T219_T218_Id')
            ->juntar('LEFT JOIN T225 ON T219_Id=T225_T219_Id')
            ->juntar('LEFT JOIN T224 ON T224_Id=T225_T224_Id')
            ->juntar('LEFT JOIN T005A ON T005_Id = T005A_T005_Id')
            ->onde('T219_Id IS NOT NULL')
            // Pedido comum (tipo 1) sai quando escolhe o fornecedor; o outro, quando vira OC (grid.php:2434).
            ->onde('IF(IFNULL(T005A_Flag_Tipo,1) = 1 , IFNULL(T006_T219_Id,0) <= 0 , IFNULL(T225_Id,0) <= 0)');
        self::cotados(self::colunasAntes($grade), comprar: false);
        return self::filtros(self::colunasDepois($grade))
            ->filtro('(ifnull(T219_T218_Id[[VIRGULA]]0))', 'Cotação')
            ->filtro('T224_Id', 'Ordem de compra')
            ->definicao();
    }

    /** Comprar (grid.php:2065-2105). */
    public static function comprar(Contexto $contexto): Definicao
    {
        $grade = self::base($contexto)
            ->juntar('LEFT JOIN T219 ON T006_T219_Id=T219_Id')
            ->juntar('LEFT JOIN T218 ON T218_Id=T219_T218_Id')
            ->juntar('LEFT JOIN T225 ON T219_Id=T225_T219_Id')
            ->juntar('LEFT JOIN T224 ON T224_Id=T225_T224_Id')
            ->juntar('LEFT JOIN T005A ON T005A_T005_Id = T005_Id')
            ->onde('T219_Id IS NOT NULL')
            ->onde('T225_Id IS NULL')
            ->onde('IFNULL(T005A_Flag_Tipo,1) != 2');
        self::cotados(self::colunasAntes($grade), comprar: true);
        return self::filtros(self::colunasDepois($grade))
            ->filtro('(ifnull(T219_T218_Id[[VIRGULA]]0))', 'Cotação')
            ->filtro('T224_Id', 'Ordem de compra')
            ->filtro('T219_Flag_Comprar', 'Marcados? (S/N)')
            ->definicao();
    }

    /** Os JOINs e o WHERE que as três têm em comum (grid.php:1551-1588, 2402-2440 e 2065-2105). */
    public static function base(Contexto $contexto): Construtor
    {
        return Construtor::de('T006')
            ->juntar('LEFT JOIN D009 on D009_Id=T006_D009_Id')
            ->juntar('LEFT JOIN D049 on D049_Id=D009_D049_Id')
            ->juntar('LEFT JOIN D001 on D001_Id=D049_D001_Id')
            ->juntar('LEFT JOIN D082 on D082_Id=D049_D082_Id')
            ->juntar('LEFT JOIN D037 on D037_Id=T006_D037_Id')
            ->juntar('LEFT JOIN D006 on D006_Id=T006_D006_Id')
            ->juntar('LEFT JOIN T005 ON T005_Id=T006_T005_Id')
            ->juntar('LEFT JOIN D024 as Cliente ON T005_D024_Id=Cliente.D024_Id')
            ->juntar('LEFT JOIN T003 ON T003_Id=T005_T003_Id')
            ->juntar('LEFT JOIN C007 AS vendedor ON vendedor.C007_Id=T005_C007_Id_Vendedor_Interno')
            ->juntar('LEFT JOIN C007 AS comprador ON comprador.C007_Id=D009_C007_Id_Comprador')
            ->juntar('LEFT JOIN T241 ON T241_D001_Id=D001_Id')
            ->juntar('LEFT JOIN D024 as Fornecedor ON T241_D024_Id=Fornecedor.D024_Id')
            ->onde('D009_C004_Id = ' . $contexto->empresa)
            // Os status que já não pedem compra (grid.php:1572-1580).
            ->onde('T005_Flag_Status NOT IN (4, 5, 8, 26, 13, 15, 6, 9, 20)')
            ->onde('(T005_T005_Id_Agrupado <= 0 OR T005_T005_Id_Agrupado IS NULL)')
            ->onde('(T006_Quantidade-if(T006_Quantidade_Estoque>0,T006_Quantidade_Estoque,0)-if(T006_Quantidade_OC>0,T006_Quantidade_OC,0)) > 0')
            ->onde("(D049_Flag_Tipo = 'CP' OR D049_Flag_Tipo IN ('PD', 'IN'))")
            ->onde("T006_Flag_Nao_Comprar != 'S'")
            ->onde("D006_Flag_Estoque = 'D'")
            ->agrupar('T006_Id')
            ->ordenar('T006_Id DESC');
    }

    private static function colunasAntes(Construtor $grade): Construtor
    {
        return $grade
            ->coluna('T006_Id', 'Item', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('substr(vendedor.C007_Primeiro_Nome,1,10) as Vendedor', 'Vendedor', array('estreita' => true))
            ->coluna('T006_Codigo_Produto', 'Código', array('estreita' => true))
            ->coluna('D049_Modelo', 'Sub-item', array('estreita' => true))
            ->coluna('D001_Descricao_Produto', 'Descrição', array('titulo' => true))
            ->coluna('substr(D082_Marca,1,12) as Marca', 'Marca', array('estreita' => true))
            ->coluna('T006_Quantidade', 'Qtde ped.', Estoque::numero(2))
            ->coluna('T006_Quantidade-if(T006_Quantidade_Estoque>0,T006_Quantidade_Estoque,0)-T006_Quantidade_OC as Falta', 'Falta', Estoque::numero(2));
    }

    /** Cotando e Comprar: a quantidade cotada e o fornecedor escolhido (grid.php:2031-2034 e 2368-2370). */
    private static function cotados(Construtor $grade, bool $comprar): Construtor
    {
        $grade->coluna('T219_Quantidade', 'Qtde cot.', Estoque::numero(2));
        if ($comprar) {
            $grade->coluna("IF(T219_Flag_Comprar = 'S', 'Sim', '') as Comprar", 'Comprar', array('estreita' => true));
        }
        // O legado põe o aviso em vermelho; a cor fica com o desktop.
        return $grade
            ->coluna('IFNULL((SELECT SUBSTR(Escolhido.D024_Nome_Empresa,1,25) FROM T219 AS Item LEFT JOIN T218 AS Cotacao ON Cotacao.T218_Id=Item.T219_T218_Id'
                . ' LEFT JOIN D024 AS Escolhido ON Escolhido.D024_Id=Cotacao.T218_D024_Id WHERE Item.T219_Id = T006_T219_Id), \'SELECIONE O MELHOR PREÇO\') as Fornecedor_Escolhido', 'Fornecedor escolhido')
            ->coluna('T218_Grupo', 'Cot.', array('tipo' => 'numero', 'estreita' => true));
    }

    private static function colunasDepois(Construtor $grade): Construtor
    {
        return $grade
            ->coluna('D049_Quantidade_Embalagem_Compra', 'Embalagem', Estoque::numero(2))
            ->coluna('D049_Quantidade_Minima_Compra', 'Qtde mín.', Estoque::numero(2))
            ->coluna('T006_Quantidade_Estoque', 'Estq. reserv.', Estoque::numero(2))
            ->coluna('D009_Quantidade_Estoque', 'Estq. físico', Estoque::numero(2))
            ->coluna('D009_Quantidade_Estoque_Liquido', 'Estq. líquido', Estoque::numero(2))
            ->coluna('D009_Quantidade_Estoque_Loja', 'Estq. loja', Estoque::numero(2))
            ->coluna('T006_Quantidade_OC', 'OC', Estoque::numero(2))
            ->coluna('D009_Quantidade_Estoque_Fora', 'Estq. fora', Estoque::numero(2))
            ->coluna('D009_Quantidade_Estoque_Tabela(D009_Id) as Estoque_Tabela', 'Estq. tabela', Estoque::numero(2))
            ->coluna('T006_Observacao_Compra', 'Observação')
            ->coluna('substr(comprador.C007_Primeiro_Nome,1,10) as Comprador', 'Comprador', array('estreita' => true))
            ->coluna('D037_Unidade', 'UN', array('estreita' => true))
            ->coluna('T006_Valor_Preco_Unitario', 'Preço', Estoque::numero(4))
            ->coluna('T003_Id', 'Orç.', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T005_Id', 'Ped.', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T005_Data_Emissao', 'Data', array('estreita' => true))
            ->coluna('substr(Cliente.D024_Nome_Empresa,1,25) as Cliente', 'Cliente');
    }

    /** Os filtros que as três têm em comum (grid.php:1609-1645, 2124-2137 e 2446-2459). */
    private static function filtros(Construtor $grade, bool $cotacao = true): Construtor
    {
        $grade
            ->filtro('comprador.C007_Primeiro_Nome', 'Comprador')
            ->filtro('D001_Codigo_Produto', 'Código')
            ->filtro('D001_Descricao_Produto', 'Descrição')
            ->filtro('D082_Marca', 'Marca')
            ->filtro('vendedor.C007_Primeiro_Nome', 'Vendedor')
            ->filtro('D009_Quantidade_Estoque', 'Estq. físico', 'numero')
            ->filtro('D009_Quantidade_Estoque_Liquido', 'Estq. líquido', 'numero')
            ->filtro('D009_Quantidade_Estoque_Loja', 'Estq. loja', 'numero')
            ->filtro('D009_Quantidade_Estoque_Fora', 'Estq. fora', 'numero')
            ->filtro('D009_Quantidade_OC', 'Qtde OC', 'numero')
            ->filtro('T005_Data_Emissao', 'Emissão pedido', 'data');
        return $cotacao ? $grade->filtro('T218_Data_Emissao', 'Emissão cotação', 'data') : $grade;
    }
}
