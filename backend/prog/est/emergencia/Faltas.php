<?php

namespace Fx\Prog\Est\Emergencia;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Prog\Est\Comprasestoque\Grade as Estoque;

/**
 * Os itens de pedido de venda que faltam e não são de compra: a montar (est009GridMontagensEmergencia,
 * src/hardness3/prog/est/est009/grid.php:2615), de serviço (est009GridServicosEmergencia, 2842) e a produzir
 * (est017GridProducaoEmergencia, est017/grid.php:154). Ficam de fora a edição de embalagem e de quantidade
 * mínima, o contador, a cor do pré-cadastro, o ícone de custo e o disponível para montagem (callbacks).
 */
final class Faltas
{
    /** As abas do S.R.M. depois de Cotação e Compras (srm001/tab.php:139-147); cada tela tem a sua chave da C031. */
    public const ABAS = array(
        'montagensemergencia' => array('rotulo' => 'Montagens Emergência', 'tela' => 'est/montagensemergencia'),
        'servicosemergencia' => array('rotulo' => 'Serviços Emergência', 'tela' => 'est/servicosemergencia'),
        'producaoemergencia' => array('rotulo' => 'Produção Emergência', 'tela' => 'est/producaoemergencia'),
    );

    private const RESERVA = 'if(T006_Quantidade_Estoque>0,T006_Quantidade_Estoque,0)';
    /** est017/grid.php:179. */
    public const FALTA_PRODUZIR = '(T006_Quantidade-' . self::RESERVA . '-T006_Quantidade_OP)';

    /** O que está em montagem não cancelada (est009/grid.php:2657). */
    private const EM_MONTAGEM = '(SELECT SUM(T048_Quantidade) FROM T048 LEFT JOIN T047 ON T047_Id=T048_T047_Id WHERE T048_D049_Id = D049_Id'
        . " AND T047_C004_Id = D009_C004_Id AND (T047_Flag_Status != 'A' OR T047_Flag_Status IS NULL))";

    /** est009/grid.php:2619-2704. */
    public static function montagens(Contexto $contexto): Definicao
    {
        $grade = self::base($contexto)
            ->onde('(' . self::RESERVA . '+T006_Quantidade_OC+IFNULL(' . self::EM_MONTAGEM . ',0)) < T006_Quantidade')
            ->onde("D049_Flag_Tipo = 'MT'");
        self::produto($grade)
            ->coluna('(T006_Quantidade-' . self::RESERVA . '-IFNULL(' . self::EM_MONTAGEM . ',0)-T006_Quantidade_OC) as Falta', 'Falta', Estoque::numero(2))
            ->coluna("IF(T006_Flag_Gerar_Cotacao = 'S', 'Sim', '') as Cotar", 'Cotar', array('estreita' => true));
        self::saldos($grade)
            ->coluna(self::EM_MONTAGEM . ' as Aguardando_Montagem', 'Aguard. mont.', Estoque::numero(2))
            ->coluna('D009_Quantidade_Estoque_Fora', 'Estq. fora', Estoque::numero(2))
            ->coluna('T006_Observacao_Compra', 'Observação');
        return self::filtros(self::pedido($grade))->definicao();
    }

    /** est009/grid.php:2846-2932. */
    public static function servicos(Contexto $contexto): Definicao
    {
        $grade = self::base($contexto)
            ->onde('(' . self::RESERVA . '+T006_Quantidade_OC) < T006_Quantidade')
            ->onde("D049_Flag_Tipo = 'MD'");
        self::produto($grade)
            ->coluna('(T006_Quantidade-' . self::RESERVA . '-T006_Quantidade_OC) as Falta', 'Falta', Estoque::numero(2));
        self::saldos($grade)
            ->coluna('D009_Quantidade_Estoque_Fora', 'Estq. fora', Estoque::numero(2))
            ->coluna('T006_Observacao_Compra', 'Observação')
            // O legado não limita: com mais de um item na D042 a grade inteira falha.
            ->coluna("(SELECT CONCAT(Base.D001_Codigo_Produto,' - ',SUBSTRING(Base.D001_Descricao_Produto,1,12)) FROM D042"
                . ' LEFT JOIN D049 AS Sub ON Sub.D049_Id=D042_D049_Id_Itens LEFT JOIN D001 AS Base ON Base.D001_Id=Sub.D049_D001_Id'
                . ' WHERE D042_D049_Id = D009_D049_Id ORDER BY D042_Id LIMIT 1) as Produto_Base', 'Produto base');
        return self::filtros(self::pedido($grade))->definicao();
    }

