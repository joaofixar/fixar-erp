<?php

namespace Fx\Prog\Est\Conhecimentosdofornecedor;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Conhecimentos\Grade as DosConhecimentos;

/**
 * O srm001GridConhecimentosFornecedor (src/hardness3/prog/srm/srm001/grid.php:805-900). Difere do
 * est005: não separa entrada de saída e o financeiro é o vencimento da conta não cancelada. O
 * fornecedor entra pela lista filha (T084_D024_Id). Ficam de fora Cancelar e Excluir.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T084')
            ->juntar('left join C007 on C007_Id=T084_C007_Id')
            ->juntar('left join D022 on D022_Id=T084_D022_Id')
            ->juntar('left join D024 on D024_Id=T084_D024_Id')
            ->juntar("left join T015 on T015_T084_Id=T084_Id and T015_Flag_Cancelada!='S'")
            ->juntar('left join D006 on T084_D006_Id=D006_Id')
            ->juntar('left join T085 on T085_T084_Id = T084_Id')
            ->juntar('left join T013 on T085_T013_Id = T013_Id')
            // grid.php:847-849.
            ->onde('T084_C004_Id = ' . $contexto->empresa)
            ->agrupar('T084_Id')
            ->ordenar('T084_Id DESC')
            ->coluna('T084_Id', 'Id', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T084_Numero_Conhecimento', 'Conhecimento', array('estreita' => true, 'titulo' => true))
            ->coluna('T084_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('T084_Data_Lancamento', 'Lançamento', array('estreita' => true))
            ->coluna('T015_Data_Vencimento', 'Financeiro', array('estreita' => true))
            ->coluna('D006_Codigo_CFOP', 'CFOP', array('estreita' => true))
            ->coluna('D022_Id', 'Cód', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('D022_Nome_Empresa', 'Transportadora')
            ->coluna('T084_Valor_Conhecimento', 'Valor', DosConhecimentos::total())
            ->coluna('T084_Valor_ICMS', 'ICMS', DosConhecimentos::total())
            ->coluna('D024_Nome_Empresa', 'Fornecedor')
            // validaNotasLancadas (srm001/grid_func-callback.php:188-197): o ícone quando fechado.
            ->coluna("IF(T084_Flag_Fechado='S','Sim','') as Notas", 'Notas', array('estreita' => true))
            ->coluna('C007_Primeiro_Nome', 'Usuário')
            ->filtro('T084_Numero_Conhecimento', 'Conhecimento', 'numero')
            ->filtro('T013_Numero_Nota_Fiscal', 'N.F.', 'numero')
            ->filtro('D022_Nome_Empresa', 'Transportadora')
            ->filtro('T084_Data_Emissao', 'Emissão', 'data')
            ->filtro('T084_Data_Lancamento', 'Lançamento', 'data')
            ->filtro('T015_Data_Vencimento', 'Financeiro', 'data')
            // O filtro Fornecedor do srm001 fica de fora: a lista filha já fixa o fornecedor.
            ->definicao();
    }
}
