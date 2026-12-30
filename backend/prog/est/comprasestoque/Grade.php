<?php

namespace Fx\Prog\Est\Comprasestoque;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * M1 (est009GridComprasEstoque, src/hardness3/prog/est/est009/grid.php:11-765) e M4
 * (est009GridComprasEstoqueEmpresas, 766-1093): os produtos do estoque com a sugestão de compra. O M4 é o
 * M1 de todas as empresas ativas, e nele a quantidade a comprar só se consulta. Ficam de fora a foto, a coluna de fornecedores e o ícone de custo, que o
 * legado monta por callback, a cor da linha e o clique que abre o produto em todas as empresas.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        $grade = self::juntar(Construtor::de('D009'))
            ->juntar('left join D009A on D009A_D009_Id = D009_Id')
            // grid.php:151-155.
            ->onde('D009_C004_Id = ' . $contexto->empresa)
            ->onde("D001_Flag_Ativo = 'S'")
            ->onde("D009A_Flag_Pertence_Empresa != 'N'");
        return self::filtros(self::colunas(self::separaPorEmpresa($grade, $contexto), $contexto, empresa: false), 'texto')->definicao();
    }

    /** M4: o mesmo produto em todas as empresas ativas (grid.php:896-899). */
    public static function empresas(Contexto $contexto): Definicao
    {
        $grade = self::juntar(Construtor::de('D009'))
            ->juntar('left join C004 on C004_Id = D009_C004_Id')
            ->onde("D001_Flag_Ativo = 'S'")
            ->onde("C004_Flag_Ativo = 'S'");
        // O Código do M4 filtra por igualdade (grid.php:966).
        return self::filtros(self::colunas(self::separaPorEmpresa($grade, $contexto), $contexto, empresa: true), 'numero')->definicao();
    }

    /**
     * As compras internacionais (est019GridComprasEstoque, est019/grid.php:12-420): o M1 dos importados, com a descrição em
     * inglês, a origem e a quantidade orçada. A quantidade a comprar se edita na lista.
     */
    public static function internacional(Contexto $contexto): Definicao
    {
        $grade = self::juntar(Construtor::de('D009'))
            ->juntar('left join D009A on D009A_D009_Id = D009_Id')
            ->onde('D009_C004_Id = ' . $contexto->empresa)
            ->onde("D001_Flag_Ativo = 'S'");
        return self::filtros(self::colunas(self::separaPorEmpresa(self::importados($grade, $contexto), $contexto), $contexto, empresa: false, internacional: true), 'texto')
            ->filtro('D049_Origem_Mercadoria', 'Origem')
            ->definicao();
    }

    public const IMPORTADOS = 'D049_Origem_Mercadoria IN (1, 2, 6, 7)';

    /** O recorte de importado (est019/grid.php:32-35), que a C031 listarItensNacionais tira. */
    public static function importados(Construtor $grade, Contexto $contexto): Construtor
    {
        return $contexto->configuracao('listarItensNacionais') === 'S' ? $grade : $grade->onde(self::IMPORTADOS);
    }

    /** O produto pode ser de uma empresa só (C031 SeparaProdutoPorEmpresa, grid.php:25-29). */
    public static function separaPorEmpresa(Construtor $grade, Contexto $contexto): Construtor
    {
        return $contexto->configuracao('SeparaProdutoPorEmpresa') === 'S'
            ? $grade->onde('IF(D001_C004_Id > 0, D001_C004_Id = ' . $contexto->empresa . ', 1 = 1)')
            : $grade;
    }

    /** Os JOINs do M1 e do M4 (grid.php:131-155). */
    private static function juntar(Construtor $grade): Construtor
    {
        return $grade
            ->juntar('left join D049 on D049_Id=D009_D049_Id')
            ->juntar('left join D001 on D001_Id=D049_D001_Id')
            ->juntar('left join D082 on D082_Id=D049_D082_Id')
            ->juntar('left join D083 on D083_D049_Id=D049_Id')
            ->juntar('left join D037 on D037_Id=D001_D037_Id')
            ->juntar('left join C008 on C008_Id=D001_C008_Id')
            ->juntar('left join D003 on D003_Id=D001_D003_Id')
            ->juntar('left join D060 on D001_D060_Id=D060_Id')
            ->juntar('left join D002 on D001_D002_Id=D002_Id')
            ->juntar('left join T001 on T001_Id=D009_T001_Id')
            ->juntar('left join D024 as ultimaCompra on ultimaCompra.D024_Id = T001_D024_Id')
            ->juntar("left join C007 on (C007_Id=D009_C007_Id_Comprar and D009_Flag_Cotar='S') or C007_Id=D009_C007_Id_Comprador")
            ->juntar('left join T066 on T066_D009_Id=D009_Id')
            ->juntar('left join D004 on D004_Id=T066_D004_Id')
            ->juntar('left join T241 on T241_D001_Id=D001_Id')
            ->juntar('left join D024 as fornecedor on fornecedor.D024_Id=T241_D024_Id')
            ->agrupar('D009_Id')
            ->ordenar('D001_Codigo_Produto');
    }

    /** As colunas do M1 (grid.php:47-120); o M4 tem a Empresa, o Vendido antes do mínimo e nunca o
     * máximo (grid.php:819-831). */
    private static function colunas(Construtor $grade, Contexto $contexto, bool $empresa, bool $internacional = false): Construtor
    {
        $grade
            ->coluna('D009_Id', 'Item', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D049_Flag_Curva_ABC', 'C', array('estreita' => true))
            ->coluna('D001_Codigo_Produto', 'Código', array('estreita' => true))
            ->coluna('D001_Descricao_Produto', 'Descrição', array('titulo' => true));
        if ($internacional) {
            $grade->coluna('D001_Descricao_Ingles', 'Descrição inglês')
                ->coluna('D049_Origem_Mercadoria', 'Orig.', array('estreita' => true))
                ->coluna('D009A_Quantidade_Orcada', 'Qtde orçada', self::numero(2));
        }
        $grade
            ->coluna('D049_Modelo', 'Sub-item', array('estreita' => true))
            ->coluna('substr(D082_Marca,1,12) as Marca', 'Marca', array('estreita' => true))
            ->coluna('D049_Flag_Tipo', 'TP', array('estreita' => true))
            ->coluna('D037_Unidade', 'UN', array('estreita' => true));
        if ($empresa) {
            $grade->coluna('C004_Nome_Abreviado', 'Empresa', array('estreita' => true));
        }
        $grade
            ->coluna('D009_Quantidade_Comprar_Calculada', 'Sugestão', self::numero(2))
            ->coluna('D009_Quantidade_Compra_Emergencia', 'Emergência', self::numero(2))
            ->coluna('D009_Quantidade_Comprar', 'Qtde comprar', self::numero(2) + ($empresa ? array() : array('colunaEditar' => true)));
        // A internacional gera das linhas marcadas, sem a marca de cotar.
        if (!$internacional) {
            $grade->coluna(self::COTAR, 'Cotar', array('estreita' => true));
        }
        $grade
            ->coluna('D049_Quantidade_Embalagem_Compra', 'Embalagem', self::numero(2))
            ->coluna('D049_Quantidade_Minima_Compra', 'Compra mínima', self::numero(2));
        self::estoques($grade);
        if ($empresa) {
            $grade->coluna('D009_Quantidade_Consumo', 'Vendido', self::numero(2));
        }
        $grade->coluna('D009_Quantidade_Minima_Estoque', 'Estq. mínimo', self::numero(2));
        // O máximo só aparece quando o estoque mínimo e máximo não é calculado (grid.php:46 e 88).
        if (!$empresa && $contexto->configuracao('calculaEstoqueMinimoMaximoProduto') === 'N') {
            $grade->coluna('D009_Quantidade_Maxima_Estoque', 'Estq. máximo', self::numero(2));
        }
        if (!$empresa) {
            $grade->coluna('D009_Quantidade_Consumo', 'Vendido', self::numero(2));
        }
        return $grade
            ->coluna('D009_Frequencia_Venda', 'Freq.', self::numero(0))
            ->coluna('D009_Clientes_Consumo', 'Clientes', self::numero(0))
            ->coluna('D009_Frequencia_Venda_Meses', 'Freq. mês', self::numero(0))
            ->coluna('T001_Quantidade', 'Qtde últ. NF', self::numero(2))
            ->coluna('T001_Valor_Preco_Unitario', 'Preço NF', self::numero(5))
            ->coluna('datediff(curdate(),T001_Data_Lancamento) as Dias_NF', 'Dias NF', self::numero(0))
            ->coluna('T001_Descricao_Operacao', 'NF', array('estreita' => true))
            ->coluna('T001_Data_Lancamento', 'Data NF', array('estreita' => true))
            ->coluna('ultimaCompra.D024_Nome_Fantasia as NF_Fornecedor', 'NF fornecedor')
            ->coluna('D009_Meses_MMF', 'Meses MMF', self::numero(0))
            ->coluna('D009_Meses_Compra', 'Meses compra', self::numero(0))
            ->coluna('D009_Meses_Reposicao', 'Meses reposição', self::numero(0))
            ->coluna('D009_Data_Ultima_Venda', 'Últ. venda', array('estreita' => true))
            ->coluna('datediff(curdate(),D009_Data_Ultima_Venda) as Dias_Venda', 'Dias venda', self::numero(0))
            ->coluna('C007_Primeiro_Nome', 'Comprador')
            ->coluna('group_concat(distinct D004_Local) as Locacao', 'Locação')
            ->coluna('D001_Especificacoes', 'Especificações')
            ->coluna("IF(D049_Flag_Nao_Comprar = 'S', 'Sim', '') as Nao_Comprar", 'Não comprar', array('estreita' => true));
    }

    /** Os filtros do M1 e do M4 (grid.php:175-231), sem os escondidos. */
    private static function filtros(Construtor $grade, string $tipoCodigo): Construtor
    {
        return $grade
            // A busca da barra (F3) procura no código, na referência e na descrição.
            ->filtro('D001_Codigo_Produto', 'Código', $tipoCodigo, true)
            ->filtro('D001_Aplicacao, D083_Codigo_Produto_Fornecedor', 'Referência', 'texto', true)
            ->filtro('D001_Descricao_Produto', 'Descrição', 'texto', true)
            ->filtro('D082_Marca', 'Marca')
            ->filtro('C008_Tipo, C008_Id', 'Depto')
            ->filtro('D060_Descricao_Grupo, D060_Id', 'Setor')
            ->filtro('D003_Nome_Linha, D003_Id', 'Grupo')
            ->filtro('D002_Descricao_Produto, D002_Id', 'Sub-grupo')
            ->filtro('D009_Quantidade_Estoque', 'Estq. físico', 'numero')
            ->filtro('D009_Quantidade_Estoque_Liquido', 'Estq. líquido', 'numero')
            ->filtro('D009_Quantidade_Estoque_Loja', 'Estq. loja', 'numero')
            ->filtro('D009_Quantidade_OC', 'Qtde OC', 'numero')
            ->filtro('D009_Quantidade_Comprar_Calculada', 'Sugestão', 'numero')
            ->filtro('D009_Quantidade_Compra_Emergencia', 'Emergência', 'numero')
            ->filtro('D009_Frequencia_Venda', 'Frequência', 'numero')
            ->filtro('D009_Clientes_Consumo', 'Clientes', 'numero')
            ->filtro('D009_Flag_Cotar', 'Marcados')
            ->filtro('C007_Primeiro_Nome', 'Comprador')
            ->filtro('T001_Data_Lancamento', 'Data NF forn.', 'data')
            ->filtro('D009_Data_Ultima_Venda', 'Última venda', 'data')
            ->filtro('datediff(curdate(),D009_Data_Ultima_Venda)', 'Dias últ. venda', 'numero')
            ->filtro('D049_Quantidade_Embalagem_Compra', 'Embalagem')
            ->filtro('D004_Local', 'Locação')
            ->filtro('D049_Flag_Curva_ABC', 'Curva ABC')
            ->filtro('fornecedor.D024_Nome_Empresa, fornecedor.D024_Nome_Fantasia', 'Fornecedor')
            ->filtroEscolha('fornecedor.D024_Flag_Contribuinte', 'Tipo fornecedor', self::TIPOS_DE_FORNECEDOR, 'Todos')
            // O legado pergunta "Comprar?": Sim é não ter a marca de não comprar (grid.php:215-221).
            ->filtroEscolha('D049_Flag_Nao_Comprar', 'Comprar?', array('N' => 'Sim', 'S' => 'Não'), 'Todos')
            ->filtroEscolha('D001_Flag_Pre_Cadastro', 'Pré-cadastro', array('S' => 'Sim', 'N' => 'Não'), 'Todos')
            ->filtro('D009_Quantidade_Estoque_Tabela', 'Estq. tabela', 'numero')
            ->filtro('D009_Quantidade_Estoque_Fora', 'Estq. fora', 'numero')
            // grid.php:14-15.
            ->filtroObrigatorio();
    }

    /** O tipo do fornecedor nos filtros do est009 (grid.php:108-117 e os mesmos nas outras grades). */
    public const TIPOS_DE_FORNECEDOR = array(
        '0' => '0 - Não contribuinte', '1' => '1 - Consumidor final', '2' => '2 - Revenda',
        '3' => '3 - Produtor rural', '4' => '4 - Simples', '5' => '5 - Indústria',
    );

    /** Marcado para cotar (o checkbox do legado, validaCampoCotar). */
    public const COTAR = "IF(D009_Flag_Cotar = 'S', 'Sim', '') as Cotar";

    /** Os estoques que o M1, o M2 e o M4 mostram em sequência; o M2 calcula o de tabela por função. */
    public static function estoques(Construtor $grade, string $estoqueTabela = 'D009_Quantidade_Estoque_Tabela'): Construtor
    {
        return $grade
            ->coluna('D009_Quantidade_Estoque', 'Estq. físico', self::numero(2))
            ->coluna('D009_Quantidade_Estoque_Loja', 'Estq. loja', self::numero(2))
            ->coluna('D009_Quantidade_Estoque_Liquido', 'Estq. líquido', self::numero(2))
            ->coluna('D009_Quantidade_Estoque_Fora', 'Estq. fora', self::numero(2))
            ->coluna('D009_Quantidade_Estoque_Similar', 'Estq. similar', self::numero(2))
            ->coluna('D009_Quantidade_OC', 'Qtde OC', self::numero(2))
            ->coluna($estoqueTabela, 'Estq. tabela', self::numero(2));
    }

    public static function numero(int $casas): array
    {
        return array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => (string) $casas);
    }
}
