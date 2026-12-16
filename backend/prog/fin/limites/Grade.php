<?php

namespace Fx\Prog\Fin\Limites;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Ven\Crm\Carteira;

/**
 * O limite de crédito dos clientes, a aba Clientes da Análise de Crédito do legado
 * (fin007/grid.php:195): limite, crédito liberado, o que está em aberto e o saldo do limite.
 */
final class Grade implements Parte
{
    public const ABERTO = "(SELECT IFNULL(SUM(T002_Valor_Saldo), 0) FROM T002 WHERE T002_D024_Id = D024_Id AND (T002_Data_Recebimento IS NULL OR T002_Data_Recebimento = '0000-00-00')"
        . " AND IFNULL(T002_Flag_Cancelada, 'N') <> 'S' AND IFNULL(T002_T002_Id_Agrupado, 0) <= 0)";
    public const VENCIDO = "(SELECT IFNULL(SUM(T002_Valor_Saldo), 0) FROM T002 WHERE T002_D024_Id = D024_Id AND (T002_Data_Recebimento IS NULL OR T002_Data_Recebimento = '0000-00-00')"
        . " AND IFNULL(T002_Flag_Cancelada, 'N') <> 'S' AND IFNULL(T002_T002_Id_Agrupado, 0) <= 0 AND T002_Data_Vencimento < CURDATE())";

    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D024')
            ->onde("D024_Flag_Cliente = 'S'")
            ->onde("IFNULL(D024_Flag_Ativo, 'S') = 'S'")
            ->onde(Carteira::filtro($contexto, 'D024_Id') ?? '')
            ->ordenar('D024_Nome_Empresa ASC')
            ->coluna('D024_Id', 'Código', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Razão social', array('titulo' => true))
            ->coluna('D024_Nome_Fantasia', 'Fantasia')
            ->coluna("IF(D024_Flag_Liberado = 'S', 'Liberado', 'Bloqueado') as Credito", 'Crédito', array('estreita' => true, 'tons' => array('Liberado' => 'sucesso', 'Bloqueado' => 'perigo')))
            ->coluna('D024_Valor_Limite', 'Limite', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2))
            ->coluna(self::ABERTO . ' as Aberto', 'Em aberto', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2))
            ->coluna(self::VENCIDO . ' as Vencido', 'Vencido', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2))
            ->coluna('IFNULL(D024_Valor_Limite, 0) - ' . self::ABERTO . ' as SaldoLimite', 'Saldo do limite', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2, 'colunaTotal' => false))
            ->coluna('D024_Observacao_Financeiro', 'Obs. comercial')
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia, D024_Cnpj', 'Cliente')
            ->filtroEscolha('D024_Flag_Liberado', 'Crédito', array('S' => 'Liberado', 'N' => 'Bloqueado'))
            ->definicao();
    }
}
