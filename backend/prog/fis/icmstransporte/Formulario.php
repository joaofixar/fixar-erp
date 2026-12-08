<?php

namespace Fx\Prog\Fis\Icmstransporte;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        // prog/fis/fis002/form.php:434-475. A empresa vem das Regras, não do envio.
        return Construtor::de('D196', 'D196_Id')
            ->escolhaDaBase('D196_D018_Id_Origem', 'UF Origem', 'D018', 'D018_Id', 'D018_UF', 'order by D018_UF')
            ->escolhaDaBase('D196_D018_Id_Destino', 'UF Destino', 'D018', 'D018_Id', 'D018_UF', 'order by D018_UF')
            ->valor('D196_Aliquota_ICMS_Interno', 'ICMS Interno')
            ->valor('D196_Aliquota_ICMS_Inter_Estadual', 'ICMS Inter Estadual')
            ->definicao();
    }
}
