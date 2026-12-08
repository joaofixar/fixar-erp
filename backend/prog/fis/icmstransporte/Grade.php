<?php

namespace Fx\Prog\Fis\Icmstransporte;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        // prog/fis/fis002/grid.php:456-503. Só os da empresa atual.
        return Construtor::de('D196')
            ->juntar('left join D018 as Origem on Origem.D018_Id=D196_D018_Id_Origem')
            ->juntar('left join D018 as Destino on Destino.D018_Id=D196_D018_Id_Destino')
            ->onde("D196_C004_Id = '" . $contexto->empresa . "'")
            ->coluna('D196_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('Origem.D018_UF as UF_Origem', 'UF Origem')
            ->coluna('Destino.D018_UF as UF_Destino', 'UF Destino')
            ->coluna('D196_Aliquota_ICMS_Interno', 'ICMS Interno', array('colunaCasasDecimais' => 2, 'colunaEditar' => true, 'colunaEditarTodos' => true))
            ->coluna('D196_Aliquota_ICMS_Inter_Estadual', 'ICMS Inter-Estadual', array('colunaCasasDecimais' => 2, 'colunaEditar' => true, 'colunaEditarTodos' => true))
            ->filtro('Origem.D018_UF', 'UF Origem')
            ->filtro('Destino.D018_UF', 'UF Destino')
            ->definicao();
    }
}
