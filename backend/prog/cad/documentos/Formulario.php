<?php

namespace Fx\Prog\Cad\Documentos;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * O cad001FormDocumentos (src/hardness3/prog/cad/cad001/form.php:1432-1596). O cliente vem da
 * ficha (Tela\Filha); o usuário e a hora do envio, Regras::depoisDeIncluir.
 */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D087', 'D087_Id')
            ->arquivo(Regras::CAMPO_ARQUIVO, 'Arquivo documento', array())
            ->data('D087_Data_Validade', 'Validade do Arquivo')
            ->areaDeTexto('D087_Descricao', 'Descrição', array('length' => array(3, 60)))
            ->definicao();
    }
}
