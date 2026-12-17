<?php

namespace Fx\Prog\Est\Coletas;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;

/** est003/grid.php:2068, 2335 e 2528. $estagio é 5, 6 ou coletado. */
final class Grade
{
    public static function lista(Contexto $contexto, string $estagio): Definicao
    {
        $empresa = $contexto->empresa;
        if ($estagio !== '5' && $estagio !== '6' && $estagio !== 'coletado') {
            $estagio = '5';
        }
        $recorte = $estagio === 'coletado'
            ? "T224_Data_Hora_Coleta != '0000-00-00 00:00:00'"
            : "T224_Flag_Status = '" . $estagio . "'";
        return Construtor::de('T224')
            ->coluna('T224_Id', 'OC', array('chavePrimaria' => true))
            ->coluna('T224_T218_Id', 'Cot')
            ->coluna('T224_Data_Emissao', 'Emissão')
            ->coluna('D024_Nome_Empresa', 'Fornecedor')
            ->coluna("CONCAT(IFNULL(D013_Nome_Contato, ''), ' ', IFNULL(D013_DDD_Telefone_1, ''), '-', IFNULL(D013_Telefone_1, '')) as contato", 'Contato')
            ->coluna('D018_UF', 'UF')
            ->coluna('T224_Valor_Total', 'Valor Total', array('colunaCasasDecimais' => '2'))
            ->coluna('SUM(DISTINCT CONCAT(T225_Valor_Preco_Unitario * T225_Quantidade_Pendente_3(T225_Id), T225_Id)) as valorPendente', 'Valor pendente', array('colunaCasasDecimais' => '2'))
            ->coluna('(SELECT COUNT(DISTINCT item.T225_Id) FROM T225 AS item WHERE item.T225_T224_Id = T224_Id) as itens', 'Itens')
            ->coluna('comprador.C007_Primeiro_Nome', 'Comprador')
            ->filtro('T224_Id', 'OC', 'numero')
            ->filtro('D024_Nome_Empresa', 'Fornecedor', 'texto', true)
            ->juntar('LEFT JOIN D024 ON D024_Id = T224_D024_Id')
            ->juntar('LEFT JOIN D018 ON D018_Id = D024_D018_Id')
            ->juntar('LEFT JOIN D013 ON D013_Id = T224_D013_Id')
            ->juntar('LEFT JOIN C007 AS comprador ON comprador.C007_Id = T224_C007_Id_Vendedor_Interno')
            ->juntar("LEFT JOIN T225 ON T225_T224_Id = T224_Id AND T225_Flag_Cancelada != 'S'")
            ->onde('T224_C004_Id = ' . $empresa)
            ->onde('(T224_T224_Id_Agrupado <= 0 OR T224_T224_Id_Agrupado IS NULL)')
            ->onde($recorte)
            ->agrupar('T224_Id')
            ->ordenar('T224_Id DESC')
            ->definicao();
    }
}
