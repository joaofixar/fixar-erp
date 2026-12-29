<?php

namespace Fx\Prog\Imp\Didespesas;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * As despesas da D.I. (imp003GridDespesasNovo, src/hardness3/prog/imp/imp003/grid.php:1239-1420), com as células que
 * ele edita. Os documentos da despesa são do ticket 10.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        $editar = array('colunaEditar' => true);
        $valor = static fn (int $casas): array => array('colunaCasasDecimais' => (string) $casas, 'colunaAlinhar' => 'right') + $editar;
        $grade = Construtor::de('T168')
            ->juntar('JOIN T075 ON T075_Id = T168_T075_Id')
            ->juntar('LEFT JOIN D190 ON D190_Id = T168_D190_Id')
            ->onde('T075_C004_Id = ' . $contexto->empresa)
            ->ordenar('T168_Ordem, T168_Id')
            ->coluna('T168_Id', 'Id', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T168_Ordem', 'Ordem', array('colunaAlinhar' => 'center') + $editar)
            ->coluna('D190_Tipo_Despesa', 'Pacote', array('estreita' => true))
            ->coluna('T168_Descricao', 'Descrição', array('titulo' => true))
            ->coluna(self::rotulo('T168_Tipo_Despesa', Formulario::TIPOS_DE_DESPESA) . ' AS fx_despesa', 'Tipo de despesa')
            ->coluna(self::rotulo('T168_Tipo', Formulario::TIPOS) . ' AS fx_grupo', 'Grupo')
            ->coluna(self::rotulo('T168_Flag_Tipo_Rateio', Formulario::RATEIOS) . ' AS fx_rateio', 'Rateio')
            ->coluna(self::rotulo('T168_Flag_Base_Rateio', Formulario::BASES) . ' AS fx_base', 'Base rateio')
            ->coluna(self::rotulo('T168_Flag_Tipo', array('V' => 'Valor fixo', 'F' => 'Fórmula')) . ' AS fx_tipo', 'Valor por')
            ->coluna('T168_Aliquota', 'Alíquota', $valor(2))
            ->coluna('T168_Flag_ME', 'ME', array('colunaAlinhar' => 'center'))
            ->coluna('T168_Cotacao_ME', 'Cot. ME', $valor(4))
            ->coluna('T168_Valor', 'Valor', $valor(2))
            ->coluna('T168_Valor_Confirmado', 'Valor confirmado R$', $valor(2) + array('colunaTotal' => true));
        foreach (Formulario::SOMAS as $coluna => $rotulo) {
            $grade->coluna('T168_Flag_Soma_' . $coluna, 'Soma ' . $rotulo, array('colunaAlinhar' => 'center') + $editar);
        }
        return $grade
            ->coluna('T168_Data', 'Data', array('estreita' => true))
            ->coluna('T168_Data_Pagamento', 'Pagamento', array('estreita' => true))
            ->filtro('T168_Descricao', 'Descrição')
            ->filtro('T168_Valor', 'Valor', 'numero')
            ->filtroEscolha('T168_Tipo_Despesa', 'Tipo de despesa', Formulario::TIPOS_DE_DESPESA, 'Todas')
            ->definicao();
    }

    /** @param array<string, string> $rotulos */
    private static function rotulo(string $coluna, array $rotulos): string
    {
        $casos = '';
        foreach ($rotulos as $valor => $rotulo) {
            $casos .= " WHEN '" . $valor . "' THEN '" . $rotulo . "'";
        }
        return 'CASE ' . $coluna . $casos . " ELSE '' END";
    }
}
