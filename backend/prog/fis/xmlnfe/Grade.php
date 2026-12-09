<?php

namespace Fx\Prog\Fis\Xmlnfe;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** As notas que a exportação leva: NF-e e NFC-e autorizadas da empresa (FIS007.php:72-76). O legado não tinha lista. */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T007')
            ->juntar('LEFT JOIN D024 ON D024_Id = T007_D024_Id')
            ->coluna('T007_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('T007_Numero_Nota_Fiscal', 'Número', array('titulo' => true))
            ->coluna('T007_Data_Emissao', 'Emissão')
            ->coluna("CASE T007_Flag_ACP WHEN '6' THEN 'NF-e' WHEN '8' THEN 'NFC-e' ELSE '' END AS fx_modelo", 'Modelo')
            ->coluna('T007_Codigo_CFOP', 'CFOP')
            ->coluna('D024_Nome_Empresa', 'Cliente')
            ->coluna('T007_Numero_Protocolo_Nfe', 'Protocolo')
            ->coluna("CASE T007_Flag_Cancelada WHEN 'S' THEN 'Sim' ELSE 'Não' END AS fx_cancelada", 'Cancelada')
            ->onde('T007_C004_Id = ' . $contexto->empresa . " AND IFNULL(T007_Numero_Protocolo_Nfe, '') != '' AND T007_Flag_ACP IN ('6', '8')")
            ->filtro('T007_Data_Emissao', 'Emissão', 'data')
            ->filtro('T007_Numero_Nota_Fiscal', 'Número')
            ->filtro('T007_Codigo_CFOP', 'CFOP')
            ->filtro('D024_Nome_Empresa', 'Cliente')
            ->ordenar('T007_Data_Emissao DESC, T007_Numero_Nota_Fiscal DESC')
            ->definicao();
    }
}
