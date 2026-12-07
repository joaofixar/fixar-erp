<?php

namespace Fx\Prog\Cad\Certificadoprodutos;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** O cad007GridItensDocumento (src/hardness3/prog/cad/cad007/grid.php:160-200). */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T303')
            ->juntar('left join D001 on D001_Id=T303_D001_Id')
            ->coluna('T303_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D001_Codigo_Produto', 'Código')
            ->coluna('D001_Descricao_Produto', 'Descrição')
            ->definicao();
    }
}
