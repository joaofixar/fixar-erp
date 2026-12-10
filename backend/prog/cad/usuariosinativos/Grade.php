<?php

namespace Fx\Prog\Cad\Usuariosinativos;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Cad\Usuarios\Grade as Usuarios;

/** Os usuários inativos, legado cad030GridUsuariosInativos (prog/cad/cad030/grid.php:629-708). */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Usuarios::base('N')
            ->coluna('C007_Data_Alteracao_Senha', 'Última alteração de senha', array('tipo' => 'data'))
            ->filtro('C007_Primeiro_Nome', 'Usuário')
            ->definicao();
    }
}