    /** est017/grid.php:158-236. */
    public static function producao(Contexto $contexto): Definicao
    {
        $grade = self::base($contexto)
            ->onde('(' . self::RESERVA . '+T006_Quantidade_OP) < T006_Quantidade')
            ->onde("D049_Flag_Tipo IN ('PD', 'IN')")
            ->coluna('T006_Id', 'Item', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('substr(vendedor.C007_Primeiro_Nome,1,10) as Vendedor', 'Vendedor', array('estreita' => true))
            ->coluna('T006_Codigo_Produto', 'Código', array('estreita' => true))
            ->coluna('D001_Descricao_Produto', 'Descrição', array('titulo' => true))
            ->coluna('substr(D082_Marca,1,12) as Marca', 'Marca', array('estreita' => true))
            ->coluna('D037_Unidade', 'UN', array('estreita' => true))
            ->coluna('T006_Quantidade', 'Qtde', Estoque::numero(2))
            ->coluna(self::FALTA_PRODUZIR . ' as Falta', 'Falta', Estoque::numero(2))
            ->coluna("IF(T006_Flag_Gerar_Producao = 'S', 'Sim', '') as Produzir", 'Produzir', array('estreita' => true))
            ->coluna('T006_Quantidade_Estoque', 'Estq. reserv.', Estoque::numero(2))
            ->coluna('D009_Quantidade_Estoque', 'Estq. físico', Estoque::numero(2))
            ->coluna('D009_Quantidade_Estoque_Liquido', 'Estq. líquido', Estoque::numero(2))
            ->coluna('D009_Quantidade_Estoque_Loja', 'Estq. loja', Estoque::numero(2))
            ->coluna('T006_Quantidade_OP', 'OP', Estoque::numero(2))
            ->coluna('D009_Quantidade_Estoque_Fora', 'Estq. fora', Estoque::numero(2))
            ->coluna('D049_Quantidade_Embalagem_Compra', 'Embalagem', Estoque::numero(2))
            ->coluna('D049_Quantidade_Minima_Compra', 'Qtde mín.', Estoque::numero(2))
            ->coluna('T006_Observacao_Compra', 'Observação')
            ->coluna('T003_Id', 'Orç.', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T005_Id', 'Ped.', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T005_Data_Emissao', 'Data pedido', array('estreita' => true))
            ->coluna('substr(Cliente.D024_Nome_Empresa,1,25) as Cliente', 'Cliente')
            ->coluna('Date_add(T005_Data_Emissao, interval T006_Observacao_Entrega day) as Previsao', 'Previsão', array('estreita' => true));
        return self::filtros($grade)->definicao();
    }

    /** As primeiras colunas de Montagens e Serviços (est009/grid.php:2626-2639 e 2853-2865). */
    private static function produto(Construtor $grade): Construtor
    {
        return $grade
            ->coluna('T006_Id', 'Item', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('substr(vendedor.C007_Primeiro_Nome,1,10) as Vendedor', 'Vendedor', array('estreita' => true))
            ->coluna('T006_Codigo_Produto', 'Código', array('estreita' => true))
            ->coluna('D049_Modelo', 'Sub-item', array('estreita' => true))
            ->coluna('D001_Descricao_Produto', 'Descrição', array('titulo' => true))
            ->coluna('substr(D082_Marca,1,12) as Marca', 'Marca', array('estreita' => true))
            ->coluna('T006_Quantidade', 'Qtde', Estoque::numero(2));
    }

    private static function saldos(Construtor $grade): Construtor
    {
        return $grade
            ->coluna('D049_Quantidade_Embalagem_Compra', 'Embalagem', Estoque::numero(2))
            ->coluna('D049_Quantidade_Minima_Compra', 'Qtde mín.', Estoque::numero(2))
            ->coluna('T006_Quantidade_Estoque', 'Estq. reserv.', Estoque::numero(2))
            ->coluna('D009_Quantidade_Estoque', 'Estq. físico', Estoque::numero(2))
            ->coluna('D009_Quantidade_Estoque_Liquido', 'Estq. líquido', Estoque::numero(2))
            ->coluna('D009_Quantidade_Estoque_Loja', 'Estq. loja', Estoque::numero(2))
            ->coluna('T006_Quantidade_OC', 'OC', Estoque::numero(2));
    }

    private static function pedido(Construtor $grade): Construtor
    {
        return $grade
            ->coluna('substr(comprador.C007_Primeiro_Nome,1,10) as Comprador', 'Comprador', array('estreita' => true))
            ->coluna('D037_Unidade', 'UN', array('estreita' => true))
            ->coluna('T006_Valor_Preco_Unitario', 'Preço', Estoque::numero(4))
            ->coluna('T003_Id', 'Orç.', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T005_Id', 'Ped.', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T005_Data_Emissao', 'Data', array('estreita' => true))
            ->coluna('substr(Cliente.D024_Nome_Empresa,1,25) as Cliente', 'Cliente');
    }

    /** Os JOINs e as condições que as grades têm em comum (est017/grid.php:211-236; est009/grid.php:2675-2704 e 2903-2932). */
    private static function base(Contexto $contexto): Construtor
    {
        return Construtor::de('T006')
            ->juntar('LEFT JOIN D009 on D009_Id=T006_D009_Id')
            ->juntar('LEFT JOIN D049 on D049_Id=D009_D049_Id')
            ->juntar('LEFT JOIN D001 on D001_Id=D049_D001_Id')
            ->juntar('LEFT JOIN D082 on D082_Id=D049_D082_Id')
            ->juntar('LEFT JOIN D037 on D037_Id=T006_D037_Id')
            ->juntar('LEFT JOIN T005 ON T005_Id=T006_T005_Id')
            ->juntar('LEFT JOIN T003 ON T003_Id=T005_T003_Id')
            ->juntar('LEFT JOIN D024 as Cliente ON T005_D024_Id=Cliente.D024_Id')
            ->juntar('LEFT JOIN T219 ON T006_Id=T219_T006_Id')
            ->juntar('LEFT JOIN T218 ON T218_Id=T219_T218_Id')
            ->juntar('LEFT JOIN C007 AS vendedor ON vendedor.C007_Id=T005_C007_Id_Vendedor_Interno')
            ->juntar('LEFT JOIN C007 AS comprador ON comprador.C007_Id=D009_C007_Id_Comprador')
            ->onde('D009_C004_Id = ' . $contexto->empresa)
            ->onde("(T005_Flag_Status = 0 OR T005_Flag_Status = '' OR T005_Flag_Status = 14)")
            ->onde('IF(IFNULL(T006_C004_Id_Estoque,0) > 0, T006_C004_Id_Estoque, T005_C004_Id) = T005_C004_Id')
            ->agrupar('T006_Id')
            ->ordenar('T006_Id DESC');
    }

    /** est017/grid.php:242-256. */
    private static function filtros(Construtor $grade): Construtor
    {
        return $grade
            ->filtro('comprador.C007_Primeiro_Nome', 'Comprador')
            ->filtro('D001_Codigo_Produto', 'Código', 'texto', true)
            ->filtro('D001_Descricao_Produto', 'Descrição', 'texto', true)
            ->filtro('D082_Marca', 'Marca')
            ->filtro('vendedor.C007_Primeiro_Nome', 'Vendedor')
            ->filtro('(ifnull(T219_T218_Id[[VIRGULA]]0))', 'Cotação')
            ->filtro('D009_Quantidade_Estoque', 'Estq. físico', 'numero')
            ->filtro('D009_Quantidade_Estoque_Liquido', 'Estq. líquido', 'numero')
            ->filtro('D009_Quantidade_Estoque_Loja', 'Estq. loja', 'numero')
            ->filtro('D009_Quantidade_Estoque_Fora', 'Estq. fora', 'numero')
            ->filtro('D009_Quantidade_OC', 'Qtde OC', 'numero')
            ->filtro('T005_Data_Emissao', 'Emissão pedido', 'data')
            ->filtro('T218_Data_Emissao', 'Emissão cotação', 'data');
    }
}
