<?php

namespace Fx\Prog\Fis\Seguradoras;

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

    /** As seguradoras da empresa atual com o Ativo $ativo (cad066/grid.php:38-40 e 150-152). */
    public static function lista(Contexto $contexto, string $ativo): Definicao
    {
        return Construtor::de('D172')
            ->juntar('LEFT JOIN D018 ON D018_Id = D172_D018_Id')
            ->juntar('LEFT JOIN D020 ON D020_Id = D172_D020_Id')
            ->onde('D172_Flag_Ativo = ' . Literal::texto($ativo) . ' AND D172_C004_Id = ' . Literal::texto((string) $contexto->empresa))
            ->ordenar('D172_Id')
            ->coluna('D172_Id', 'Id', array('chavePrimaria' => true, 'colunaAlinhar' => 'center'))
            ->coluna('D172_Nome', 'Seguradora')
            ->coluna('D172_CNPJ', 'CNPJ')
            // campoTelefone (cad066/grid_func-callback.php:7-11): (DDD) número.
            ->coluna("IF(D172_DDD_Telefone <> '' AND D172_Telefone <> '', CONCAT('(', D172_DDD_Telefone, ') ', D172_Telefone), '') AS fx_telefone", 'Telefone')
            ->coluna('D020_Nome_Cidade', 'Cidade')
            ->coluna('D018_UF', 'UF')
            ->coluna("CASE D172_Flag_Ativo WHEN 'S' THEN 'ATIVO' ELSE 'INATIVO' END AS fx_status", 'Status')
            ->filtro('D172_Id', 'Id')
            ->filtro('D172_CNPJ', 'CNPJ')
            ->filtro('D172_Nome', 'Seguradora')
            ->filtro('D018_UF', 'UF')
            ->filtro('D020_Nome_Cidade', 'Cidade')
            ->definicao();
    }
}
