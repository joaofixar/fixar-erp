<?php

namespace Fx\Prog\Cad\Enderecos;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** O cad001GridEnderecos (src/hardness3/prog/cad/cad001/grid.php:1565-1590). */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D148')
            ->juntar('left join D020 on D020_Id=D148_D020_Id')
            ->juntar('left join D018 on D018_Id=D148_D018_Id')
            ->coluna('D148_Id', 'Código', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D148_Nome', 'Nome/Descrição')
            ->coluna('D018_UF', 'Estado')
            ->coluna('D020_Nome_Cidade', 'Cidade')
            ->coluna('D148_Rua', 'Rua')
            ->coluna('D148_Cep', 'Cep')
            // O callback D148_Flag_Tipo (bibliotecas/funcoesCallback/D148_Flag_Tipo.php) não tinha o R.
            ->coluna("CASE D148_Flag_Tipo WHEN 'E' THEN 'ENTREGA' WHEN 'C' THEN 'COBRANÇA' WHEN 'R' THEN 'REDESPACHO' ELSE '-' END", 'Padrão', array('colunaAlinhar' => 'center'))
            ->filtro('D148_Nome', 'Nome/Descrição')
            ->filtro('D148_Rua', 'Rua')
            ->definicao();
    }
}
