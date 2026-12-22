<?php

namespace Fx\Prog\Est\Ordemdocumentos;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** est016FormDocumentos (form.php:2374). A ordem vem da ficha; quem enviou, Regras::depoisDeIncluir. */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T227', 'T227_Id')
            ->arquivo(Regras::CAMPO_ARQUIVO, 'Arquivo documento', array())
            ->areaDeTexto('T227_Descricao', 'Descrição', array('length' => array(3, 60)))
            ->definicao();
    }
}
