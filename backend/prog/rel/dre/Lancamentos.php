<?php

namespace Fx\Prog\Rel\Dre;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Definicao;

/**
 * O que forma cada linha da DRE. O valor vai com o sinal do lançamento (entrada positiva, saída
 * negativa): o rodapé sem filtro de linha é o lucro líquido.
 */
final class Lancamentos
{
    /** Os lançamentos que a DRE conta. */
    public const VALEM = "D014_Grupo_DRE IN ('1', '2', '3', '4', '5', '6', '7', '8') AND IFNULL(T019_Flag_Excluido, 'N') <> 'S'";

    private const GRUPOS = array('6' => 'Receita bruta', '4' => 'Impostos', '7' => 'Devoluções', '8' => 'Fornecedores', '1' => 'Despesa venda', '2' => 'Despesa administrativa', '3' => 'Participação sócios', '5' => 'Investimentos');
    private const ORDEM = "FIELD(D014_Grupo_DRE, '6', '4', '7', '8', '1', '2', '3', '5')";
    private const VALOR = array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2);

    public static function porConta(): Definicao
    {
        return self::base()
            ->agrupar('D014_Id, C004_Id')
            ->ordenar(self::ORDEM . ', D014_SubConta, D014_Id, C004_Id')
            ->coluna("CONCAT(D014_Id, '-', C004_Id) as Chave", 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna(self::linha(), 'Linha')
            ->coluna('D014_SubConta', 'Conta', array('titulo' => true))
            ->coluna('C004_Nome_Abreviado', 'Empresa')
            ->coluna('SUM(T019_Valor_Lancamento) as Valor', 'Valor', self::VALOR)
            ->definicao();
    }

    public static function umAUm(): Definicao
    {
        return self::base()
            ->ordenar('T019_Data_Lancamento, T019_Id')
            ->coluna('T019_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T019_Data_Lancamento', 'Data', array('estreita' => true))
            ->coluna(self::linha(), 'Linha')
            ->coluna('D014_SubConta', 'Conta', array('titulo' => true))
            ->coluna('C004_Nome_Abreviado', 'Empresa')
            ->coluna('D024_Nome_Empresa', 'Cliente')
            ->coluna('T019_Referente', 'Referente')
            ->coluna('T019_Complemento', 'Complemento')
            ->coluna('T019_Valor_Lancamento', 'Valor', self::VALOR)
            ->definicao();
    }

    private static function linha(): string
    {
        $casos = '';
        foreach (self::GRUPOS as $grupo => $nome) {
            $casos .= " WHEN '{$grupo}' THEN '{$nome}'";
        }
        return "CASE D014_Grupo_DRE{$casos} END as Linha";
    }

    private static function base(): Construtor
    {
        return Construtor::de('T019')
            ->juntar('INNER JOIN D014 ON D014_Id = T019_D014_Id')
            ->juntar('INNER JOIN C004 ON C004_Id = T019_C004_Id')
            ->juntar('LEFT JOIN D024 ON D024_Id = T019_D024_Id')
            ->onde(self::VALEM)
            ->filtroObrigatorio()
            ->filtro('T019_Data_Lancamento', 'Data', 'data')
            ->filtroEscolha('D014_Grupo_DRE', 'Linha', self::GRUPOS, 'Todas', 'Linha')
            ->filtro('C004_Nome_Abreviado', 'Empresa')
            ->filtro('D024_Nome_Empresa', 'Cliente')
            ->filtro('D014_SubConta', 'Conta');
    }
}
