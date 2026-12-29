<?php

namespace Fx\Prog\Imp\Didocumentos;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** Quem enviou e quando entram em Regras::depoisDeIncluir. */
class Formulario implements Parte
{
    protected const PAI = 'T155_T075_Id';

    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T155', 'T155_Id')
            ->arquivo(Regras::CAMPO_ARQUIVO, 'Arquivo', array())
            ->areaDeTexto('T155_Descricao', 'Descrição', array('length' => array(3, 60)))
            ->campo(static::PAI, 'hidden', '')
            ->definicao();
    }
}
