<?php

namespace Fx\Prog\Cad\Cad015;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * O cad015GridCentroDeCustos do grid.php, sem a coluna de excluir (o fx ainda não exclui).
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D073')
            ->onde("D073_Flag_Ativo = 'S'")
            ->ordenar('D073_Nome')
            ->coluna('D073_Id', 'Id', array('chavePrimaria' => true, 'colunaAlinhar' => 'center'))
            ->coluna('D073_Nome', 'Centro custos')
            ->filtro('D073_Nome', 'Centro Custos')
            ->definicao();
    }
}
