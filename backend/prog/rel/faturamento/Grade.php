<?php

namespace Fx\Prog\Rel\Faturamento;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Ven\Crm\Carteira;

/**
 * As notas não canceladas com CFOP de venda e sem devolução, somadas por dimensão. O vendedor de
 * fato só vê os clientes da carteira dele (o legado não recorta), e a linha sem UF conta clientes,
 * produtos e quantidade (no legado saem zerados: a subconsulta compara nulo com nulo, grid.php:467).
 *
 * O valor é o total da nota, menos em duas abas, como no legado: Perfil soma preço, frete, IPI e ST
 * dos itens (grid.php:352) e Departamento soma só o preço dos itens.
 */
final class Grade implements Parte
{
    /** Cada nota vem uma vez sozinha (0) e uma vez com os itens (1): o total dela não se repete por item. */
    private const PARTES = 'INNER JOIN (SELECT 0 AS Item UNION ALL SELECT 1) Parte';
    private const ITENS = 'LEFT JOIN T008 ON Parte.Item = 1 AND T008_T007_Id = T007_Id';
    private const VALOR = 'SUM(IF(Parte.Item = 0, T007_Valor_Total, 0))';

    private const NUMERO = array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 0);
    private const DECIMAL = array('colunaCasasDecimais' => 2) + self::NUMERO;

    /** Chave do nível => a coluna que agrupa, a que mostra e o rótulo. */
    private const NIVEIS = array(
        'departamento' => array('C008_Id', 'C008_Tipo', 'Departamento'),
        'setor' => array('D060_Id', 'D060_Descricao_Grupo', 'Setor'),
        'grupo' => array('D003_Id', 'D003_Nome_Linha', 'Grupo'),
        'subgrupo' => array('D002_Id', 'D002_Descricao_Produto', 'Subgrupo'),
    );

    public function definicao(Contexto $contexto): Definicao
    {
        return self::data($contexto, '');
    }

    private static function data(Contexto $contexto, mixed $agrupar): Definicao
    {
        // A chave ordena; o mês que aparece (11/2026) não serve para ordenar.
        [$chave, $mostra, $rotulo] = match ($agrupar) {
            'mes' => array("DATE_FORMAT(T007_Data_Emissao, '%Y-%m')", "DATE_FORMAT(T007_Data_Emissao, '%m/%Y') as Mes", 'Mês'),
            'ano' => array('YEAR(T007_Data_Emissao)', 'YEAR(T007_Data_Emissao) as Ano', 'Ano'),
            default => array('T007_Data_Emissao', 'T007_Data_Emissao', 'Emissão'),
        };
        $grade = self::notas($contexto)
            ->juntar(self::PARTES)
            ->juntar(self::ITENS)
            ->agrupar($chave)
            ->ordenar($chave)
            ->coluna($chave . ' as Chave', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna($mostra, $rotulo, array('titulo' => true, 'colunaOrdenar' => $agrupar !== 'mes'));
        return self::medidas($grade, self::VALOR)
            ->parametro('Agrupar', 'Agrupar por', opcoes: array('mes' => 'Mês', 'ano' => 'Ano'), todos: 'Dia')
            ->conforme(static fn (array $valores): Definicao => self::data($contexto, $valores['Agrupar'] ?? ''))
            ->definicao();
    }

    /** O perfil do vendedor da nota na empresa dela. */
    public static function perfil(Contexto $contexto): Definicao
    {
        $grade = self::notas($contexto)
            ->juntar(self::PARTES)
            ->juntar(self::ITENS)
            ->juntar('LEFT JOIN C019 ON C019_C007_Id = C007_Id AND C019_C004_Id = T007_C004_Id')
            ->juntar('LEFT JOIN C021 ON C021_Id = C019_C021_Id');
        return self::ranking($grade, 'C021_Id', 'C021_Nome_Perfil', 'Perfil', 'SUM(T008_Valor_Total_Preco + T008_Valor_Total_Frete + T008_Valor_IPI + T008_Valor_ICMS_Substituicao_Retencao)');
    }

    /** A UF do cadastro do cliente, não a gravada na nota (grid.php:415). */
    public static function uf(Contexto $contexto): Definicao
    {
        $grade = self::notas($contexto)
            ->juntar(self::PARTES)
            ->juntar(self::ITENS)
            ->juntar('LEFT JOIN D024 ON D024_Id = T007_D024_Id')
            ->juntar('LEFT JOIN D018 ON D018_Id = D024_D018_Id');
        return self::ranking($grade, 'D018_Id', 'D018_UF', 'UF', self::VALOR);
    }

    /** Só nesta aba o legado exige CFOP de venda também no item (grid.php:257). */
    public static function vendedor(Contexto $contexto): Definicao
    {
        $grade = self::notas($contexto)
            ->juntar(self::PARTES)
            ->juntar('LEFT JOIN (T008 INNER JOIN D006 AS Cfop_Item ON Cfop_Item.D006_Id = T008_D006_Id'
                . " AND Cfop_Item.D006_Flag_Venda_Compra_Outros = 'V' AND Cfop_Item.D006_Flag_Devolucao = 'N')"
                . ' ON Parte.Item = 1 AND T008_T007_Id = T007_Id');
        return self::ranking($grade, 'T007_C007_Id_Vendedor_Interno', 'C007_Primeiro_Nome', 'Vendedor', self::VALOR);
    }

    /**
     * O legado mistura os quatro níveis na mesma lista e mostra o valor na coluna da quantidade
     * (grid.php:638: falta a quantidade na linha); aqui se escolhe o nível.
     */
    public static function departamento(Contexto $contexto, mixed $agrupar = ''): Definicao
    {
        $nivel = is_string($agrupar) && isset(self::NIVEIS[$agrupar]) ? $agrupar : 'subgrupo';
        $niveis = array_slice(self::NIVEIS, 0, (int) array_search($nivel, array_keys(self::NIVEIS), true) + 1);
        $chaves = array_column($niveis, 0);
        $valor = 'SUM(T008_Valor_Total_Preco)';
        $grade = self::notas($contexto)
            ->juntar('INNER JOIN T008 ON T008_T007_Id = T007_Id')
            ->juntar('LEFT JOIN D009 ON D009_Id = T008_D009_Id')
            ->juntar('LEFT JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('LEFT JOIN D001 ON D001_Id = D049_D001_Id')
            ->juntar('LEFT JOIN D002 ON D002_Id = D001_D002_Id')
            ->juntar('LEFT JOIN D003 ON D003_Id = D001_D003_Id')
            ->juntar('LEFT JOIN D060 ON D060_Id = D001_D060_Id')
            ->juntar('LEFT JOIN C008 ON C008_Id = D001_C008_Id')
            ->agrupar(implode(', ', $chaves))
            ->ordenar($valor . ' DESC, ' . implode(', ', $chaves))
            ->coluna("CONCAT_WS('-', " . implode(', ', array_map(static fn (string $chave): string => "IFNULL({$chave}, 0)", $chaves)) . ') as Chave', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false));
        foreach ($niveis as $chave => [, $nome, $rotulo]) {
            $grade->coluna($nome, $rotulo, array('titulo' => $chave === $nivel));
        }
        return self::percentual(self::vendido($grade, $valor), $valor)
            ->parametro('Agrupar', 'Agrupar por', opcoes: array('grupo' => 'Grupo', 'setor' => 'Setor', 'departamento' => 'Departamento'), todos: 'Subgrupo')
            ->conforme(static fn (array $valores): Definicao => self::departamento($contexto, $valores['Agrupar'] ?? ''))
            ->definicao();
    }

    private static function notas(Contexto $contexto): Construtor
    {
        return Construtor::de('T007')
            ->juntar('INNER JOIN D006 ON D006.D006_Id = T007_D006_Id')
            ->juntar('LEFT JOIN C007 ON C007_Id = T007_C007_Id_Vendedor_Interno')
            ->onde("D006.D006_Flag_Venda_Compra_Outros = 'V' AND D006.D006_Flag_Devolucao = 'N' AND T007_Flag_Cancelada <> 'S'")
            ->onde(Carteira::filtro($contexto, 'T007_D024_Id') ?? '')
            ->filtroObrigatorio()
            ->filtro('T007_Data_Emissao', 'Data', 'data')
            ->filtroEscolha('T007_Flag_Expedicao', 'Expedição', array('1' => 'Comercial', '2' => 'Balcão'), 'Todos')
            ->filtro('C007_Primeiro_Nome', 'Vendedor')
            ->filtroEscolha('T007_C004_Id', 'Empresa', array((string) $contexto->empresa => 'Atual'), 'Todas');
    }

    /** A dimensão com a participação de cada linha, da maior para a menor. */
    private static function ranking(Construtor $grade, string $chave, string $nome, string $rotulo, string $valor): Definicao
    {
        $grade->agrupar($chave)
            ->ordenar("{$valor} DESC, {$chave}")
            ->coluna("IFNULL({$chave}, 0) as Chave", 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna($nome, $rotulo, array('titulo' => true));
        return self::percentual(self::medidas($grade, $valor), $valor)->definicao();
    }

    private static function medidas(Construtor $grade, string $valor): Construtor
    {
        return self::vendido($grade->coluna('COUNT(DISTINCT T007_Id) as Notas', 'Notas emitidas', self::NUMERO + array('colunaTotal' => true)), $valor, true);
    }

    private static function vendido(Construtor $grade, string $valor, bool $somaItens = false): Construtor
    {
        return $grade->coluna('COUNT(DISTINCT T007_D024_Id) as Clientes', 'Clientes atendidos', self::NUMERO)
            ->coluna('COUNT(DISTINCT T008_D009_Id) as Itens', 'Produtos vendidos', self::NUMERO + array('colunaTotal' => $somaItens))
            ->coluna('IFNULL(SUM(T008_Quantidade), 0) as Quantidade', 'Quantidade vendida', self::DECIMAL)
            ->coluna("IFNULL({$valor}, 0) as Valor", 'Valor total', self::DECIMAL);
    }

    private static function percentual(Construtor $grade, string $valor): Construtor
    {
        return $grade->coluna("{$valor} / SUM({$valor}) OVER () * 100 as Percentual", '%', self::DECIMAL + array('colunaTotal' => false));
    }
}
