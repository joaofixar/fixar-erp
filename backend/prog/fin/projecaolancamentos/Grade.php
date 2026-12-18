<?php

namespace Fx\Prog\Fin\Projecaolancamentos;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * Os lançamentos (T019) que formam o realizado da projeção (fin009GridLancamentos), de todas as
 * empresas, como o legado (a spec só restringe onde o Hardness restringia); a coluna Empresa diz de qual.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T019')
            ->juntar('LEFT JOIN D024 ON D024_Id = T019_D024_Id')
            ->juntar('LEFT JOIN D027 ON D027_Id = T019_D027_Id')
            ->juntar('LEFT JOIN D031 ON D031_Id = T019_D031_Id')
            ->juntar('LEFT JOIN D014 ON D014_Id = T019_D014_Id')
            ->juntar('LEFT JOIN T216 ON T216_T019_Id = T019_Id')
            ->juntar('LEFT JOIN D007 ON D007_Id = T019_D007_Id')
            ->juntar('LEFT JOIN C004 ON C004_Id = T019_C004_Id')
            ->ordenar('T019_Data_Lancamento DESC, T019_Id DESC')
            ->coluna('T019_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('C004_Nome_Abreviado', 'Empresa', array('estreita' => true))
            ->coluna('D007_Nome_Banco', 'Banco', array('estreita' => true))
            ->coluna('T019_Data_Lancamento', 'Data', array('tipo' => 'data', 'estreita' => true))
            ->coluna('T019_D014_Id', 'Conta', array('colunaEditar' => true, 'colunaEditarTodos' => true))
            ->coluna('T019_Referente', 'Descrição', array('titulo' => true))
            ->coluna('T019_Complemento', 'Complemento')
            ->coluna('T019_Valor_Lancamento', 'Valor', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2))
            ->coluna('IF(D027_Id > 0, D027_Portador, D031_Portador) as Portador', 'Portador')
            ->coluna('D024_Nome_Fantasia', 'Cliente/Fornecedor')
            ->coluna('T019_Observacao', 'Observação')
            ->coluna('T216_T215_Id', 'Extrato', array('estreita' => true))
            ->filtro('T019_Data_Lancamento', 'Data', 'data')
            ->filtro('T019_Referente, T019_Complemento, D024_Nome_Fantasia', 'Descrição')
            ->filtro('C004_Nome_Abreviado', 'Empresa')
            ->definicao();
    }
}
