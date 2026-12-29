<?php

namespace Fx\Prog\Ven\Notasparcelas;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Ven\Notas\Pagamento;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T118', 'T118_Id')
            ->secao('Parcela')
            ->data('T118_Data_Vencimento', 'Vencimento', array('largura' => 3))
            ->valor('T118_Valor_Parcela', 'Valor', 2, array('largura' => 3))
            ->escolha('T118_D027_Id', 'Portador', array('' => '...') + (Pagamento::portadores($contexto) ?? array()), array('largura' => 6))
            ->campo('T118_T007_Id', 'hidden', 'Nota')
            ->obrigatorio('T118_Data_Vencimento', 'T118_Valor_Parcela')
            ->definicao();
    }
}
