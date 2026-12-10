<?php

namespace Fx\Prog\Cad\Perfilemail;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** Os perfis de e-mail (D202), legado cad030PerfilEmail (prog/cad/cad030/grid.php:886-960). */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D202')
            ->juntar('LEFT JOIN C044 ON D202.D202_C044_Id = C044.C044_Id')
            ->juntar('LEFT JOIN C021 ON D202.D202_C021_Id = C021.C021_Id')
            ->juntar('LEFT JOIN C007 ON D202.D202_C007_Id = C007.C007_Id')
            ->ordenar('C044_Descricao, C007_Id, C021_Id')
            ->coluna('D202_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('C044_Descricao', 'Descrição', array('titulo' => true))
            ->coluna('C044_Observacao', 'Observação')
            ->coluna('C021_Nome_Perfil', 'Perfil Usuário')
            ->coluna('C007_Nome', 'Usuário')
            ->filtro('C044_Descricao', 'Descrição')
            ->filtro('C021_Nome_Perfil', 'Perfil Usuário')
            ->filtro('C007_Nome', 'Usuário')
            ->definicao();
    }
}
