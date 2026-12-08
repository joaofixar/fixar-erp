<?php

namespace Fx\Prog\Cad\Perifericos;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D175', 'D175_Id')
            ->texto('D175_Nome', 'Nome da impressora', array('length' => array(50, 120), 'uppercase' => false))
            ->texto('D175_Observacao', 'Observação', array('length' => array(50, 120)))
            ->escolha('D175_Tipo_Impressora', 'Tipo Impressora', array(1 => '', 6 => 'Etiqueta', 7 => 'DANFe', 8 => 'DANFCe', 9 => 'Relatório'), array('value' => '1'))
            // src/hardness3/configuracoes/D175.php:5: restricaoIncluirUpdate de D175_Nome.
            ->obrigatorio('D175_Nome')
            // src/hardness3/configuracoes/D175.php:8: restricaoIncluirUpdate de D175_Tipo_Impressora.
            ->obrigatorio('D175_Tipo_Impressora')
            ->definicao();
    }
}
