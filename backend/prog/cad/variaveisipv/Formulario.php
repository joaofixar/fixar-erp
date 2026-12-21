<?php

namespace Fx\Prog\Cad\Variaveisipv;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{

    public function definicao(Contexto $contexto): Definicao
    {
        // As opções do colunaEditarGeraSelect de cad060/grid.php:13-48.
        return Construtor::de('T249', 'T249_Id')
            ->texto('T249_Descricao', 'Descrição')
            ->valor('T249_Aliquota', 'Alíquota', 2)
            ->escolha('T249_Tipo', 'Tipo', array('' => '...', '1' => 'FRETE', '2' => 'COMISSÃO', '3' => 'LUCRO', '4' => 'TRIBUTOS', '5' => 'TAXA PORTADOR'))
            ->escolha('T249_Grupo', 'Grupo', array('' => '...', 'ICF' => 'ICF', 'IPV' => 'IPV'))
            ->escolha('T249_Nivel_Acesso', 'Nível Acesso', array('' => '...', '4' => 'Diretor', '2' => 'Supervisor', '1' => 'Vendedor'))
            ->escolha('T249_Flag_Campo_Calculado', 'Campo Calculado', array('' => '...', 'S' => 'Sim', 'N' => 'Não'))
            ->escolha('T249_Flag_Altera_Preco', 'Alterar Preço', array('' => '...', 'S' => 'Sim', 'N' => 'Não'))
            ->definicao();
    }
}
