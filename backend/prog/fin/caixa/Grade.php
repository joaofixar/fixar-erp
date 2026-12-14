<?php

namespace Fx\Prog\Fin\Caixa;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * As contas (bancos e caixas, D007) da empresa com o saldo, como a grade fin003GridBancos
 * (fin003/grid.php:12). O clique abre a janela livre da conta com o extrato.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D007')
            ->onde('D007_C004_Id = ' . $contexto->empresa)
            ->onde("IFNULL(D007_Flag_Ativo, 'S') = 'S'")
            ->ordenar('D007_Nome_Banco ASC')
            ->coluna('D007_Id', 'Id', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('D007_Nome_Banco', 'Conta', array('titulo' => true))
            ->coluna('D007_Numero_Agencia', 'Agência', array('estreita' => true))
            ->coluna('D007_Numero_conta', 'Número', array('estreita' => true))
            ->coluna('D007_Valor_Saldo', 'Saldo', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2, 'colunaTotal' => true))
            ->coluna('D007_Nome_Contato', 'Contato')
            ->coluna('D007_Telefone', 'Telefone', array('estreita' => true))
            ->filtro('D007_Nome_Banco', 'Conta')
            ->definicao();
    }
}
