<?php

namespace Fx\Prog\Cad\Fornecedores;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Cad\D024\Lista;
use Fx\Prog\Cad\D024\Papel;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Lista::definicao($contexto, Papel::fornecedor());
    }
}
