<?php

namespace Fx\Prog\Fis\Apolices;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        // A seguradora (D173_D172_Id) vem da lista filha.
        return Construtor::de('D173', 'D173_Id')
            ->texto('D173_Identificacao', 'Identificação')
            ->texto('D173_Numero_Apolice', 'Número apólice')
            ->data('D173_Data_Inicio', 'Data Início')
            ->data('D173_Data_Validade', 'Válido até')
            ->texto('D173_Ramo', 'Ramo')
            ->escolha('D173_Flag_Ativo', 'Ativo', array('' => '...', 'S' => 'Sim', 'N' => 'Não'))
            // src/hardness3/configuracoes/D173.php:7-13: restricaoIncluirUpdate.
            ->obrigatorio('D173_Identificacao')
            ->obrigatorio('D173_Numero_Apolice')
            ->obrigatorio('D173_Flag_Ativo')
            ->definicao();
    }
}
