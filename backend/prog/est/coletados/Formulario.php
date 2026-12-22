<?php

namespace Fx\Prog\Est\Coletados;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** O checkbox do XML (est002/grid.php:4178) grava a nota, não o pedido. */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T007', 'T007_Id')
            ->escolha('T007_Flag_Enviar_XML_Transportadora', 'XML', array('S' => 'Sim', 'N' => 'Não'))
            ->definicao();
    }
}
