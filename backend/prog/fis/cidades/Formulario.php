<?php

namespace Fx\Prog\Fis\Cidades;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        $simNao = array('' => '...', 'S' => 'Sim', 'N' => 'Não');
        // O tamanho do nome e do IBGE é o da coluna (varchar(40) e int(7)).
        return Construtor::de('D020', 'D020_Id')
            ->escolhaDaBase('D020_D018_Id', 'UF', 'D018', 'D018_Id', 'D018_UF', 'order by D018_UF', true)
            ->texto('D020_Nome_Cidade', 'Cidade', array('length' => array(30, 40)))
            ->texto('D020_Codigo_IBGE', 'Código IBGE', array('length' => array(20, 7)))
            ->escolhaDaBase('D020_D022_Id', 'Transportadora Padrão', 'D022', 'D022_Id', 'D022_Nome_Empresa', 'order by D022_Nome_Empresa', true)
            ->escolha('D020_Flag_IPI', 'Isento IPI?', $simNao)
            ->escolha('D020_Flag_ICMS', 'Isento ICMS?', $simNao)
            // src/hardness3/configuracoes/D020.php:2-10: restricaoIncluirUpdate.
            ->obrigatorio('D020_D018_Id', 'D020_Nome_Cidade', 'D020_Codigo_IBGE')
            ->existe('D020_D018_Id', 'D018_Id')
            ->definicao();
    }
}
