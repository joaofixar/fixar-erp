<?php

namespace Fx\Prog\Cad\Cad001;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * A aba cadastro do cad001FormCadastro. Ainda parte do form.php do legado: são dezenas de campos
 * que dependem do $g (a 231 trava a aba, o layout esconde subgrupo e empresa).
 */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::doLegado('prog/cad/cad001/form.php', 'cad001FormCadastro', $contexto, 'cadastro')
            // O legado filtra a cidade pela UF gravada ($WHERE_D020).
            ->dependeDe('D024_D020_Id', 'D020_D018_Id', 'D024_D018_Id')
            ->definicao();
    }
}
