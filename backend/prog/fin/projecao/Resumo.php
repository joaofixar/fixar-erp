<?php

namespace Fx\Prog\Fin\Projecao;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;

/**
 * As abas Por grupo e Por mês (fin009GridProjecaoOrcamentariaGrupo e ...Mes): as somas do legado,
 * só leitura. O legado agrupava o Por grupo só pelo grupo e mostrava um ano e um mês quaisquer;
 * aqui o grupo vem por ano e mês. As colunas ocultas que eram de uma conta (conta, tipo, dia,
 * (+)/(-), operação) ficam de fora: numa soma elas mostrariam a conta de uma linha qualquer; o
 * saldo de uma conta também, porque somado mistura entrada com saída.
 */
final class Resumo
{
    private const VALOR = array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2);
    private const SALDO_SAIDA = "SUM(IF(D014_Flag_Tipo = 'PG' AND ((D014_Flag_Pagamento_Unico != 'S' AND T018_Valor_Saldo > 0) OR (D014_Flag_Pagamento_Unico = 'S' AND (T018_Valor_Pagar + T018_Valor_Pago) <= 0 AND T018_Valor_Saldo > 0)), %s, 0))";
    private const RESULTADO = "SUM(IF(D014_Flag_Tipo = 'RC' AND T018_Valor_Saldo > 0, T018_Valor_Saldo, 0)) + SUM(T018_Valor_Receber) + SUM(T018_Valor_Recebido) - SUM(IF(D014_Flag_Tipo = 'PG' AND T018_Valor_Saldo > 0, T018_Valor_Saldo, 0)) - SUM(T018_Valor_Pago) - SUM(T018_Valor_Pagar)";

    public static function porGrupo(Contexto $contexto): Definicao
    {
        return self::base($contexto, 'T018_Ano, T018_Mes, D032_Id', "CONCAT(T018_Ano, '-', T018_Mes, '-', IFNULL(D032_Id, 0))")
            ->coluna('D032_Descricao', 'Grupo', array('titulo' => true))
            ->coluna("SUM(IF(D014_Flag_Tipo = 'RC' AND T018_Valor > 0, T018_Valor, 0)) as ProjecaoEntrada", 'Projeção entrada', self::VALOR)
            ->coluna('SUM(T018_Valor_Receber) as Receber', 'A receber', self::VALOR)
            ->coluna('SUM(T018_Valor_Recebido) as Recebido', 'Recebido', self::VALOR)
            ->coluna("SUM(IF(D014_Flag_Tipo = 'RC' AND T018_Valor_Saldo > 0, T018_Valor_Saldo, 0)) as SaldoEntrada", 'Saldo projeção entrada', self::VALOR)
            // O legado põe aqui o valor projetado das contas a pagar ainda em aberto.
            ->coluna(sprintf(self::SALDO_SAIDA, 'T018_Valor') . ' as ProjecaoSaida', 'Projeção saída', self::VALOR)
            ->coluna('SUM(T018_Valor_Pagar) as Pagar', 'A pagar', self::VALOR)
            ->coluna('SUM(T018_Valor_Pago) as Pago', 'Pago', self::VALOR)
            ->coluna("SUM(IF(D014_Flag_Tipo = 'PG' AND T018_Valor_Saldo > 0, T018_Valor_Saldo, 0)) as SaldoSaida", 'Saldo projeção saída', self::VALOR)
            ->coluna(self::RESULTADO . ' as Resultado', 'Resultado projetado', self::VALOR)
            ->coluna('SUM(T018_Valor_Recebido) - SUM(T018_Valor_Pago) as Realizado', 'Resultado realizado', self::VALOR)
            ->coluna("SUM(IF(D014_Flag_Tipo = 'PG' AND T018_Valor > 0, T018_Valor, 0)) as Despesas", 'Projeção despesas', self::VALOR)
            ->definicao();
    }

    public static function porMes(Contexto $contexto): Definicao
    {
        return self::base($contexto, 'T018_Ano, T018_Mes', "CONCAT(T018_Ano, '-', T018_Mes)")
            ->coluna("SUM(IF(D014_Flag_Tipo = 'RC' AND T018_Valor > 0, T018_Valor, 0)) as ProjecaoEntrada", 'Projeção entrada', self::VALOR)
            ->coluna('SUM(T018_Valor_Receber) as Receber', 'A receber', self::VALOR)
            ->coluna('SUM(T018_Valor_Recebido) as Recebido', 'Recebido', self::VALOR)
            ->coluna("SUM(IF(D014_Flag_Tipo = 'RC' AND T018_Valor_Saldo > 0, T018_Valor_Saldo, 0)) as SaldoEntrada", 'Saldo projeção entrada', self::VALOR)
            ->coluna("SUM(IF(D014_Flag_Tipo = 'PG' AND T018_Valor > 0, T018_Valor, 0)) as ProjecaoSaida", 'Projeção saída', self::VALOR)
            ->coluna('SUM(T018_Valor_Pagar) as Pagar', 'A pagar', self::VALOR)
            ->coluna('SUM(T018_Valor_Pago) as Pago', 'Pago', self::VALOR)
            ->coluna(sprintf(self::SALDO_SAIDA, 'T018_Valor_Saldo') . ' as SaldoSaida', 'Saldo projeção saída', self::VALOR)
            ->coluna(self::RESULTADO . ' as Resultado', 'Lucro projetado', self::VALOR)
            ->coluna('SUM(T018_Valor_Recebido) - SUM(T018_Valor_Pago) as Realizado', 'Lucro realizado', self::VALOR)
            ->coluna('SUM(T018_Valor) as Projetado', 'Valor projetado', self::VALOR)
            ->definicao();
    }

    private static function base(Contexto $contexto, string $grupo, string $chave): Construtor
    {
        return Construtor::de('T018')
            ->juntar('INNER JOIN D014 ON D014_Id = T018_D014_Id')
            ->juntar('LEFT JOIN D032 ON D032_Id = D014_D032_Id')
            ->onde("T018_C004_Id = '" . $contexto->empresa . "'")
            ->agrupar($grupo)
            ->ordenar($grupo)
            ->coluna($chave . ' as Chave', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T018_Ano', 'Ano', array('estreita' => true))
            ->coluna('T018_Mes', 'Mês', array('estreita' => true))
            ->filtro('T018_Ano', 'Ano')
            ->filtro('T018_Mes', 'Mês');
    }
}
