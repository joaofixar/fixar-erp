<?php

namespace Fx\Prog\Cad\Motivoscancelamento;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        $formulario = Construtor::de('D047', 'D047_Id')
            ->escolha('D047_Flag_Compra', 'Motivo Comprar (S/N)', array('' => '...', 'N' => 'Não', 'S' => 'Sim'))
            // form.php:47 dá ao campo o nome D131_Descricao; aqui é a coluna da D047.
            ->areaDeTexto('D047_Descricao_Motivo', 'Descrição', array('length' => array(10, 37)));
        if ($contexto->configuracao('conferenciaVolumes') === 'S') {
            // form.php:52-58.
            $formulario->escolha('D047_Flag_Conferencia', 'Utilizado na conferência (S/N)', array('N' => 'Não', 'S' => 'Sim'), array('value' => 'N'));
        }
        return $formulario->definicao();
    }
}
