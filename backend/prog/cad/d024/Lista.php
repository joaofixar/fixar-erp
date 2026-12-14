<?php

namespace Fx\Prog\Cad\D024;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Prog\Ven\Crm\Carteira;

/**
 * A lista de quem tem um papel na D024. Parte da grade do cad001 (src/hardness3/prog/cad/cad001/grid.php,
 * cad001gridPrincipal), com o flag do papel fixo na consulta: a tela de
 * clientes não lista fornecedor, e a de fornecedores não lista cliente.
 *
 * As abas ao lado vêm do cad001tabPrincipal (prog/cad/cad001/tab.php:17): Inativos é a mesma
 * lista com os inativos (cad001gridClientesInativos, grid.php:480) e Contatos lista a D013 de quem
 * tem o papel (cad001gridClientesContatos, grid.php:850). Trabalho e Importar CSV ficaram fora.
 */
final class Lista
{
    public const INATIVOS = 'inativos';
    public const CONTATOS = 'contatos';

    /** @return array<string, string> */
    public static function abas(): array
    {
        return array(self::INATIVOS => 'Inativos', self::CONTATOS => 'Contatos');
    }

    public static function daAba(string $nome, Contexto $contexto, Papel $papel): ?Definicao
    {
        return match ($nome) {
            self::INATIVOS => self::definicao($contexto, $papel, false),
            self::CONTATOS => self::contatos($contexto, $papel),
            default => null,
        };
    }

    public static function definicao(Contexto $contexto, Papel $papel, bool $ativos = true): Definicao
    {
        $grade = Construtor::de('D024')
            ->juntar('left join D020 on D020_Id=D024_D020_Id')
            ->juntar('left join D018 on D018_Id=D024_D018_Id')
            ->onde($papel->flag . "='S'")
            // gridLinha do legado: os inativos ficam fora da grade, e só eles na aba Inativos.
            ->onde($ativos ? "D024_Flag_Ativo='S'" : "D024_Flag_Ativo='N'")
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
            ->filtro('D018_UF', 'UF')
            ->filtro('D024_Data_Cadastro', 'Data de cadastro', 'data');
        return self::daEmpresa($grade, $contexto, $papel)->definicao();
    }

    /** Um contato por linha; abrir a linha abre a ficha do cadastro dono dele. */
    private static function contatos(Contexto $contexto, Papel $papel): Definicao
    {
        $grade = Construtor::de('D013')
            ->juntar('inner join D024 on D024_Id=D013_D024_Id')
            ->juntar('left join D020 on D020_Id=D024_D020_Id')
            ->juntar('left join D018 on D018_Id=D024_D018_Id')
            ->onde($papel->flag . "='S'")
            ->ordenar('D024_Nome_Empresa, D013_Nome_Contato, D013_Id')
            ->coluna('D013_Id', '', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D024_Id', 'Código', array('abrir' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Empresa', array('titulo' => true))
            ->coluna('D013_Nome_Contato', 'Contato')
            ->coluna('D013_E_Mail', 'E-mail')
            ->coluna("concat(D013_DDD_Telefone_1,'-',D013_Telefone_1) as D013_Telefone_1", 'Telefone', array('estreita' => true))
            ->coluna("concat(D013_DDD_Celular,'-',D013_Celular) as D013_Celular", 'Celular', array('estreita' => true))
            ->coluna('D013_Tipo_Contato', 'Tipo', array('estreita' => true))
            ->coluna("IF(D013_Flag_Ativo = 'S', 'SIM', 'NÃO') as D013_Ativo", 'Ativo', array('estreita' => true))
            ->coluna('D020_Nome_Cidade', 'Cidade')
            ->coluna('D018_UF', 'UF', array('estreita' => true))
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia', 'Empresa')
            ->filtro('D024_Id', 'Código', 'numero')
            ->filtro('D013_Nome_Contato', 'Contato')
            ->filtro('D013_Telefone_1, D013_Telefone_2, D013_Celular', 'Telefone')
            ->filtro('D013_E_Mail', 'E-mail')
            ->filtro('D020_Nome_Cidade', 'Cidade')
            ->filtro('D018_UF', 'UF');
        return self::daEmpresa($grade, $contexto, $papel)->definicao();
    }

    /**
     * grid.php: com separarClientePorEmpresa, só os da empresa atual e os sem empresa. O vendedor
     * de fato vê só os clientes da carteira dele (Carteira.php).
     */
    private static function daEmpresa(Construtor $grade, Contexto $contexto, ?Papel $papel = null): Construtor
    {
        if ($papel !== null && $papel->comercial) {
            $grade->onde(Carteira::filtro($contexto, 'D024_Id') ?? '');
        }
        if ($contexto->configuracao('separarClientePorEmpresa') === 'S') {
            $grade->onde("(IFNULL(D024_C004_Id,0) = '" . $contexto->empresa . "' OR IFNULL(D024_C004_Id,0) = 0)");
        }
        return $grade;
    }
}
