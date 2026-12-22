<?php

namespace Fx\Prog\Est\Rmadocumentos;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** O anexo do chamado. O chamado vem da ficha; quem enviou e quando, Regras::depoisDeIncluir. */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T271', 'T271_Id')
            ->arquivo(Regras::CAMPO_ARQUIVO, 'Arquivo', array('pdf', 'png', 'jpg', 'jpeg', 'xml', 'txt', 'doc', 'docx', 'xls', 'xlsx'))
            ->areaDeTexto('T271_Descricao', 'Descrição')
            ->definicao();
    }
}
