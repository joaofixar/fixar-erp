<?php

namespace Fx\Prog\Cad\Empresas;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** As empresas ativas (C004), legado cad031GridEmpresas (prog/cad/cad031/grid.php:14-131). */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return self::base('S')->definicao();
    }

    /** O comum às duas listas: a das ativas e a das inativas (grid.php:134-245) só mudam o recorte. */
    public static function base(string $ativo): Construtor
    {
        return Construtor::de('C004')
            ->juntar('left join D018 on D018_Id=C004_D018_Id')
            ->juntar('left join D020 on D020_Id=C004_D020_Id')
            ->onde('C004_Flag_Ativo="' . ($ativo === 'N' ? 'N' : 'S') . '"')
            ->coluna('C004_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('C004_Nome_Empresa', 'Nome Empresa', array('titulo' => true))
            ->coluna('C004_Nome_Abreviado', 'Nome Abreviado')
            ->coluna('D020_Nome_Cidade', 'Cidade')
            ->coluna('D018_UF', 'UF')
            ->coluna('C004_CEP', 'Cep')
            ->coluna('C004_Cnpj', 'Cnpj')
            ->coluna('C004_Inscricao_Estadual', 'IE')
            ->coluna('C004_Ordem_Empresa', 'Ordem acesso', array('colunaEditar' => true, 'colunaAlinhar' => 'center'))
            ->filtro('C004_Nome_Empresa', 'Nome Empresa')
            ->filtro('D020_Nome_Cidade', 'Cidade')
            ->filtro('D018_UF', 'UF');
    }
}
