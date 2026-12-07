<?php

namespace Fx\Prog\Cad\Documentos;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * O cad001GridDocumentos (src/hardness3/prog/cad/cad001/grid.php:1172-1240). Abrir é o comando
 * do registro (Tela::comando); a coluna Visualizar do legado fica de fora.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D087')
            ->juntar('left join C007 on C007_Id=D087_C007_Id')
            ->coluna('D087_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('D087_Nome_Arquivo', 'Arquivo')
            ->coluna('D087_Descricao', 'Descrição')
            ->coluna('D087_Data_Hora_UpLoad', 'Data UpLoad', array('tipo' => 'data'))
            ->coluna('D087_Data_Validade', 'Validade', array('tipo' => 'data'))
            ->coluna('C007_Primeiro_Nome', 'Usuário')
            ->definicao();
    }
}
