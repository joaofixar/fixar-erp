<?php

namespace Fx\Prog\Cad\Bancos;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D007')
            ->juntar('LEFT JOIN C004 ON C004_Id=D007_C004_Id')
            ->onde("D007_Flag_Ativo='S' AND D007_C004_Id = '" . $contexto->empresa . "'")
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            ->coluna('D007_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('D007_Nome_Banco', 'Conta')
            ->coluna('C004_Nome_Abreviado', 'Empresa')
            ->coluna('D007_CNPJ', 'CNPJ')
            ->coluna('D007_Nome_Contato', 'Contato')
            ->coluna('D007_DDD_Telefone', 'D007_DDD_Telefone', array('colunaExibir' => false))
            ->coluna('D007_Telefone', 'D007_Telefone', array('colunaExibir' => false))
            // Fica de fora a coluna livre TelefoneContato (campoTelefone).
            ->coluna('D007_Observacao', 'Observação')
            ->coluna('D007_Valor_Maximo_Boleto_Sem_Registro', 'Valor Máx. Boleto Sem Registro')
            ->filtro('D007_Nome_Banco', 'Conta')
            ->filtro('D007_CNPJ', 'CNPJ')
            ->filtro('D007_Nome_Contato', 'Contato')
            ->filtro('D007_Telefone', 'Telefone')
            ->definicao();
    }
}
