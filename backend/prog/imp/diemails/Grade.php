<?php

namespace Fx\Prog\Imp\Diemails;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Emails\Grade as Emails;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Emails::colunas(Construtor::de('T139')->juntar('JOIN T075 ON T075_Id = T139_T075_Id'), Emails::TAREFA_DO_EMAIL, comDe: true)
            ->onde('T075_C004_Id = ' . $contexto->empresa)
            ->onde('T139_Flag_Excluir = 0')
            ->definicao();
    }
}
