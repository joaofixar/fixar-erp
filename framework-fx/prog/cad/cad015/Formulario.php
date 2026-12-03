<?php

namespace Fx\Prog\Cad\Cad015;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * O cad015FormCentroDeCustos do form.php.
 */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D073', 'D073_Id')
            ->texto('D073_Nome', 'Nome', array('length' => array(40, 80)))
            ->escolha('D073_Flag_Ativo', 'Ativo', array('S' => 'Sim', 'N' => 'Não'))
            ->definicao();
    }
}
