<?php

namespace Fx\Prog\Cad\Pcpconfig;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        // Nada é obrigatório no legado (não há configuracoes/D079.php). O tamanho e as casas são os da coluna.
        return Construtor::de('D079', 'D079_Id')
            ->texto('D079_Nome', 'Nome', array('length' => array(30, 30)))
            ->valor('D079_Custo_Minuto', 'Custo/Minuto', 3)
            ->definicao();
    }
}
