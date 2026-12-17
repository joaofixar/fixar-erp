<?php

namespace Fx\Prog\Est\Rmaatividades;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** etc017FormInserirAgendaTarefaT182 (src/hardness3/prog/etc/etc017/form.php:531-586). O chamado vem da ficha. */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D085', 'D085_Id')
            ->areaDeTexto('D085_Mensagem', 'Mensagem', array('length' => array(2, 60)))
            // D085_D021_Id é NOT NULL e não tem padrão (infra/banco/fotografia.sql).
            ->campo('D085_D021_Id', 'hidden', 'D021', array('value' => '0'))
            ->campo('D085_Flag_Manual', 'hidden', 'Manual', array('value' => 'S'))
            ->obrigatorio('D085_Mensagem')
            ->definicao();
    }
}
