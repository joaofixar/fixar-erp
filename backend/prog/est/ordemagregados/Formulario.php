<?php

namespace Fx\Prog\Est\Ordemagregados;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** O agregado do item, legado est016FormAgregados (src/hardness3/prog/est/est016/form.php:3366-3376). */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T204', 'T204_Id')
            ->texto('T204_Descricao', 'Descrição', array('largura' => 8, 'maximo' => 50))
            ->valor('T204_Valor_Unitario', 'Valor', 2, array('largura' => 4))
            ->areaDeTexto('T204_Observacao', 'Observação')
            ->escolhaDaBase('T204_T209_Id', 'Tipo', 'T209', 'T209_Id', 'T209_Nome', 'ORDER BY T209_Nome', true, array('largura' => 6))
            ->existe('T204_T209_Id', 'T209_Id')
            ->definicao();
    }
}
