<?php

namespace Fx\Prog\Est\Cotacaoagregados;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** O agregado, legado est015FormAgregados (src/hardness3/prog/est/est015/form.php:3584-3735). */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T202', 'T202_Id')
            ->texto('T202_Descricao', 'Descrição', array('largura' => 8, 'maximo' => 50))
            ->valor('T202_Valor_Unitario', 'Valor', 2, array('largura' => 4))
            ->areaDeTexto('T202_Observacao', 'Observação')
            ->definicao();
    }
}
