<?php

namespace Fx\Prog\Cad\Pacotevalores;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        // cad017/grid.php:312-350; o pacote vem da lista filha. Os CASE são os callbacks tipoRateio,
        // baseRateio e tipoDespesa (grid_func-callback.php:7-40).
        return Construtor::de('D192')
            ->juntar('LEFT JOIN D191 ON D191_Id = D192_D191_Id')
            ->ordenar('D192_Ordem')
            ->coluna('D192_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('D192_Ordem', 'Ordem', array('colunaAlinhar' => 'center', 'colunaEditar' => true))
            ->coluna('D191_Descricao_Despesa', 'Despesa', array('colunaAlinhar' => 'left'))
            ->coluna("CASE D192_Flag_Tipo_Rateio WHEN 'C' THEN 'CUSTO' WHEN 'P' THEN 'PESO' ELSE '' END AS fx_rateio", 'Rateio', array('colunaAlinhar' => 'center'))
            ->coluna("CASE D192_Flag_Base_Rateio WHEN '1' THEN 'TOTAL DI' WHEN '2' THEN 'TOTAL ADIÇÃO' WHEN '3' THEN 'PESO ADIÇÃO' ELSE '' END AS fx_base", 'Base rateio', array('colunaAlinhar' => 'center'))
            ->coluna('D192_Flag_ME', 'ME', array('colunaAlinhar' => 'center'))
            ->coluna("CASE D192_Flag_Tipo WHEN 'F' THEN 'FÓRMULA' WHEN 'V' THEN 'VALOR FIXO' ELSE '' END AS fx_tipo", 'Tipo')
            ->coluna('D192_Aliquota', 'Alíquota', array('colunaCasasDecimais' => '2', 'colunaAlinhar' => 'center', 'colunaEditar' => true))
            ->coluna('D192_Valor', 'Valor', array('colunaCasasDecimais' => '2', 'colunaAlinhar' => 'right', 'colunaEditar' => true))
            ->coluna('D192_Flag_Soma_Base_IPI', 'Base IPI', array('colunaAlinhar' => 'center', 'colunaEditar' => true))
            ->coluna('D192_Flag_Soma_Base_ICMS', 'Base ICMS', array('colunaAlinhar' => 'center', 'colunaEditar' => true))
            ->coluna('D192_Flag_Soma_Base_PIS', 'Base PIS', array('colunaAlinhar' => 'center', 'colunaEditar' => true))
            ->coluna('D192_Flag_Soma_Base_COFINS', 'Base COFINS', array('colunaAlinhar' => 'center', 'colunaEditar' => true))
            ->coluna('D192_Flag_Soma_Base_II', 'Base II', array('colunaAlinhar' => 'center', 'colunaEditar' => true))
            ->coluna('D192_Flag_Soma_Custo', 'Custo', array('colunaAlinhar' => 'center', 'colunaEditar' => true))
            ->coluna('D192_Flag_Soma_Preco_NFe', 'Preço NFe', array('colunaAlinhar' => 'center', 'colunaEditar' => true))
            ->filtro('D191_Descricao_Despesa', 'Despesa')
            ->filtroEscolha('D192_Flag_Tipo', 'Tipo', Formulario::TIPOS)
            ->filtroEscolha('D192_Flag_Tipo_Rateio', 'Rateio', Formulario::RATEIOS)
            ->definicao();
    }
}
