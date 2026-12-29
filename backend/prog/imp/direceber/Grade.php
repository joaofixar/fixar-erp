<?php

namespace Fx\Prog\Imp\Direceber;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Ordens\Grade as Ordens;
use Fx\Prog\Ven\Crm\Carteira;

/** imp003GridContasReceber (grid.php:1619-1808), sem o cancelado, como em contas a pagar. */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T002')
            ->juntar('LEFT JOIN D024 ON D024_Id = T002_D024_Id')
            ->juntar('LEFT JOIN D027 ON D027_Id = T002_D027_Id')
            ->juntar('LEFT JOIN T117 ON T117_Id = T002_T117_Id')
            ->juntar('LEFT JOIN D014 ON D014_Id = T002_D014_Id')
            ->juntar('LEFT JOIN D154 ON D154_Id = D014_D154_Id')
            ->onde('T002_C004_Id = ' . $contexto->empresa)
            ->onde('IFNULL(T002_T002_Id_Agrupado, 0) <= 0')
            ->onde('T002_T075_Id > 0')
            ->onde("IFNULL(T002_Flag_Cancelada, '') != 'S'")
            // O vendedor de fato só vê os títulos da carteira dele, como no Contas a Receber.
            ->onde(Carteira::filtro($contexto, 'T002_D024_Id') ?? '')
            ->ordenar('T002_Id DESC')
            ->coluna('T002_Id', 'ID', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('D024_Id', 'Cód', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Cliente', array('titulo' => true))
            ->coluna('T002_Numero_Duplicata', 'N. dupli.', array('estreita' => true))
            ->coluna('T002_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('T002_Data_Vencimento', 'Vencimento', array('estreita' => true))
            // Título em aberto tem recebimento 0000-00-00.
            ->coluna("NULLIF(T002_Data_Recebimento, '0000-00-00') AS Recebimento", 'Recebimento', array('estreita' => true))
            ->coluna('T002_Valor_Duplicata', 'Valor', Ordens::valor())
            ->coluna('T002_Valor_Juros', 'Juros', Ordens::valor())
            ->coluna('T002_Valor_Desconto', 'Desconto', Ordens::valor())
            ->coluna('T002_Valor_Recebido', 'Recebido', Ordens::total())
            ->coluna('T002_Valor_Total', 'Total', Ordens::valor())
            ->coluna('T002_Valor_Saldo', 'Saldo', Ordens::total())
            ->coluna('D027_Portador', 'Portador')
            ->coluna('T117_Nosso_Numero', 'Nosso número')
            ->coluna("IF(D154_Id > 0, CONCAT(D154_Descricao, ' - ', D014_SubConta), D014_SubConta) AS Conta", 'Conta')
            ->coluna('T002_Observacao', 'Observação')
            ->filtro('D024_Nome_Fantasia, D024_Nome_Empresa', 'Cliente')
            ->filtro('T002_Numero_Duplicata', 'Duplicata')
            ->filtro('T002_Valor_Duplicata', 'Valor', 'numero')
            ->filtro('T002_Data_Emissao', 'Emissão', 'data')
            ->filtro('T002_Data_Vencimento', 'Vencimento', 'data')
            ->filtro('T002_Data_Recebimento', 'Recebimento', 'data')
            ->filtro('D027_Portador', 'Portador')
            ->filtro('D014_SubConta', 'Conta')
            ->filtro('T117_Nosso_Numero', 'Nosso número')
            ->definicao();
    }
}
