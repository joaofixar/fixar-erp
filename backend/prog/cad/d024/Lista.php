<?php

namespace Fx\Prog\Cad\D024;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;

/**
 * A lista de quem tem um papel na D024. Parte da grade do cad001 (backend/prog/cad/cad001/Grade.php,
 * que vem do cad001gridPrincipal do legado), com o flag do papel fixo na consulta: a tela de
 * clientes não lista fornecedor, e a de fornecedores não lista cliente.
 */
final class Lista
{
    public static function definicao(Contexto $contexto, Papel $papel): Definicao
    {
        $grade = Construtor::de('D024')
            ->juntar('left join D020 on D020_Id=D024_D020_Id')
            ->juntar('left join D018 on D018_Id=D024_D018_Id')
            ->onde($papel->flag . "='S'")
            // gridLinha do legado: os inativos ficam fora da grade.
            ->onde("D024_Flag_Ativo='S'")
            ->ordenar('D024_Nome_Empresa, D024_Id')
            ->coluna('D024_Id', 'Código', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Razão social', array('titulo' => true))
            ->coluna('D024_Nome_Fantasia', 'Nome fantasia')
            ->coluna(
                "IF(D024_Flag_Pessoa_Fisica_Juridica='F', D024_Cpf, D024_Cnpj) as documento",
                'CNPJ/CPF',
                array('estreita' => true),
            )
            ->coluna('D020_Nome_Cidade', 'Cidade')
            ->coluna('D018_UF', 'UF', array('estreita' => true))
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia', 'Nome')
            ->filtro('D024_Id', 'Código', 'numero')
            ->filtro('D024_Cnpj, D024_Cpf', 'CNPJ/CPF')
            ->filtro('D020_Nome_Cidade', 'Cidade')
            ->filtro('D018_UF', 'UF');
        // grid.php: com separarClientePorEmpresa, só os da empresa atual e os sem empresa.
        if ($contexto->configuracao('separarClientePorEmpresa') === 'S') {
            $grade->onde("(IFNULL(D024_C004_Id,0) = '" . $contexto->empresa . "' OR IFNULL(D024_C004_Id,0) = 0)");
        }
        return $grade->definicao();
    }
}
