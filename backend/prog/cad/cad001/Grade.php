<?php

namespace Fx\Prog\Cad\Cad001;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * O cad001gridPrincipal do grid.php: só as colunas simples (sem callback); os filtros são todos os do legado.
 * Ficam fora os joins que nenhuma coluna nem filtro usa (D084, D013, C004).
 */
final class Grade implements Parte
{
    private const SIM_NAO = array('S' => 'Sim', 'N' => 'Não');

    public function definicao(Contexto $contexto): Definicao
    {
        $grade = Construtor::de('D024')
            ->juntar('left join D020 on D020_Id=D024_D020_Id')
            ->juntar('left join D018 on D018_Id=D024_D018_Id')
            ->juntar('left join D085 on D085_Id=D024_D085_Id')
            ->juntar('left join D046 on D046_Id=D024_D046_Id')
            ->juntar('left join D021 on D021_Id=D024_D021_Id')
            ->juntar('left join C007 as Vendedor on Vendedor.C007_Id=D024_C007_Vendedor_Interno')
            ->juntar('left join C007 as Supervisor on Supervisor.C007_Id=Vendedor.C007_C007_Id')
            ->juntar('left join C007 as Externo on Externo.C007_Id=D024_C007_Vendedor_Externo')
            // gridLinha do legado: os inativos ficam fora da grade.
            ->onde("D024_Flag_Ativo='S'")
            ->agrupar('D024_Id')
            ->coluna('D024_Id', 'Código', array('chavePrimaria' => true))
            ->coluna('D024_Flag_Ativo', 'Ativo')
            ->coluna('D024_Nome_Empresa', 'Razão Social')
            ->coluna('D024_Nome_Fantasia', 'Nome Fantasia')
            ->coluna('D024_CNPJ', 'CNPJ')
            ->coluna('D024_CPF', 'CPF')
            ->coluna('D020_Nome_Cidade', 'Cidade')
            ->coluna('D018_UF', 'UF')
            ->oculta('D024_Flag_Pre_Cadastro')
            ->corDaLinha('D024_Flag_Pre_Cadastro', array('S' => 'linhaVermelho'))
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia', 'Cliente')
            ->filtro('D024_Id', 'Código', 'numero')
            ->filtro('D085_Data', 'Contato', 'data')
            ->filtro('D020_Nome_Cidade', 'Cidade')
            ->filtro('D024_Bairro', 'Bairro')
            ->filtro('D018_UF', 'UF')
            ->filtro('D024_CNPJ', 'CNPJ')
            ->filtro('D024_CNPJ_Matriz', 'CNPJ Matriz')
            ->filtro('D024_CPF', 'CPF')
            ->filtro('D024_RG', 'RG')
            ->filtro('D024_Data_Cadastro', 'Cadastro', 'data')
            ->filtro('Vendedor.C007_Primeiro_Nome', 'Vendedor')
            ->filtro('Supervisor.C007_Primeiro_Nome', 'Supervisor')
            ->filtro('Externo.C007_Primeiro_Nome', 'Externo')
            ->filtro('D021_Nome_Empresa', 'Representante')
            ->filtroEscolha('D024_Flag_Pre_Cadastro', 'Pré-cadastro', self::SIM_NAO, 'Todos')
            ->filtroEscolha('D024_Flag_Cliente', 'Cliente?', self::SIM_NAO)
            ->filtroEscolha('D024_Flag_Fornecedor', 'Fornecedor ?', self::SIM_NAO)
            ->filtro('D024_Flag_Curva_ABC', 'Curva ABC')
            ->filtro('D024_Flag_Contribuinte', 'Tipo')
            ->filtro('D024_Codigo_Regime_Tributario', 'CRT')
            ->filtro('D024_Observacoes', 'Observação')
            ->filtro('D024_Flag_Classe', 'Classe')
            ->filtro('D024_E_Mail', 'Email')
            ->filtro('D024_Dia_Visita', 'Dia visita')
            ->filtro('D046_Nome', 'Grupo');
        // grid.php: com separarClientePorEmpresa, só os clientes da empresa atual e os sem empresa.
        if ($contexto->configuracao('separarClientePorEmpresa') === 'S') {
            $grade->onde("(IFNULL(D024_C004_Id,0) = '" . $contexto->empresa . "' OR IFNULL(D024_C004_Id,0) = 0)");
        }
        return $grade->definicao();
    }
}
