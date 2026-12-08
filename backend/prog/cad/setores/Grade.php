<?php

namespace Fx\Prog\Cad\Setores;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D060')
            ->juntar('LEFT JOIN C008 ON C008_Id=D060_C008_Id')
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            ->coluna('D060_C008_Id', 'Departamento', array('colunaAlinhar' => 'center', 'colunaExibir' => false))
            ->coluna('C008_Tipo', 'Departamento', array('colunaExibir' => false))
            ->coluna('D060_Id', 'Código', array('chavePrimaria' => true, 'colunaAlinhar' => 'center'))
            ->coluna('D060_Descricao_Grupo', 'Setor', array('colunaEditar' => true))
            ->filtro('D060_Descricao_Grupo', 'Setor')
            ->filtro('D060_Id', 'Código', 'numero')
            ->filtro('C008_Tipo', 'Departamento')
            ->definicao();
    }
}
