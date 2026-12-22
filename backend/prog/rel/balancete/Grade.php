<?php

namespace Fx\Prog\Rel\Balancete;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Fin\Pagar\Titulos as Pagar;
use Fx\Prog\Fin\Receber\Titulos as Receber;

/**
 * As somas do balancete por conta (D014), grupo ou tipo (D032). Diferente do legado, de propósito:
 * só aparece a conta com movimento; a conta inativa com movimento aparece, porque o legado a soma
 * no grupo e a esquece no total (grid.php:1071 e :1183); o lançamento excluído não conta, como no
 * saldo do banco (fin003/grid_func-ajax.php:41).
 */
final class Grade implements Parte
{
    /** Os títulos em aberto dos dois lados, pelo valor cheio (grid.php:1103-1104). */
    private const TITULOS = '(SELECT T002_D014_Id AS Conta_Id, T002_C004_Id AS Empresa_Id, T002_Data_Vencimento AS Vencimento, T002_Valor_Total AS Entrada, 0 AS Saida FROM T002'
        . ' WHERE ' . Receber::ABERTO . " AND (T002_T002_Id_Agrupado <= 0 OR T002_T002_Id_Agrupado IS NULL) AND IFNULL(T002_Flag_Cancelada, 'N') <> 'S'"
        . ' UNION ALL SELECT T015_D014_Id, T015_C004_Id, T015_Data_Vencimento, 0, T015_Valor_Total FROM T015'
        . ' WHERE ' . Pagar::ABERTO . " AND (T015_T015_Id_Agrupado <= 0 OR T015_T015_Id_Agrupado IS NULL) AND IFNULL(T015_Flag_Cancelada, 'N') <> 'S') Titulo";

    public function definicao(Contexto $contexto): Definicao
    {
        return self::realizado($contexto, 'conta');
    }

    /** Os lançamentos de caixa e banco (T019): positivo é entrada, negativo é saída. */
    public static function realizado(Contexto $contexto, string $nivel): Definicao
    {
        $grade = Construtor::de('T019')
            ->juntar('INNER JOIN D014 ON D014_Id = T019_D014_Id')
            ->onde("IFNULL(T019_Flag_Excluido, 'N') <> 'S'");
        return self::somas($grade, $nivel, 'SUM(IF(T019_Valor_Lancamento > 0, T019_Valor_Lancamento, 0))', 'SUM(IF(T019_Valor_Lancamento < 0, -T019_Valor_Lancamento, 0))')
            ->filtro('T019_Data_Lancamento', 'Data', 'data')
            ->filtroEscolha('T019_C004_Id', 'Empresa', array((string) $contexto->empresa => 'Atual'), 'Todas')
            ->definicao();
    }

    public static function aRealizar(Contexto $contexto, string $nivel): Definicao
    {
        $grade = Construtor::de(self::TITULOS)->juntar('INNER JOIN D014 ON D014_Id = Titulo.Conta_Id');
        return self::somas($grade, $nivel, 'SUM(Titulo.Entrada)', 'SUM(Titulo.Saida)')
            ->filtro('Titulo.Vencimento', 'Vencimento', 'data')
            ->filtroEscolha('Titulo.Empresa_Id', 'Empresa', array((string) $contexto->empresa => 'Atual'), 'Todas')
            ->definicao();
    }

    private static function somas(Construtor $grade, string $nivel, string $entradas, string $saidas): Construtor
    {
        $valor = array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2);
        $total = "({$entradas} - {$saidas})";
        $chave = array('conta' => 'D014_Id', 'grupo' => 'D032_Id', 'tipo' => 'D032_Tipo')[$nivel];
        $grade->juntar('INNER JOIN D032 ON D032_Id = D014_D032_Id')
            ->onde("D032_Flag_Ativo = 'S'")
            ->filtroObrigatorio()
            ->agrupar($chave)
            ->ordenar(array('conta' => 'D032_Tipo, D032_Descricao, D032_Id, D014_SubConta', 'grupo' => 'D032_Tipo, D032_Descricao', 'tipo' => 'D032_Tipo')[$nivel])
            ->coluna($chave . ' as Chave', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D032_Tipo(D032_Tipo) as Tipo', 'Tipo', array('titulo' => $nivel === 'tipo'));
        if ($nivel !== 'tipo') {
            $grade->coluna('D032_Descricao as Grupo', 'Grupo', array('titulo' => $nivel === 'grupo'));
        }
        if ($nivel === 'conta') {
            $grade->coluna('D014_SubConta as Conta', 'Conta', array('titulo' => true));
        }
        $grade->coluna($entradas . ' as Entradas', 'Entradas', $valor)
            ->coluna($saidas . ' as Saidas', 'Saídas', $valor)
            ->coluna($total . ' as Total', 'Total', $valor);
        if ($nivel === 'tipo') {
            return $grade;
        }
        // Fora de 0 a 100 (sinais opostos) o legado mostra zero (grid.php:1222 e :1257).
        [$pai, $rotulo] = $nivel === 'conta' ? array('D032_Id', '% do grupo') : array('D032_Tipo', '% do tipo');
        $percentual = "{$total} / SUM({$total}) OVER (PARTITION BY {$pai}) * 100";
        return $grade->coluna("IF({$percentual} BETWEEN 0 AND 100, {$percentual}, 0) as Percentual", $rotulo, $valor + array('colunaTotal' => false));
    }
}
