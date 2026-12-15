<?php

namespace Fx\Prog\Est\Cotacaodocumentos;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * O est015FormDocumentos (src/hardness3/prog/est/est015/form.php:3436-3560). A cotação vem da ficha
 * (Tela\Filha); o usuário e a hora do envio, Regras::depoisDeIncluir.
 */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T221', 'T221_Id')
            ->arquivo(Regras::CAMPO_ARQUIVO, 'Arquivo documento', array())
            ->areaDeTexto('T221_Descricao', 'Descrição', array('length' => array(3, 60)))
            ->definicao();
    }
}
