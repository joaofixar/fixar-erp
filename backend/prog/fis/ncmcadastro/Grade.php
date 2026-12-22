<?php

namespace Fx\Prog\Fis\Ncmcadastro;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        // fis003/grid.php, fis003GridD005. A linha cinza da inativa é o tom apagado.
        $edita = array('colunaEditar' => true, 'colunaEditarTodos' => true);
        return Construtor::de('D005')
            ->ordenar('D005_Classificacao_Fiscal')
            ->coluna('D005_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D005_Flag_Ativo', 'Ativo', array('estreita' => true, 'tons' => array('N' => 'apagado')))
            ->coluna('D005_Classificacao_Fiscal', 'NCM', array('titulo' => true))
            ->coluna('D005_Flag_Aplicacao', 'EX', array('estreita' => true))
            ->coluna('D005_Situacao_Tributaria_CBS_IBS', 'CST CBS/IBS', $edita)
            ->coluna('D005_Classificacao_Tributaria_CBS_IBS', 'Classificação Trib. CBS/IBS', $edita)
            ->coluna('D005_Situacao_Tributaria_CBS_IBS_Regular', 'CST CBS/IBS Reg.', $edita)
            ->coluna('D005_Classificacao_Tributaria_CBS_IBS_Regular', 'Classificação Trib. CBS/IBS Reg.', $edita)
            ->coluna('D005_Observacao', 'Descrição')
            ->filtro('D005_Classificacao_Fiscal', 'NCM', rapida: true)
            ->filtro('D005_Flag_Aplicacao', 'EX')
            ->filtro('D005_Observacao', 'Descrição', rapida: true)
            ->filtroEscolha('D005_Flag_Ativo', 'Ativo', array('S' => 'Sim', 'N' => 'Não'))
            ->definicao();
    }
}
