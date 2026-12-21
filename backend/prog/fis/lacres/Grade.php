<?php

namespace Fx\Prog\Fis\Lacres;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Literal;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return self::lista($contexto, 'S');
    }

    /** Os lacres da empresa atual com o Ativo $ativo (cad065/grid.php:28-30; os Inativos com 'N'). */
    public static function lista(Contexto $contexto, string $ativo): Definicao
    {
        // Os CASE são os callbacks validaCampoTipo e validaCampoStatus (cad065/grid_func-callback.php).
        return Construtor::de('D171')
            ->onde('D171_Flag_Ativo = ' . Literal::texto($ativo) . ' AND D171_C004_Id = ' . Literal::texto((string) $contexto->empresa))
            ->ordenar('D171_Id')
            ->coluna('D171_Id', 'Id', array('chavePrimaria' => true, 'colunaAlinhar' => 'center'))
            ->coluna('D171_Numero_Lacre', 'Identificação')
            ->coluna('D171_Descricao', 'Descrição')
            ->coluna("CASE D171_Tipo WHEN '1' THEN 'TRANSPORTE' WHEN '2' THEN 'CARGA' WHEN '3' THEN 'MDF-e' ELSE 'RODOVIÁRIO' END AS fx_tipo", 'Tipo', array('colunaAlinhar' => 'center'))
            ->coluna("CASE D171_Flag_Ativo WHEN 'S' THEN 'ATIVO' ELSE 'INATIVO' END AS fx_status", 'Status', array('colunaAlinhar' => 'center'))
            ->filtro('D171_Numero_Lacre', 'Identificação')
            ->filtro('D171_Descricao', 'Descrição')
            ->filtroEscolha('D171_Tipo', 'Tipo', Formulario::TIPOS)
            ->definicao();
    }
}
