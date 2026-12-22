<?php

namespace Fx\Prog\Cad\Despachantes;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D119', 'D119_Id')
            ->texto('D119_Nome', 'Nome', array('length' => array(60, 255)))
            ->texto('D119_Telefone', 'Telefone', array('length' => array(20, 80)))
            ->texto('D119_Email', 'E-Mail', array('length' => array(60, 255)))
            ->texto('D119_Endereco', 'Endereço', array('length' => array(60, 255)))
            ->escolhaDaBase('D119_D018_Id', 'Estado', 'D018', 'D018_Id', 'D018_UF', 'order by D018_UF', true)
            ->escolhaDaBase('D119_D020_Id', 'Cidade', 'D020', 'D020_Id', 'D020_Nome_Cidade', 'order by D020_Nome_Cidade', true)
            // A cidade segue o estado.
            ->dependeDe('D119_D020_Id', 'D020_D018_Id', 'D119_D018_Id')
            // src/hardness3/configuracoes/D119.php:3: restricaoIncluirUpdate de D119_Nome.
            ->obrigatorio('D119_Nome')
            // src/hardness3/configuracoes/D119.php:6: restricaoIncluirUpdate de D119_Telefone.
            ->obrigatorio('D119_Telefone')
            // src/hardness3/configuracoes/D119.php:9: o e-mail é conferido nas Regras (rRegx('email')).
            ->obrigatorio('D119_Email')
            // src/hardness3/configuracoes/D119.php:12: restricaoIncluirUpdate de D119_Endereco.
            ->obrigatorio('D119_Endereco')
            // src/hardness3/configuracoes/D119.php:16: restricaoIncluirUpdate de D119_D020_Id.
            ->obrigatorio('D119_D020_Id')
            ->existe('D119_D020_Id', 'D020_Id')
            // src/hardness3/configuracoes/D119.php:19: restricaoIncluirUpdate de D119_D018_Id.
            ->obrigatorio('D119_D018_Id')
            ->existe('D119_D018_Id', 'D018_Id')
            ->definicao();
    }
}
