<?php

namespace Fx\Prog\Fis\Xmlnfeentrada;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** As notas de entrada com protocolo da empresa (FIS007.php:288-294). O legado não tinha lista. */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T013')
            ->juntar('LEFT JOIN D024 ON D024_Id = T013_D024_Id')
            ->coluna('T013_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('T013_Numero_Nota_Fiscal', 'Número', array('titulo' => true))
            ->coluna('T013_Data_Entrada', 'Entrada')
            ->coluna('T013_Codigo_CFOP', 'CFOP')
            ->coluna('D024_Nome_Empresa', 'Fornecedor')
            ->coluna('T013_Numero_Protocolo_Nfe', 'Protocolo')
            ->onde('T013_C004_Id = ' . $contexto->empresa . " AND IFNULL(T013_Numero_Protocolo_Nfe, '') != ''")
            ->filtro('T013_Data_Entrada', 'Entrada', 'data')
            ->filtro('T013_Numero_Nota_Fiscal', 'Número')
            ->filtro('T013_Codigo_CFOP', 'CFOP')
            ->filtro('D024_Nome_Empresa', 'Fornecedor')
            ->ordenar('T013_Data_Entrada DESC, T013_Numero_Nota_Fiscal DESC')
            ->definicao();
    }
}
