<?php

namespace Fx\Prog\Ven\Notasreferencias;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** Só pela chave: o XML da nota só leva a referência que tem chave (Nfe/XmlDaNota.php). */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T132', 'T132_Id')
            ->secao('Nota referenciada')
            ->texto('T132_Chave_Acesso', 'Chave de acesso', array('maximo' => 44, 'largura' => 9))
            ->campo('T132_T007_Id', 'hidden', 'Nota')
            ->obrigatorio('T132_Chave_Acesso')
            ->definicao();
    }
}
