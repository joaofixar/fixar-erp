<?php

namespace Fx\Prog\Est\Srm;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * Os fornecedores com nota recebida e o total delas: o srm001GridFornecedores
 * (src/hardness3/prog/srm/srm001/grid.php:2036-2226).
 */
final class Grade implements Parte
{
    /** O perfil de vendedor, que vê só os próprios fornecedores (grid.php:2061). */
    private const PERFIL_VENDEDOR = 26;

    public function definicao(Contexto $contexto): Definicao
    {
        $grade = Construtor::de('T013')
            ->juntar('left join D024 on D024_Id=T013_D024_Id')
            ->juntar('left join D018 on D024_D018_Id=D018_Id')
            ->juntar('left join D020 on D024_D020_Id=D020_Id')
            ->juntar('left join C007 on C007_Id=D024_C007_Vendedor_Interno')
            // O legado não filtra a empresa (junta a C004 sem condição); aqui só as notas da empresa da sessão.
            ->onde('T013_C004_Id = ' . $contexto->empresa)
            // grid.php:2073-2074.
            ->onde("T013_Numero_Nota_Fiscal != ''")
            ->onde("T013_Flag_Cancelada != 'S'");
        if ($contexto->perfil === self::PERFIL_VENDEDOR) {
            $grade->onde('C007_Id = ' . $contexto->usuario);
        }
        // shortcut: as colunas de total por mês do período (grid.php:2121-2167) ficaram de fora;
        // a Definicao não muda de colunas pelo filtro. Voltam quando a grade aceitar coluna pelo filtro.
        return $grade
            ->agrupar('D024_Id')
            ->ordenar('D024_Nome_Empresa')
            // A coluna Razão Social do legado junta código, nome, cidade/UF e CNPJ num HTML; aqui são quatro.
            ->coluna('D024_Id', 'Código', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Razão social', array('titulo' => true))
            ->coluna("CONCAT_WS('/', D020_Nome_Cidade, D018_UF) as Cidade", 'Cidade/UF')
            ->coluna('D024_Cnpj', 'CNPJ', array('estreita' => true))
            // gCorrigeNumero: duas casas, 1.234,56.
            ->coluna("FORMAT(SUM(T013_Valor_Total), 2, 'de_DE') as Total", 'Total R$', array('tipo' => 'numero', 'estreita' => true))
            ->filtro('T013_Data_Emissao', 'Data', 'data')
            ->filtro('C007_Primeiro_Nome', 'Vendedor')
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia', 'Fornecedor')
            ->filtroObrigatorio()
            ->definicao();
    }
}
