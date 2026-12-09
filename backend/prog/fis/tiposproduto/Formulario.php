<?php

namespace Fx\Prog\Fis\Tiposproduto;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D187', 'D187_Id')
            ->texto('D187_Codigo', 'Código')
            ->texto('D187_Descricao', 'Descrição')
            ->texto('D187_Codigo_Plano_Conta_Contabil', 'Código plano de contas contábeis')
            ->definicao();
    }
}
