<?php

namespace Fx\Prog\Imp\Didespesas;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * A despesa da D.I. (imp003FormDespesas, src/hardness3/prog/imp/imp003/form.php:1715-1815), mais o que o Hardness só
 * edita na grade: a ordem, o valor confirmado e o pagamento (grid.php:1244-1271).
 */
final class Formulario implements Parte
{
    public const TIPOS_DE_DESPESA = array('1' => 'Outros', '2' => 'THC', '3' => 'Seguro', '4' => 'Siscomex', '5' => 'AFRMM', '6' => 'Frete');
    public const TIPOS = array('1' => 'Outras', '2' => 'Aduaneira', '3' => 'Acessórias');
    public const RATEIOS = array('C' => 'Custo', 'P' => 'Peso');
    public const BASES = array('1' => 'Total DI', '2' => 'Total Adição', '3' => 'Peso Adição');
    /** Onde a despesa soma: a coluna T168_Flag_Soma_* e o rótulo. */
    public const SOMAS = array('Base_II' => 'base II', 'Base_IPI' => 'base IPI', 'Base_PIS' => 'base PIS', 'Base_COFINS' => 'base COFINS', 'Base_ICMS' => 'base ICMS', 'Custo' => 'custo', 'Preco_NFe' => 'preço NFe');

    public function definicao(Contexto $contexto): Definicao
    {
        $simNao = array('S' => 'Sim', 'N' => 'Não');
        $formulario = Construtor::de('T168', 'T168_Id')
            ->secao('Despesa')
            ->texto('T168_Descricao', 'Descrição', array('maximo' => 100, 'largura' => 6))
            ->data('T168_Data', 'Data', array('value' => date('d/m/Y'), 'largura' => 3))
            ->data('T168_Data_Pagamento', 'Pagamento', array('largura' => 3))
            ->escolha('T168_Tipo_Despesa', 'Tipo de despesa', self::TIPOS_DE_DESPESA, array('value' => '1', 'largura' => 3))
            ->escolha('T168_Tipo', 'Grupo', array('0' => '...') + self::TIPOS, array('value' => '0', 'largura' => 3))
            ->escolha('T168_Flag_Tipo', 'Valor por', array('0' => '...', 'V' => 'Valor fixo', 'F' => 'Fórmula'), array('value' => 'V', 'largura' => 3))
            ->valor('T168_Aliquota', 'Alíquota', 2, array('largura' => 3))
            ->escolha('T168_Flag_ME', 'Valor em ME', $simNao, array('value' => 'N', 'largura' => 3))
            ->valor('T168_Cotacao_ME', 'Cotação ME', 4, array('largura' => 3))
            ->valor('T168_Valor', 'Valor', 4, array('largura' => 3))
            ->valor('T168_Valor_Confirmado', 'Valor confirmado R$', 4, array('largura' => 3))
            ->valor('T168_Ordem', 'Ordem', 0, array('largura' => 2))
            ->secao('Rateio')
            ->escolha('T168_Flag_Tipo_Rateio', 'Rateio', self::RATEIOS, array('value' => 'C', 'largura' => 3))
            ->escolha('T168_Flag_Base_Rateio', 'Base rateio', array('0' => '...') + self::BASES, array('value' => '1', 'largura' => 3));
        foreach (self::SOMAS as $coluna => $rotulo) {
            $formulario->escolha('T168_Flag_Soma_' . $coluna, 'Somar ' . ($coluna === 'Custo' || $coluna === 'Preco_NFe' ? 'no ' : 'na ') . $rotulo, $simNao, array('value' => 'N', 'largura' => 3));
        }
        return $formulario
            // configuracoes/T168.php.
            ->obrigatorio('T168_Descricao')
            ->obrigatorio('T168_Data')
            ->obrigatorio('T168_Flag_ME')
            ->definicao();
    }
}
