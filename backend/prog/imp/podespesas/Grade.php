<?php

namespace Fx\Prog\Imp\Podespesas;

use Fx\Dominio\Comex\Compra;
use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Imp\Didespesas\Formulario as DaDi;

/** As despesas da PO (imp005GridDespesas, grid.php:1070-1105), com as células que ele edita e o valor em reais. */
class Grade implements Parte
{
    protected const COMPRA = Compra::Po;

    public function definicao(Contexto $contexto): Definicao
    {
        $n = static::COMPRA->traduzir(...);
        $editar = array('colunaEditar' => true);
        $valor = static fn (int $casas): array => array('colunaCasasDecimais' => (string) $casas, 'colunaAlinhar' => 'right');
        $grade = Construtor::de($n('T300'))
            ->juntar($n('JOIN T295 ON T295_Id = T300_T295_Id'))
            ->juntar($n('LEFT JOIN D190 ON D190_Id = T300_D190_Id'))
            ->juntar($n('LEFT JOIN D191 ON D191_Id = T300_D191_Id'))
            ->onde($n('T295_C004_Id = ') . $contexto->empresa)
            ->ordenar($n('T300_Ordem, T300_Id'))
            ->coluna($n('T300_Id'), 'Id', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna($n('T300_Ordem'), 'Ordem', array('colunaAlinhar' => 'center') + $editar)
            ->coluna('D190_Tipo_Despesa', 'Pacote', array('estreita' => true))
            ->coluna('D191_Descricao_Despesa', 'Despesa', array('titulo' => true))
            ->coluna($n('T300_Data'), 'Data', array('estreita' => true))
            ->coluna($n("CASE T300_Flag_Tipo_Rateio WHEN 'C' THEN 'Custo' ELSE 'Peso' END AS fx_rateio"), 'Rateio')
            ->coluna($n("CASE T300_Flag_Tipo WHEN 'F' THEN 'Fórmula' ELSE 'Valor fixo' END AS fx_tipo"), 'Valor por')
            ->coluna($n('T300_Flag_ME'), 'ME', array('colunaAlinhar' => 'center'))
            ->coluna($n('T300_Cotacao_ME'), 'Cot. ME', $valor(4) + $editar)
            ->coluna($n('T300_Valor'), 'Valor', $valor(2) + $editar)
            ->coluna($n("T300_Valor * IF(T300_Flag_ME = 'S', T300_Cotacao_ME, 1) AS fx_reais"), 'Valor R$', $valor(2) + array('colunaTotal' => true));
        foreach (DaDi::SOMAS as $coluna => $rotulo) {
            $grade->coluna($n('T300_Flag_Soma_') . $coluna, 'Soma ' . $rotulo, array('colunaAlinhar' => 'center') + $editar);
        }
        return $grade->filtro('D191_Descricao_Despesa', 'Despesa')->definicao();
    }
}
