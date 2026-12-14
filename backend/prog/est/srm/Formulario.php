<?php

namespace Fx\Prog\Est\Srm;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * Sem campos: a visão do fornecedor é a janela livre. Diz só a tabela e a chave do registro,
 * para as listas filhas (filhas()) conferirem que o fornecedor existe. Gravar é recusado (Regras).
 */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D024', 'D024_Id')->definicao();
    }
}
