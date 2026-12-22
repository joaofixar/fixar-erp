<?php

namespace Fx\Prog\Rel\Inadimplencia;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Fin\Receber\Titulos;
use Fx\Prog\Ven\Crm\Carteira;

/**
 * Os títulos a receber (T002) pelo mês de emissão da nota: vendido, recebido, a receber e atrasado.
 * O título sem nota fica na linha sem mês, como no legado. Diferente dele, de propósito: o total é
 * da empresa das linhas (o $extraTotal do grid.php:1338 soma todas), e a data de recebimento nula
 * conta como em aberto, como em Contas a Receber.
 */
final class Grade implements Parte
{
    private const VENDIDO = 'SUM(T002_Valor_Total)';
    private const RECEBIDO = 'SUM(IF(' . Titulos::RECEBIDO . ', T002_Valor_Recebido, 0))';
    private const RECEBER = 'SUM(' . Titulos::SALDO . ')';
    private const ATRASADO = 'SUM(IF(T002_Data_Vencimento < CURDATE(), ' . Titulos::SALDO . ', 0))';

    public function definicao(Contexto $contexto): Definicao
    {
        $valor = array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2);
        $percentual = $valor + array('colunaTotal' => false);
        $mes = "DATE_FORMAT(T007_Data_Emissao, '%Y-%m')";
        return Construtor::de('T002')
            ->juntar('LEFT JOIN T007 ON T007_Id = T002_T007_Id')
            ->juntar('LEFT JOIN D024 ON D024_Id = T002_D024_Id')
            ->juntar('LEFT JOIN D018 ON D018_Id = D024_D018_Id')
            ->juntar('LEFT JOIN D020 ON D020_Id = D024_D020_Id')
            ->juntar('LEFT JOIN C007 ON C007_Id = T007_C007_Id_Vendedor_Interno')
            ->onde('T002_C004_Id = ' . $contexto->empresa)
            ->onde('(T002_T002_Id_Agrupado <= 0 OR T002_T002_Id_Agrupado IS NULL)')
            ->onde("IFNULL(T002_Flag_Cancelada, 'N') <> 'S'")
            ->onde(Carteira::filtro($contexto, 'T002_D024_Id') ?? '')
            ->agrupar($mes)
            ->ordenar($mes)
            ->coluna("IFNULL({$mes}, '') as Chave", 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna("DATE_FORMAT(MIN(T007_Data_Emissao), '%m/%Y') as Mes", 'Mês', array('titulo' => true, 'colunaOrdenar' => false))
            ->coluna(self::VENDIDO . ' as Vendido', 'Vendido R$', $valor)
            ->coluna(self::RECEBIDO . ' as Recebido', 'Recebido R$', $valor)
            ->coluna(self::RECEBIDO . ' / ' . self::VENDIDO . ' * 100 as P_Recebido', '% Recebido', $percentual)
            ->coluna(self::RECEBER . ' as Receber', 'Receber R$', $valor)
            ->coluna(self::RECEBER . ' / ' . self::VENDIDO . ' * 100 as P_Receber', '% Receber', $percentual)
            ->coluna(self::ATRASADO . ' as Atrasado', 'Atrasado R$', $valor)
            ->coluna(self::ATRASADO . ' / ' . self::VENDIDO . ' * 100 as P_Atrasado', '% Atrasado', $percentual)
            ->filtro('T007_Data_Emissao', 'Emissão', 'data')
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia', 'Cliente', rapida: true)
            ->filtro('C007_Nome', 'Vendedor')
            ->filtro('D018_Uf', 'Estado')
            ->filtro('D020_Nome_Cidade', 'Cidade')
            ->definicao();
    }
}
