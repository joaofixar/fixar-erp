<?php

namespace Fx\Prog\Est\Produtosdascotacoesdofornecedor;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Cotacoes\Grade as DasCotacoes;

/**
 * O srm001GridProdutosCotacaoFornecedor (src/hardness3/prog/srm/srm001/grid.php:948-1221): os produtos
 * cotados do fornecedor, sem o filtro de vendedor nem filtro obrigatório. O legado não filtra a
 * empresa (só D024_Id); aqui fica na empresa da sessão, como o resto do S.R.M. (ticket 01).
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return DasCotacoes::dosProdutos(Construtor::de('T219'))
            ->juntar('left join C007 as Comprador on Comprador.C007_Id=T218_C007_Id_Vendedor_Interno')
            ->onde('T218_C004_Id = ' . $contexto->empresa)
            ->definicao();
    }
}
