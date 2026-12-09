<?php

namespace Fx\Prog\Fis\Observacoesfiscais;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D188')
            ->juntar('LEFT JOIN D189 ON D189_Id = D188_D189_Id')
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            ->coluna('D188_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D188_Codigo_Observacao', 'Código')
            ->coluna('D188_Descricao_Observacao', 'Descrição')
            ->coluna('D189_Codigo_Ajuste', 'Código Ajuste')
            ->filtro('D188_Codigo_Observacao', 'Código')
            ->filtro('D188_Descricao_Observacao', 'Descrição')
            ->definicao();
    }
}
