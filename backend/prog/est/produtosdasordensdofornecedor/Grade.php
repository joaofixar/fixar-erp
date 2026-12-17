<?php

namespace Fx\Prog\Est\Produtosdasordensdofornecedor;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Ordens\Grade as Ordens;

/**
 * O srm001GridProdutosOrdensComprasFornecedor (src/hardness3/prog/srm/srm001/grid.php:1345-1548): os
 * itens das OCs do fornecedor na empresa, sem o filtro de vendedor nem o DIFAL, status, pedidos e
 * locação da lista dos produtos. As colunas de custo só com a alçada 4, como no legado.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        $grade = Ordens::dosProdutos(Construtor::de('T225'), $contexto)
            // srm001/grid.php:1433-1434.
            ->onde('T224_C004_Id = ' . $contexto->empresa)
            ->agrupar('T225_Id');
        return Ordens::custos($grade, $contexto, difal: false)->definicao();
    }
}
