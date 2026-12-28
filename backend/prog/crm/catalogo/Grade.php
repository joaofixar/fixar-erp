<?php

namespace Fx\Prog\Crm\Catalogo;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Literal;

/**
 * O catálogo da bancada (crm001GridCatalogo, grid.php:4457-4610): produto da empresa, ativo,
 * com o D009_Id na chave para o Gerar Orçamento.
 */
final class Grade
{
    public static function definicao(Contexto $contexto): Definicao
    {
        $empresa = (string) $contexto->empresa;
        if (ctype_digit($empresa) !== true) {
            $empresa = '0';
        }
        $grade = Construtor::de('D001')
            ->juntar('left join D049 on D049_D001_Id=D001_Id')
            ->juntar('left join D009 on D009_D049_Id=D049_Id')
            ->onde('(D009_C004_Id=' . Literal::texto($empresa) . ' or D009_Id is null)')
            ->onde("(D001_Flag_Ativo != 'N' or D001_Flag_Ativo is null)")
            ->agrupar('D009_Id')
            ->ordenar('D001_Codigo_Produto')
            ->coluna('D009_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D001_Codigo_Produto', 'Código', array('estreita' => true))
            ->coluna('D001_Descricao_Produto', 'Descrição', array('titulo' => true))
            ->coluna('D009_Quantidade_Estoque_Liquido', 'Líquido', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('D009_Preco_1', 'Preço 1', array('tipo' => 'numero', 'colunaCasasDecimais' => 2, 'estreita' => true))
            ->filtro('D001_Codigo_Produto', 'Código', rapida: true)
            ->filtro('D001_Descricao_Produto', 'Descrição', rapida: true);
        if ($contexto->configuracao('SeparaProdutoPorEmpresa') === 'S') {
            $grade->onde('(IFNULL(D001_C004_Id,0) = 0 OR D001_C004_Id = ' . Literal::texto($empresa) . ')');
        }
        return $grade->definicao();
    }
}
