<?php

namespace Fx\Prog\Fin\Projecao;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * A projeção por conta e mês da empresa (fin009GridProjecaoOrcamentaria): o projetado (T018_Valor)
 * contra o realizado que o Recalcular grava. As colunas ocultas do legado Tipo (D014_Flag_Plano),
 * (+)/(-) e Pagamento único aparecem, na ordem da grade antiga.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        $valor = array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2);
        return Construtor::de('T018')
            ->juntar('INNER JOIN D014 ON D014_Id = T018_D014_Id')
            ->juntar('LEFT JOIN D154 ON D154_Id = D014_D154_Id')
            ->juntar('LEFT JOIN D032 ON D032_Id = D014_D032_Id')
            ->onde("T018_C004_Id = '" . $contexto->empresa . "'")
            ->ordenar('T018_Ano, T018_Mes, D014_Grupo')
            ->coluna('T018_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T018_Ano', 'Ano', array('estreita' => true))
            ->coluna('T018_Mes', 'Mês', array('estreita' => true))
            ->coluna('D014_Dia_Vencimento', 'Dia', array('estreita' => true))
            ->coluna('D014_Grupo_DRE', 'DRE', array('estreita' => true, 'colunaEditar' => true, 'colunaEditarTodos' => true))
            ->coluna('D032_Descricao', 'Grupo')
            ->coluna("IF(D154_Id > 0, CONCAT(D154_Descricao, ' - ', D014_SubConta), D014_SubConta) as Conta", 'Conta', array('titulo' => true))
            ->coluna("CASE D014_Flag_Plano WHEN 'G' THEN 'Grupo' WHEN 'M' THEN 'Movimentação' ELSE '' END as Plano", 'Tipo', array('estreita' => true))
            ->coluna('T018_Valor', 'Valor projetado', $valor + array('colunaEditar' => true))
            ->coluna('T018_Flag_Confirmado', 'Confirmado', array('estreita' => true, 'colunaEditar' => true))
            ->coluna('T018_Valor_Receber', 'A receber', $valor)
            ->coluna('T018_Valor_Recebido', 'Recebido', $valor)
            ->coluna('T018_Valor_Pagar', 'A pagar', $valor)
            ->coluna('T018_Valor_Pago', 'Pago', $valor)
            ->coluna("CASE D014_Flag_Tipo WHEN 'RC' THEN 'Recebimento' WHEN 'PG' THEN 'Pagamento' ELSE '' END as Sinal", '(+)/(-)', array('estreita' => true))
            ->coluna("IF(D014_Flag_Pagamento_Unico = 'S', 'Sim', 'Não') as PagamentoUnico", 'Pagamento único', array('estreita' => true))
            ->coluna('T018_Valor_Saldo', 'Saldo projetado', $valor)
            ->filtro('T018_Ano', 'Ano')
            ->filtro('T018_Mes', 'Mês')
            ->definicao();
    }
}
