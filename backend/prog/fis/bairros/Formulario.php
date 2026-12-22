<?php

namespace Fx\Prog\Fis\Bairros;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        // A cidade (D139_D020_Id) vem da lista filha.
        return Construtor::de('D139', 'D139_Id')
            ->texto('D139_Bairro', 'Nome do Bairro', array('length' => array(30, 100)))
            ->escolhaDaBase('D139_D084_Id', 'Região', 'D084', 'D084_Id', 'D084_Regiao', '', true)
            // src/hardness3/configuracoes/D139.php:2: restricaoIncluirUpdate.
            ->obrigatorio('D139_Bairro')
            ->definicao();
    }
}
