<?php

namespace Fx\Prog\Cad\Perfilacoes;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Cad\Perfilacessos\Grade as Acessos;

/** As ações (C029_Flag_Tipo = A), com a mesma caixa do perfil (tab.php:38). */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Acessos::doTipo('A', $contexto);
    }
}
