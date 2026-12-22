<?php

namespace Fx\Prog\Cad\Funcoespcp;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        // Nada é obrigatório no legado (não há configuracoes/D078.php). O tamanho e as casas são os da coluna.
        return Construtor::de('D078', 'D078_Id')
            ->texto('D078_Nome', 'Nome', array('length' => array(30, 30)))
            ->valor('D078_Custo_Minuto', 'Custo/Minuto', 3)
            ->definicao();
    }
}
