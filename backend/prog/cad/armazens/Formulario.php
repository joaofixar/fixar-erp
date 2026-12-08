<?php

namespace Fx\Prog\Cad\Armazens;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D146', 'D146_Id')
            ->texto('D146_Descricao', 'Armazém')
            // O legado só edita o Principal na grade (grid.php:370); a célula precisa do campo na ficha.
            ->escolha('D146_Flag_Principal', 'Principal', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'N'))
            ->definicao();
    }
}
