<?php

namespace Fx\Prog\Fis\Lacres;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    /** cad065/form.php. */
    public const TIPOS = array('1' => '1 - Transporte', '2' => '2 - Carga', '3' => '3 - MDF-e', '4' => '4 - Rodoviário');

    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D171', 'D171_Id')
            ->texto('D171_Descricao', 'Descrição')
            ->texto('D171_Numero_Lacre', 'Número')
            ->escolha('D171_Tipo', 'Tipo', array('' => '...') + self::TIPOS)
            ->escolha('D171_Flag_Ativo', 'Ativo', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'S'))
            // src/hardness3/configuracoes/D171.php:5-8: restricaoIncluirUpdate.
            ->obrigatorio('D171_Tipo')
            ->obrigatorio('D171_Numero_Lacre')
            ->definicao();
    }
}
