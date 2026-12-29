<?php

namespace Fx\Prog\Imp\Podespesas;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Imp\Didespesas\Formulario as DaDi;

/** As despesas da PO (imp005GridDespesas, grid.php:1070-1105), com as células que ele edita e o valor em reais. */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        $editar = array('colunaEditar' => true);
        $valor = static fn (int $casas): array => array('colunaCasasDecimais' => (string) $casas, 'colunaAlinhar' => 'right');
        $grade = Construtor::de('T300')
            ->juntar('JOIN T295 ON T295_Id = T300_T295_Id')
            ->juntar('LEFT JOIN D190 ON D190_Id = T300_D190_Id')
            ->juntar('LEFT JOIN D191 ON D191_Id = T300_D191_Id')
            ->onde('T295_C004_Id = ' . $contexto->empresa)
            ->ordenar('T300_Ordem, T300_Id')
            ->coluna('T300_Id', 'Id', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T300_Ordem', 'Ordem', array('colunaAlinhar' => 'center') + $editar)
            ->coluna('D190_Tipo_Despesa', 'Pacote', array('estreita' => true))
            ->coluna('D191_Descricao_Despesa', 'Despesa', array('titulo' => true))
            ->coluna('T300_Data', 'Data', array('estreita' => true))
            ->coluna("CASE T300_Flag_Tipo_Rateio WHEN 'C' THEN 'Custo' ELSE 'Peso' END AS fx_rateio", 'Rateio')
            ->coluna("CASE T300_Flag_Tipo WHEN 'F' THEN 'Fórmula' ELSE 'Valor fixo' END AS fx_tipo", 'Valor por')
            ->coluna('T300_Flag_ME', 'ME', array('colunaAlinhar' => 'center'))
            ->coluna('T300_Cotacao_ME', 'Cot. ME', $valor(4) + $editar)
            ->coluna('T300_Valor', 'Valor', $valor(2) + $editar)
            ->coluna("T300_Valor * IF(T300_Flag_ME = 'S', T300_Cotacao_ME, 1) AS fx_reais", 'Valor R$', $valor(2) + array('colunaTotal' => true));
        foreach (DaDi::SOMAS as $coluna => $rotulo) {
            $grade->coluna('T300_Flag_Soma_' . $coluna, 'Soma ' . $rotulo, array('colunaAlinhar' => 'center') + $editar);
        }
        return $grade->filtro('D191_Descricao_Despesa', 'Despesa')->definicao();
    }
}
