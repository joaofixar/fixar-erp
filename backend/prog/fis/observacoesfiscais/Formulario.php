<?php

namespace Fx\Prog\Fis\Observacoesfiscais;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D188', 'D188_Id')
            ->texto('D188_Codigo_Observacao', 'Código')
            ->areaDeTexto('D188_Descricao_Observacao', 'Descrição')
            ->busca('D188_D189_Id', 'Código Ajuste', 'fis/ajustesfiscais')
            ->definicao();
    }
}
