<?php

namespace Fx\Prog\Cad\Usuarioempresas;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** As empresas e perfis do usuário (C019), legado cad030GridPerfilUsuario (prog/cad/cad030/grid.php:274-349). */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('C019')
            ->juntar('LEFT JOIN C004 ON C004_Id = C019_C004_Id')
            ->juntar('LEFT JOIN C021 ON C021_Id = C019_C021_Id')
            ->coluna('C019_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('C004_Nome_Abreviado', 'Empresa', array('titulo' => true))
            ->coluna('C021_Nome_Perfil', 'Perfil')
            // grid.php:282: a ordem de acesso se edita na lista.
            ->coluna('C019_Ordem_Empresa', 'Ordem Acesso', array('colunaEditar' => true, 'colunaAlinhar' => 'center'))
            ->onde('C019_C007_Id <> 63')
            ->ordenar('C004_Nome_Abreviado')
            ->definicao();
    }
}
