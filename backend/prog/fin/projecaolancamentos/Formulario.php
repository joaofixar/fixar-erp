<?php

namespace Fx\Prog\Fin\Projecaolancamentos;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** Só a conta do lançamento se corrige aqui (o editar da coluna Conta do fin009GridLancamentos). */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T019', 'T019_Id')
            ->escolhaDaBase('T019_D014_Id', 'Conta', 'D014', 'D014_Id', 'D014_SubConta', 'order by D014_SubConta', true)
            ->definicao();
    }
}
