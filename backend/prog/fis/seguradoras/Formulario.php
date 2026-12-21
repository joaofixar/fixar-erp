<?php

namespace Fx\Prog\Fis\Seguradoras;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D172', 'D172_Id')
            ->texto('D172_Nome', 'Seguradora')
            ->cnpj('D172_CNPJ', 'CNPJ')
            ->areaDeTexto('D172_Informacoes_Adicionais', 'Adicionais', array('length' => array(4, 57)))
            ->escolhaDaBase('D172_D018_Id', 'UF', 'D018', 'D018_Id', 'D018_UF', '', true)
            // A cidade segue a UF, como o carregaCidades do legado.
            ->escolhaDaBase('D172_D020_Id', 'Cidade', 'D020', 'D020_Id', 'D020_Nome_Cidade', 'order by D020_Nome_Cidade', true)
            ->dependeDe('D172_D020_Id', 'D020_D018_Id', 'D172_D018_Id')
            ->texto('D172_DDD_Telefone', 'DDD', array('length' => array(1, 4)))
            ->texto('D172_Telefone', 'Telefone', array('length' => array(14, 14)))
            ->escolha('D172_Flag_Ativo', 'Ativo', array('' => '...', 'S' => 'Sim', 'N' => 'Não'))
            // src/hardness3/configuracoes/D172.php:7-16: restricaoIncluirUpdate (o CNPJ, além de preenchido, tem os dígitos conferidos).
            ->obrigatorio('D172_Nome')
            ->obrigatorio('D172_CNPJ')
            ->obrigatorio('D172_Flag_Ativo')
            ->definicao();
    }
}
