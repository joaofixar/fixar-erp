<?php

namespace Fx\Prog\Cad\Usuariosapi;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * Os usuários da API (D178), legado cad030GridUsuariosApi (prog/cad/cad030/grid.php:350-430). O filtro
 * Permissões do legado (D178_Permissoes_Usuario) não vem: a coluna não existe na D178.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D178')
            ->juntar('LEFT JOIN C004 ON D178_C004_Id = C004_Id')
            ->coluna('D178_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D178_Nome_Usuario', 'Nome', array('titulo' => true))
            ->coluna('D178_Descricao_Usuario', 'Descrição')
            ->coluna('C004_Nome_Abreviado', 'Empresa')
            ->coluna('D178_Flag_Ativo', 'Ativo', array('colunaAlinhar' => 'center'))
            ->coluna('D178_Permissao_Produto', 'Produtos', array('colunaAlinhar' => 'center'))
            ->coluna('D178_Permissao_Estoque_Quantidade', 'Estoque (quantidade)', array('colunaAlinhar' => 'center'))
            ->coluna('D178_Permissao_Estoque_Disponibilidade', 'Estoque (disponibilidade)', array('colunaAlinhar' => 'center'))
            ->filtro('D178_Nome_Usuario', 'Nome')
            ->filtro('D178_Descricao_Usuario', 'Descrição')
            ->definicao();
    }
}
