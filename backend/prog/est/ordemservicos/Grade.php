<?php

namespace Fx\Prog\Est\Ordemservicos;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * est016grid03 (src/hardness3/prog/est/est016/grid.php:724-761). O valor se edita na lista, como lá.
 * O status é o texto do validaCampoStatus (grid_func-callback.php:99-110), sem o HTML. Ficam de fora
 * a foto e o veículo.
 */
final class Grade implements Parte
{
    /** grid_func-callback.php:99-110. P e vazio são Pendente. */
    public const STATUS = "CASE T230_Status WHEN 'E' THEN 'Execução' WHEN 'C' THEN 'Concluído' WHEN 'N' THEN 'Cancelado' ELSE 'Pendente' END AS fx_status";

    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T230')
            ->juntar('LEFT JOIN T225 ON T225_Id = T230_T225_Id')
            ->juntar('LEFT JOIN D009 ON D009_Id = T225_D009_Id')
            ->juntar('LEFT JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('LEFT JOIN D001 ON D001_Id = D049_D001_Id')
            ->juntar('LEFT JOIN T212 ON T212_Id = T230_T212_Id')
            ->juntar('JOIN T224 ON T224_Id = T230_T224_Id')
            ->onde('T224_C004_Id = ' . $contexto->empresa)
            ->ordenar('T230_Id')
            ->coluna('T230_Id', 'OS', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T230_Titulo', 'Serviço', array('titulo' => true))
            ->coluna('T212_Nome', 'Tipo')
            ->coluna('D001_Descricao_Produto', 'Produto')
            ->coluna('T230_Valor_Unitario', 'Valor', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => '2', 'colunaEditar' => true))
            ->coluna('T230_Tempo_Estimado', 'Tempo Estimado', array('estreita' => true))
            ->coluna(self::STATUS, 'Status', array('estreita' => true))
            ->definicao();
    }
}
