<?php

namespace Fx\Prog\Est\Notaparcelas;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** Os campos que est004AtualizarParcelas edita (EST004.php:4915). */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T154', 'T154_Id')
            ->secao('Parcela')
            ->valor('T154_Prazos_Dias', 'Prazo (dias)', 0, array('largura' => 3))
            ->data('T154_Data_Vencimento', 'Vencimento', array('largura' => 3))
            ->valor('T154_Valor_Parcela', 'Valor', 2, array('largura' => 3))
            ->campo('T154_T013_Id', 'hidden', 'Nota')
            ->definicao();
    }
}
