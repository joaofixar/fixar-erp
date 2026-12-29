<?php

namespace Fx\Prog\Imp\Podespesas;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Imp\Didespesas\Formulario as DaDi;

/** A despesa da PO (imp005FormDespesas, form.php:1306-1400). A alíquota e a fórmula ficam de fora: só serviam ao valor por fórmula, que não é calculado aqui (ADR 0073). */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        $simNao = array('S' => 'Sim', 'N' => 'Não');
        $formulario = Construtor::de('T300', 'T300_Id')
            ->secao('Despesa')
            ->escolhaDaBase('T300_D191_Id', 'Despesa', 'D191', 'D191_Id', 'D191_Descricao_Despesa', 'ORDER BY D191_Descricao_Despesa', true, array('largura' => 6))
            ->data('T300_Data', 'Data', array('value' => date('d/m/Y'), 'largura' => 3))
            ->valor('T300_Ordem', 'Ordem', 0, array('largura' => 3))
            ->escolha('T300_Flag_Tipo', 'Valor por', array('V' => 'Valor fixo', 'F' => 'Fórmula'), array('value' => 'V', 'largura' => 3))
            ->escolha('T300_Flag_ME', 'Valor em ME', $simNao, array('value' => 'N', 'largura' => 3))
            ->valor('T300_Cotacao_ME', 'Cotação ME', 4, array('largura' => 3))
            ->valor('T300_Valor', 'Valor', 4, array('largura' => 3))
            ->secao('Rateio')
            ->escolha('T300_Flag_Tipo_Rateio', 'Rateio', DaDi::RATEIOS, array('value' => 'C', 'largura' => 3));
        foreach (DaDi::SOMAS as $coluna => $rotulo) {
            $formulario->escolha('T300_Flag_Soma_' . $coluna, 'Somar ' . ($coluna === 'Custo' || $coluna === 'Preco_NFe' ? 'no ' : 'na ') . $rotulo, $simNao, array('value' => 'N', 'largura' => 3));
        }
        return $formulario
            // Sem a despesa, a conta não sabe o tipo dela.
            ->obrigatorio('T300_D191_Id')
            ->existe('T300_D191_Id', 'D191_Id')
            ->definicao();
    }
}
