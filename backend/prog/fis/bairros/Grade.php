<?php

namespace Fx\Prog\Fis\Bairros;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        // fis005/grid.php:235-283.
        return Construtor::de('D139')
            ->juntar('left join D084 on D084_Id=D139_D084_Id')
            ->coluna('D139_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D139_Bairro', 'Nome do Bairro')
            ->coluna('D084_Regiao', 'Região')
            ->filtro('D139_Bairro', 'Bairro')
            ->filtro('D084_Regiao', 'Região')
            ->definicao();
    }
}
