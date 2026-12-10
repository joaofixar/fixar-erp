<?php

namespace Fx\Prog\Cad\Perfilrelatorios;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * Os resumos e relatórios (C027) com a caixa do perfil (C028), legado cad032GridResumosRelatorios
 * (prog/cad/cad032/grid.php:116-164) e CAD032::updateC028_Acesso_Liberado. Só serve como filha da
 * ficha do perfil (cad/perfis). O legado não tem filtro nesta lista.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('C027')
            ->marcacao('C028_Acesso_Liberado', 'Liberado', 'C028', 'C028_C027_Id', 'C028_C021_Id', array('C028_Id_Perfil'))
            ->coluna('C027_Id', 'Código', array('chavePrimaria' => true))
            ->coluna('C027_Descricao_Acesso', 'Opção', array('titulo' => true))
            ->ordenar('C027_Id')
            ->definicao();
    }
}
