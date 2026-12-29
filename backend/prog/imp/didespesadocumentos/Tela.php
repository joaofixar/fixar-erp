<?php

namespace Fx\Prog\Imp\Didespesadocumentos;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Prog\Imp\Didocumentos\Grade;
use Fx\Prog\Imp\Didocumentos\Tela as DaDi;

/**
 * Os documentos de uma despesa da D.I. (src/hardness3/prog/imp/imp003/grid.php:931-1003): os mesmos da D.I., presos à
 * despesa. Lista filha de imp/didespesas.
 */
final class Tela extends DaDi
{
    public function grade(Contexto $contexto): ?Definicao
    {
        return Grade::documentos($contexto)->onde('T155_T168_Id > 0')->definicao();
    }
}
