<?php

namespace Fx\Prog\Est\Notaimportaritens;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** est004GridImportarItensNota (grid.php:2186-2215). */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T008')
            ->juntar('LEFT JOIN T007 ON T007_Id = T008_T007_Id')
            ->juntar('LEFT JOIN D009 ON D009_Id = T008_D009_Id')
            ->onde('T008_C004_Id = ' . $contexto->empresa)
            ->onde('T008_Quantidade_Falta_Lancar(T008_Id) > 0')
            ->coluna('T008_Id', 'Item', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T007_Numero_Nota_Fiscal', 'NF')
            ->coluna('T008_Quantidade', 'Quantidade')
            ->coluna('T008_Quantidade_Falta_Lancar(T008_Id) as Saldo', 'Saldo')
            ->coluna('T008_Codigo_Produto', 'Código')
            ->coluna('T008_Descricao_Produto', 'Descrição')
            ->definicao();
    }
}
