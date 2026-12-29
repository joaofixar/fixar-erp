<?php

namespace Fx\Prog\Imp\Produtosdoxml;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Prog\Est\Produtosdacompra\Grade;
use Fx\Prog\Imp\Produtosdadi\Tela as DaDi;

/**
 * A lupa de associar o item do XML (imp003/form.php:2925-2945): a da D.I., mais os pré-cadastros, para seguir com o
 * produto que acabou de ser criado. Não entra no menu.
 */
final class Tela extends DaDi
{
    public function grade(Contexto $contexto): ?Definicao
    {
        return (new Grade())->definicao($contexto);
    }
}
