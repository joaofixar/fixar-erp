<?php

namespace Fx\Prog\Ven\Notasreferencias;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T132')
            ->onde('EXISTS (SELECT 1 FROM T007 WHERE T007_Id = T132_T007_Id AND T007_C004_Id = ' . (int) $contexto->empresa . ')')
            ->ordenar('T132_Id')
            ->coluna('T132_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T132_Tipo', 'Tipo', array('estreita' => true))
            ->coluna('T132_Chave_Acesso', 'Chave de acesso', array('titulo' => true))
            ->coluna('T132_Numero_Nota_Fiscal', 'Número', array('estreita' => true))
            ->coluna('T132_Serie', 'Série', array('estreita' => true))
            ->coluna('T132_Modelo', 'Modelo', array('estreita' => true))
            ->coluna('T132_Cnpj', 'CNPJ', array('estreita' => true))
            ->definicao();
    }
}
