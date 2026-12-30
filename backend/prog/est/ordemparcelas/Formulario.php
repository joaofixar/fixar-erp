<?php

namespace Fx\Prog\Est\Ordemparcelas;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** O que se altera na parcela da OC. O vínculo com o prazo, o vencimento e as outras parcelas fica nas Regras. */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T226', 'T226_Id')
            ->valor('T226_Prazos_Dias', 'Prazo (dias)', 0, array('largura' => 3))
            ->data('T226_Data_Vencimento', 'Vencimento', array('largura' => 3))
            ->valor('T226_Valor_Parcela', 'Valor', 2, array('largura' => 3))
            ->escolhaDaBase('T226_D031_Id', 'Portador', 'D031', 'D031_Id', 'D031_Portador', 'order by D031_Portador', true)
            ->definicao();
    }
}
