<?php

namespace Fx\Prog\Cad\Despesascomex;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        // Os CASE são os callbacks tipoDespesaComex e tipoComex (cad017/grid_func-callback.php:42-75); o 7 e o
        // 8 do tipoDespesaComex não estão na ficha, mas o callback os mostra, para o dado antigo.
        return Construtor::de('D191')
            ->coluna('D191_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('D191_Descricao_Despesa', 'Despesa')
            ->coluna("CASE D191_Tipo_Despesa WHEN '2' THEN 'THC' WHEN '3' THEN 'SEGURO' WHEN '4' THEN 'SISCOMEX' WHEN '5' THEN 'AFRMM' WHEN '6' THEN 'FRETE' WHEN '7' THEN 'DESP.ACESSÓRIA' WHEN '8' THEN 'DESP.ADUANEIRA' ELSE 'OUTROS' END AS fx_tipo_despesa", 'Tipo Despesa')
            ->coluna("CASE D191_Tipo WHEN '1' THEN 'Outras despesas' WHEN '2' THEN 'Despesa Aduaneira' WHEN '3' THEN 'Despesa Acessória' ELSE '' END AS fx_tipo", 'Tipo')
            ->filtro('D191_Descricao_Despesa', 'Despesa')
            ->definicao();
    }
}
