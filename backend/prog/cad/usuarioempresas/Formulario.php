<?php

namespace Fx\Prog\Cad\Usuarioempresas;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * A ligação usuário × empresa × perfil, legado cad030FormPerfilUsuario (prog/cad/cad030/form.php:396-534).
 * O usuário (C019_C007_Id) é o da ficha: a lista filha grava a chave da rota (Tela\Filha).
 */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('C019', 'C019_Id')
            // form.php:434-439: só as empresas ativas; os perfis todos.
            ->escolhaDaBase('C019_C004_Id', 'Empresa', 'C004', 'C004_Id', 'C004_Nome_Abreviado', "where C004_Flag_Ativo = 'S' order by C004_Nome_Abreviado", true)
            ->escolhaDaBase('C019_C021_Id', 'Perfil', 'C021', 'C021_Id', 'C021_Nome_Perfil', 'order by C021_Nome_Perfil', true)
            ->texto('C019_Ordem_Empresa', 'Ordem Acesso', array('length' => array(5, 5)))
            ->obrigatorio('C019_C004_Id', 'C019_C021_Id')
            ->existe('C019_C004_Id', 'C004_Id')
            ->existe('C019_C021_Id', 'C021_Id')
            ->definicao();
    }
}
