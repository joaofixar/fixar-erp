<?php

namespace Fx\Prog\Est\Terceiros;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;

/**
 * est003GridEstoqueDeTerceiros (indicador 2) e est003GridEstoqueEmTerceiros (indicador 1).
 * A linha é o produto com o participante; a chave fica o produto.
 */
final class Grade
{
    public static function lista(Contexto $contexto, int $indicador, string $titulo): Definicao
    {
        $sinal = $indicador === 2 ? "IF(T001_Flag_Operacao = 'S', -1, 1)" : "IF(T001_Flag_Operacao = 'S', 1, -1)";
        $grade = Construtor::de('T001')
            ->coluna('D009_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D001_Codigo_Produto', 'Código')
            ->coluna('D001_Descricao_Produto', 'Descrição')
            ->coluna('D037_Unidade', 'Unidade')
            ->coluna("IF(T001_Flag_Operacao = 'E' AND T001_T008_Id IS NULL, Forn.D024_Nome_Empresa, Cli.D024_Nome_Empresa) as participante", 'Participante')
            ->coluna('SUM(T001_Quantidade * ' . $sinal . ') as estoque', $titulo, array('colunaCasasDecimais' => '2'))
            ->filtro('D001_Codigo_Produto', 'Código', 'texto', true)
            ->filtro('D001_Descricao_Produto', 'Descrição')
            ->juntar('LEFT JOIN D009 ON D009_Id = T001_D009_Id')
            ->juntar('LEFT JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('LEFT JOIN D001 ON D001_Id = D049_D001_Id')
            ->juntar('LEFT JOIN D037 ON D037_Id = D001_D037_Id')
            ->juntar('LEFT JOIN T066 ON T066_Id = T001_T066_Id')
            ->juntar('LEFT JOIN D004 ON D004_Id = T066_D004_Id');
        if ($indicador === 2) {
            $grade = $grade
                ->juntar('LEFT JOIN T013 ON T013_Id = T001_T013_Id')
                ->juntar('LEFT JOIN D024 AS Forn ON Forn.D024_Id = IFNULL(T013_D024_Id_Participante, T001_D024_Id)');
        } else {
            $grade = $grade->juntar('LEFT JOIN D024 AS Forn ON Forn.D024_Id = T001_D024_Id');
        }
        return $grade
            ->juntar('LEFT JOIN D024 AS Cli ON Cli.D024_Id = T001_D024_Id_Cliente')
            ->onde('D009_C004_Id = ' . $contexto->empresa)
            ->onde('D004_Indicador_Propriedade = ' . $indicador)
            ->onde("(T001_Flag_Operacao = 'S' OR T001_Flag_Operacao = 'E')")
            ->agrupar("D009_Id, IF(T001_Flag_Operacao = 'E' AND T001_T008_Id IS NULL, Forn.D024_Id, Cli.D024_Id)")
            ->ordenar('D001_Codigo_Produto')
            ->definicao();
    }
}
