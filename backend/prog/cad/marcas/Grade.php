<?php

namespace Fx\Prog\Cad\Marcas;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D082')
            ->juntar('left join C008 on C008_Id=D082_C008_Id')
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            ->coluna('D082_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('D082_Codigo_Padrao', 'Código', array('colunaExibir' => false))
            ->coluna('D082_Marca', 'Marca')
            ->coluna('D082_C008_Id', 'IdTipo', array('colunaExibir' => false))
            ->coluna('C008_Tipo', 'Tipo')
            ->coluna('D082_Percentual_Acrescimo', 'Acréscimo(%)', array('colunaCasasDecimais' => '2'))
            // D082_Flag_Ativo: editável na célula e no editar todos; o texto vem da escolha do Formulario.
            ->coluna('D082_Flag_Ativo', 'Ativo', array('colunaEditar' => true, 'colunaEditarTodos' => true))
            ->filtro('D082_Codigo_Padrao', 'Código', 'numero')
            ->filtro('D082_Marca', 'Marca')
            ->filtro('C008_Tipo', 'Tipo')
            // Filtro D082_Percentual_Acrescimo do tipo moeda não traduzido.
            ->definicao();
    }
}
