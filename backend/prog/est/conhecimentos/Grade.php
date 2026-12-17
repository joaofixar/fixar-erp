<?php

namespace Fx\Prog\Est\Conhecimentos;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * O est005GridConhecimentos (src/hardness3/prog/est/est005/grid.php:15-183): os conhecimentos de
 * entrada da empresa. Ficam de fora, até a escrita migrar, as colunas de ação (XML, Cancelar,
 * Excluir) e a cor do cancelado.
 */
final class Grade implements Parte
{
    /** O vencimento da conta agrupada, se houver; senão o da própria (grid.php:26). */
    private const FINANCEIRO = 'IF(agrupado.T015_Id>0,agrupado.T015_Data_Vencimento,original.T015_Data_Vencimento)';

    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T084')
            ->juntar('LEFT JOIN C007 ON C007_Id=T084_C007_Id')
            ->juntar('LEFT JOIN D022 ON D022_Id=T084_D022_Id')
            ->juntar('LEFT JOIN D024 ON D024_Id=T084_D024_Id')
            ->juntar('LEFT JOIN T015 AS original ON original.T015_T084_Id=T084_Id')
            ->juntar("LEFT JOIN T015 AS agrupado ON original.T015_T015_Id_Agrupado=agrupado.T015_Id AND agrupado.T015_Flag_Cancelada!='S'")
            ->juntar('LEFT JOIN D006 ON D006_Id=T084_D006_Id')
            ->juntar('LEFT JOIN T085 ON T084_Id=T085_T084_Id')
            ->juntar('LEFT JOIN T013 ON T013_Id=T085_T013_Id')
            ->juntar('LEFT JOIN T007 ON T007_Id=T085_T007_Id')
            ->juntar('LEFT JOIN T084A ON T084_Id = T084A_T084_Id')
            // grid.php:84-86.
            ->onde('T084_C004_Id = ' . $contexto->empresa)
            ->onde("T084_Flag_Entrada_Saida = 'E'")
            ->agrupar('T084_Id')
            // O legado não fixa a ordem. O mais novo primeiro.
            ->ordenar('T084_Id DESC')
            ->coluna('T084_Id', 'Id', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T084_Numero_Conhecimento', 'Conhecimento', array('estreita' => true, 'titulo' => true))
            ->coluna('T084_Tipo_Nota', 'Tipo nota', array('estreita' => true))
            // verificaTomadora (est005/grid_func-callback.php:58-68).
            ->coluna("CASE T084A_Flag_Empresa_Tomadora WHEN 'S' THEN 'SIM' WHEN 'N' THEN 'NÃO' ELSE '-' END as Tomadora", 'Tomadora', array('estreita' => true))
            ->coluna('T084_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('T084_Data_Lancamento', 'Lançamento', array('estreita' => true))
            ->coluna(self::FINANCEIRO . ' as Financeiro', 'Financeiro', array('estreita' => true))
            ->coluna('D006_Codigo_CFOP', 'CFOP', array('estreita' => true))
            ->coluna('D022_Id', 'Cód', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('D022_Nome_Empresa', 'Transportadora')
            ->coluna('D024_Nome_Empresa', 'Fornecedor/Cliente')
            ->coluna('T084_Valor_Conhecimento', 'Valor', self::total())
            ->coluna('T084_Valor_Base_ICMS', 'Base ICMS', self::valor())
            ->coluna('T084_Aliquota_ICMS', 'Aliq. ICMS', self::valor() + array('colunaTotal' => false))
            ->coluna('T084_Valor_ICMS', 'Valor ICMS', self::total())
            ->coluna('T084_Valor_ICMS_ST', 'Valor ST', self::total())
            ->coluna('T084_Valor_Base_PIS', 'Base PIS', self::valor())
            ->coluna('T084_Aliquota_PIS', 'Aliq. PIS', self::valor() + array('colunaTotal' => false))
            ->coluna('T084_Valor_PIS', 'Valor PIS', self::valor())
            ->coluna('T084_Valor_Base_COFINS', 'Base COFINS', self::valor())
            ->coluna('T084_Aliquota_COFINS', 'Aliq. COFINS', self::valor() + array('colunaTotal' => false))
            ->coluna('T084_Valor_COFINS', 'Valor COFINS', self::valor())
            ->coluna("group_concat(ifnull(T007_Numero_Nota_Fiscal,''),ifnull(T013_Numero_Nota_Fiscal,'') order by T085_Id separator ', ') as Notas", 'Notas')
            ->coluna('SUM(T007_Valor_Frete_Calculado) as Frete_Calculado', 'Frete calculado', self::valor())
            ->coluna('C007_Primeiro_Nome', 'Usuário')
            ->coluna('(SELECT Original.T084_Numero_Conhecimento FROM T084 AS Original WHERE Original.T084_Id = T084A_Cte_Original_Id) as Conhecimento_Original', 'Conhec. original', array('estreita' => true))
            ->coluna("IF(T084A_Cte_Original_Id > 0,'SIM','NÃO') as Complementar", 'CT-e compl.', array('estreita' => true))
            ->coluna('T084A_Peso_Base_Calculo', 'Peso base cálculo', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T084A_Peso_Cubado', 'Peso cubado', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T084A_Peso_Real', 'Peso real', array('tipo' => 'numero', 'estreita' => true))
            ->filtro('T084_Numero_Conhecimento', 'Conhecimento', 'numero')
            ->filtro('T013_Numero_Nota_Fiscal, T007_Numero_Nota_Fiscal', 'N.F.', 'numero')
            ->filtro('D022_Nome_Empresa', 'Transportadora')
            ->filtro('T084_Data_Emissao', 'Emissão', 'data')
            ->filtro('T084_Data_Lancamento', 'Lançamento', 'data')
            ->filtro(self::FINANCEIRO, 'Financeiro', 'data')
            ->filtro('D024_Nome_Empresa', 'Fornecedor')
            ->filtroEscolha('T084_Tipo_Nota', 'Tipo nota', array('EMITIDA' => 'Emitidas', 'RECEBIDA' => 'Recebidas'), 'Todas')
            ->filtroEscolha('T084A_Flag_Empresa_Tomadora', 'Tomadora', array('S' => 'Sim', 'N' => 'Não'), 'Todas')
            ->definicao();
    }

    /** Valor com duas casas. */
    public static function valor(): array
    {
        return array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => '2');
    }

    /** Valor que o rodapé soma (os $totais do legado, grid.php:139-144). */
    public static function total(): array
    {
        return self::valor() + array('colunaTotal' => true);
    }
}
