<?php

namespace Fx\Prog\Cad\Cad007;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * O cad007grid01 do grid.php, com as duas colunas livres feitas aqui.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::doLegado('prog/cad/cad007/grid.php', 'cad007grid01', $contexto)
            ->celula('campoExclusao', array(Celulas::class, 'exclusao'))
            ->celula('abrirCertificado', array(Celulas::class, 'abrir'))
            ->definicao();
    }
}
