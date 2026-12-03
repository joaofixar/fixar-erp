<?php

namespace Fx\Framework\Tela;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;

/**
 * Grade.php e Formulario.php da pasta da tela (o grid.php e o form.php do legado).
 */
interface Parte
{
    public function definicao(Contexto $contexto): Definicao;
}
