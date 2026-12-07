<?php

namespace Fx\Prog\Cad\Cad007;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * O cad007grid01 (src/hardness3/prog/cad/cad007/grid.php:25-91). Os produtos são os da T303 ou,
 * no certificado antigo, o da T140_D001_Id. Excluir e Abrir saem da linha: ficam na ficha.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T140')
            ->juntar('left join D024 on D024_Id=T140_D024_Id')
            ->juntar('left join T303 on T140_Id=T303_T140_Id')
            ->juntar('left join D001 as D0011 on D0011.D001_Id=T303_D001_Id')
            ->juntar('left join D001 as D0012 on D0012.D001_Id=T140_D001_Id')
            ->agrupar('T140_Id')
            ->coluna('T140_Id', 'Id', array('chavePrimaria' => true, 'estreita' => true))
            ->coluna('T140_Tipo_Certificado', 'Tipo')
            ->coluna('T140_Certificadora', 'Certificadora')
            ->coluna('T140_Data_Emissao', 'Emissão', array('tipo' => 'data'))
            ->coluna('T140_Data_Validade', 'Validade', array('tipo' => 'data'))
            ->coluna("ifnull(group_concat(concat(D0011.D001_Codigo_Produto,' - ',D0011.D001_Descricao_Produto) SEPARATOR ', '),concat(D0012.D001_Codigo_Produto,' - ',D0012.D001_Descricao_Produto)) as produto", 'Produtos')
            ->coluna('D024_Nome_Fantasia', 'Fornecedor')
            ->coluna("IF(T140_Link != '', T140_Link, T140_Nome_Arquivo) as arquivo", 'Arquivo')
            ->filtro('T140_Tipo_Certificado', 'Tipo')
            ->filtro('T140_Certificadora', 'Certificadora')
            ->filtro('T140_Data_Emissao', 'Emissão', 'data')
            ->filtro('T140_Data_Validade', 'Validade', 'data')
            ->filtro('D0011.D001_Descricao_Produto', 'Produto')
            ->filtro('D024_Nome_Fantasia', 'Fornecedor')
            ->definicao();
    }
}
