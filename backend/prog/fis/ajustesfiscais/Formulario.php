<?php

namespace Fx\Prog\Fis\Ajustesfiscais;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D189', 'D189_Id')
            ->escolhaDaBase('D189_D018_Id', 'Estado', 'D018', 'D018_Id', 'D018_UF,D018_Estado', 'ORDER BY D018_UF', true)
            ->texto('D189_Codigo_Ajuste', 'Código Ajuste')
            ->areaDeTexto('D189_Descricao_Ajuste', 'Descrição')
            ->definicao();
    }
}
