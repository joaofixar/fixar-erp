<?php

namespace Fx\Prog\Fis\Ncmgrupo;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T025')
            ->juntar('left join D005 on D005_Id=T025_D005_Id')
            ->juntar('left join D002 on D002_Id=T025_D002_Id')
            ->juntar('left join D015 on D015_Id=T025_D015_Id')
            ->ordenar('D005_Classificacao_Fiscal')
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            ->coluna('T025_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D005_Classificacao_Fiscal', 'Class. Fiscal')
            ->coluna('T025_D002_Id', 'IdSubgrupo', array('colunaExibir' => false))
            ->coluna('D002_Descricao_Produto', 'Subgrupo')
            ->coluna('T025_D015_Id', 'IdAplicação', array('colunaExibir' => false))
            ->coluna('D015_Nome_Grupo', 'Aplicação')
            ->filtro('D005_Classificacao_Fiscal', 'Classificação Fiscal')
            ->filtro('D002_Descricao_Produto', 'Subgrupo')
            ->filtro('D015_Nome_Grupo', 'Aplicação')
            // A mesma lupa da ficha (T025_D024_Id): escolhe o fornecedor em vez de digitar o id.
            ->filtroBusca('T025_D024_Id', 'Fornecedor', 'cad/fornecedores')
            ->definicao();
    }
}
