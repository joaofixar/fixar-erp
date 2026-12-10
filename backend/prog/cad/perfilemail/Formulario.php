<?php

namespace Fx\Prog\Cad\Perfilemail;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** O e-mail (C044) liberado a um perfil ou a um usuário, legado cad030PerfilEmailForm (form.php:1655-1796). */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D202', 'D202_Id')
            ->escolhaDaBase('D202_C044_Id', 'Email', 'C044', 'C044_Id', 'C044_Descricao', 'ORDER BY C044_Descricao', true)
            ->escolhaDaBase('D202_C021_Id', 'Perfil', 'C021', 'C021_Id', 'C021_Nome_Perfil', 'ORDER BY C021_Nome_Perfil', true)
            ->escolhaDaBase('D202_C007_Id', 'Usuário', 'C007', 'C007_Id', 'C007_Nome', 'ORDER BY C007_Nome', true)
            ->existe('D202_C044_Id', 'C044_Id')
            ->existe('D202_C021_Id', 'C021_Id')
            ->existe('D202_C007_Id', 'C007_Id')
            ->definicao();
    }
}
