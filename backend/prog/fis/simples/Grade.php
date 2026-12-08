<?php

namespace Fx\Prog\Fis\Simples;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T134')
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            ->coluna('T134_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T134_Tipo', 'Tipo')
            ->coluna('T134_Faixa_Inicial', 'Faixa Inicial', array('colunaCasasDecimais' => 2))
            ->coluna('T134_Faixa_Final', 'Faixa Final', array('colunaCasasDecimais' => 2))
            ->coluna('T134_Aliquota', 'Aliquota', array('colunaCasasDecimais' => 2))
            ->coluna('T134_IRPJ', 'IRPJ', array('colunaCasasDecimais' => 2))
            ->coluna('T134_CSLL', 'CSLL', array('colunaCasasDecimais' => 2))
            ->coluna('T134_COFINS', 'COFINS', array('colunaCasasDecimais' => 2))
            ->coluna('T134_PIS', 'PIS', array('colunaCasasDecimais' => 2))
            ->coluna('T134_INSS_CPP', 'INSS/CPP', array('colunaCasasDecimais' => 2))
            ->coluna('T134_ICMS', 'ICMS', array('colunaCasasDecimais' => 2))
            ->coluna('T134_IPI', 'IPI', array('colunaCasasDecimais' => 2))
            ->coluna('T134_Reducao_Base_ICMS', 'Reducao Base Cálculo ICMS', array('colunaCasasDecimais' => 2))
            ->filtro('T134_Faixa_Inicial', 'Faixa Inicial', 'numero')
            ->filtro('T134_Faixa_Final', 'Faixa Final', 'numero')
            ->filtro('T134_Tipo', 'Tipo')
            ->definicao();
    }
}
