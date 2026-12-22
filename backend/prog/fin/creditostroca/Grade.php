<?php

namespace Fx\Prog\Fin\Creditostroca;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** Os clientes ativos com crédito troca (fin001GridCreditoTrocaCentral): gerado, utilizado e saldo. */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        $grade = Construtor::de('D024')->juntar(Creditos::JUNCAO);
        foreach (Creditos::condicoes($contexto) as $condicao) {
            $grade->onde($condicao);
        }
        $valor = array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2);
        return $grade
            ->ordenar('D024_Nome_Empresa ASC')
            ->coluna('D024_Id', 'Código', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Razão social', array('titulo' => true))
            ->coluna('D024_Nome_Fantasia', 'Nome fantasia')
            ->coluna("IF(D024_Cnpj != '', D024_Cnpj, D024_Cpf) as Documento", 'CPF/CNPJ', array('estreita' => true))
            ->coluna(Creditos::GERADO . ' as Credito_Gerado', 'Crédito gerado', $valor)
            ->coluna(Creditos::UTILIZADO . ' as Credito_Utilizado', 'Utilizado', $valor)
            ->coluna('(' . Creditos::GERADO . ' - ' . Creditos::UTILIZADO . ') as Saldo_Em_Aberto', 'Saldo em aberto', $valor)
            ->filtro('D024_Id', 'Código', 'numero')
            ->filtro('D024_Nome_Empresa', 'Razão social')
            ->filtro('D024_Nome_Fantasia', 'Nome fantasia')
            ->filtro('D024_Cnpj, D024_Cpf', 'CPF/CNPJ')
            ->definicao();
    }
}
