<?php

namespace Fx\Prog\Imp\Dilis;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** imp003GridLI (src/hardness3/prog/imp/imp003/grid.php:1886-1950). */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T270')
            ->juntar('JOIN T075 ON T075_Id = T270_T075_Id')
            ->onde('T075_C004_Id = ' . $contexto->empresa)
            ->ordenar('T270_Numero_LI, T270_Id')
            ->coluna('T270_Id', 'Id', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T270_Numero_LI', 'Número L.I.', array('titulo' => true))
            ->coluna('(SELECT COUNT(*) FROM T055 WHERE T055_T270_Id = T270_Id) AS fx_itens', 'Itens', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T270_Numero_Processo_Anuente', 'Processo anuente')
            ->coluna('T270_Sigla_Orgao_Anuente', 'Órgão anuente')
            ->coluna('T270_Regime_Acordo_Tributario', 'Regime acordo tributário')
            ->coluna('T270_Tipo_Acordo_Tarifario', 'Tipo acordo tarifário')
            ->coluna('T270_Numero_Dias_Limite_Pagamento', 'Dias limite pagamento', array('tipo' => 'numero'))
            ->coluna('T270_Codigo_Orgao_Financeiro_Internacional', 'Órgão financeiro internacional')
            ->coluna('T270_Codigo_Motivo_Sem_Cobertura', 'Motivo sem cobertura')
            ->coluna('T270_Numero_Destaque_NCM', 'Destaque NCM')
            ->coluna('T270_Informacoes_Complementares', 'Informações complementares')
            ->filtro('T270_Numero_LI', 'Número L.I.')
            ->filtro('T270_Numero_Destaque_NCM', 'Destaque NCM', 'numero')
            ->definicao();
    }
}
