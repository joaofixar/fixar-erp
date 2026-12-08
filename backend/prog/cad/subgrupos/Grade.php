<?php

namespace Fx\Prog\Cad\Subgrupos;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        $grade = Construtor::de('D002')
            ->juntar('left join D003 on D003_Id=D002_D003_Id')
            ->juntar('left join D002A on D002A_D002_Id=D002_Id')
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            ->coluna('D003_Nome_Linha', 'Grupo')
            ->coluna('D002_Id', 'Código', array('colunaAlinhar' => 'center', 'chavePrimaria' => true))
            ->coluna('D002_Descricao_Produto', 'Sub-Grupo')
            ->filtro('D002_Id', 'Código', 'numero')
            ->filtro('D002_Descricao_Produto', 'Sub-Grupo');
        // cad028/grid.php:23: as colunas da conversão só com a C031 ligada.
        if ($contexto->configuracao('utilizaQuantidadeConversao') === 'S') {
            $grade->coluna('D002A_Utiliza_Conversao', 'Usa Conversão')
                ->coluna('D002A_Tolerancia_Conversao', '% Tolerância', array('colunaCasasDecimais' => 2));
        }
        return $grade->definicao();
    }
}
