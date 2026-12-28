<?php

namespace Fx\Prog\Fin\Projecao;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Framework\Literal;

/**
 * O Recalcular da projeção (FIN009::FIN009RecalculaProjecao): do ano anterior ao seguinte, mês a
 * mês, numa transação por mês. Em cada mês, para as contas do plano (D014):
 * - a linha não confirmada recebe o valor da última confirmada antes dela (sem nenhuma, zero);
 * - a conta sem linha no mês ganha uma, com zero;
 * - os títulos a pagar e a receber e os lançamentos do mês sem projeção passam a apontar para ela;
 * - o realizado (a receber, a pagar, recebido, pago) sai das funções T018_lancado e
 *   T018_lancado_banco da base, e o saldo, do projetado contra o realizado.
 * O legado fazia isso conta a conta; aqui são poucos comandos por mês, com o mesmo resultado.
 */
final class Projecao
{
    public const PERMISSAO = 150;
    public const RECALCULAR = 'recalcularProjecao';
    public const ABRIR_CONTA = 'abrirConta';

    public static function comandos(): array
    {
        return array(
            array(
                'nome' => self::RECALCULAR,
                'rotulo' => 'Recalcular',
                'onde' => 'lista',
                'permissao' => self::PERMISSAO,
                'descricao' => 'Refaz o realizado da projeção do ano passado ao ano que vem. O valor das linhas não confirmadas volta ao da última confirmada.',
            ),
            array(
                'nome' => self::ABRIR_CONTA,
                'rotulo' => 'Abrir conta',
                'onde' => 'selecao',
                'leitura' => true,
                'permissao' => self::PERMISSAO,
                'descricao' => 'Abre a conta da linha marcada no plano de contas.',
            ),
        );
    }

    public static function recalcular(Contexto $contexto): array
    {
        $db = $contexto->banco;
        if ($db === null) {
            return array('ok' => false, 'geral' => 'Não foi possível recalcular.');
        }
        $atual = (int) date('Y');
        for ($ano = $atual - 1; $ano <= $atual + 1; $ano++) {
            for ($mes = 1; $mes <= 12; $mes++) {
                $periodo = str_pad((string) $mes, 2, '0', STR_PAD_LEFT);
                if (!self::mes($db, (string) $contexto->empresa, (string) $ano, $periodo)) {
                    $db->desfazer();
                    error_log('[fx financeiro] o recalculo da projecao parou em ' . $periodo . '/' . $ano . ': ' . $db->erro());
                    return array('ok' => false, 'geral' => 'O recálculo parou em ' . $periodo . '/' . $ano . '; os meses antes dele foram gravados.');
                }
            }
        }
        return array('ok' => true, 'chave' => '', 'mensagem' => 'Projeção recalculada de 01/' . ($atual - 1) . ' a 12/' . ($atual + 1) . '.');
    }

    /** A conta da linha marcada, na ficha do plano de contas (cad/plano). */
    public static function abrirConta(Contexto $contexto, array $chaves): array
    {
        $id = (string) ($chaves[0] ?? '');
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar('SELECT T018_D014_Id FROM T018 WHERE T018_Id = ? AND T018_C004_Id = ?', array($id, $contexto->empresa)) : null;
        $conta = is_array($linhas) && isset($linhas[0]) ? (string) $linhas[0]['T018_D014_Id'] : '';
        if (count($chaves) !== 1 || !ctype_digit($conta)) {
            return array('ok' => false, 'geral' => 'Marque uma linha da projeção.');
        }
        return array('ok' => true, 'chave' => $id, 'abrir' => array('chave' => $conta, 'titulo' => 'Plano de contas ' . $conta, 'rota' => '/fx/cad/plano/'));
    }

    private static function mes(Conexao $db, string $empresa, string $ano, string $mes): bool
    {
        if (!$db->iniciar()) {
            return false;
        }
        $anteriores = $db->consultar(
            'SELECT a.T018_Id, (SELECT b.T018_Valor FROM T018 b WHERE b.T018_D014_Id = a.T018_D014_Id AND CONCAT(b.T018_Ano, b.T018_Mes) < CONCAT(a.T018_Ano, a.T018_Mes)'
            . " AND b.T018_Flag_Confirmado = 'S' AND b.T018_C004_Id = a.T018_C004_Id ORDER BY b.T018_Ano DESC, b.T018_Mes DESC LIMIT 1) AS Anterior"
            . ' FROM T018 a INNER JOIN D014 ON D014_Id = a.T018_D014_Id'
            . " WHERE a.T018_C004_Id = ? AND a.T018_Ano = ? AND a.T018_Mes = ? AND IFNULL(a.T018_Flag_Confirmado, '') <> 'S'",
            array($empresa, $ano, $mes),
        );
        if (!is_array($anteriores)) {
            return false;
        }
        $porValor = array();
        foreach ($anteriores as $linha) {
            $porValor[number_format((float) ($linha['Anterior'] ?? 0), 2, '.', '')][] = (string) $linha['T018_Id'];
        }
        $passos = array();
        foreach ($porValor as $valor => $ids) {
            $passos[] = array('UPDATE T018 SET T018_Valor = ? WHERE T018_Id IN (' . implode(', ', array_fill(0, count($ids), '?')) . ')', array_merge(array((string) $valor), $ids));
        }
        // O título, o lançamento e a projeção da mesma conta no mês.
        $daProjecao = 'T018_D014_Id = %s_D014_Id AND T018_Ano = ? AND T018_Mes = ? AND T018_C004_Id = ?';
        $passos[] = array(
            'INSERT INTO T018 (T018_Mes, T018_Ano, T018_D014_Id, T018_Valor, T018_C004_Id) SELECT ?, ?, D014_Id, 0, ? FROM D014'
            . ' WHERE NOT EXISTS (SELECT 1 FROM T018 WHERE T018_D014_Id = D014_Id AND T018_Ano = ? AND T018_Mes = ? AND T018_C004_Id = ?)',
            array($mes, $ano, $empresa, $ano, $mes, $empresa),
        );
        // O mês de cada título: o da baixa, ou o do vencimento enquanto em aberto (o legado compara com '0000-00-00').
        foreach (array(
            'T015' => "IF(T015_Data_Pagamento = '0000-00-00', T015_Data_Vencimento, T015_Data_Pagamento)",
            'T002' => "IF(T002_Data_Recebimento = '0000-00-00', T002_Data_Vencimento, T002_Data_Recebimento)",
            'T019' => 'T019_Data_Lancamento',
        ) as $tabela => $data) {
            $passos[] = array(
                'UPDATE ' . $tabela . ' INNER JOIN T018 ON ' . sprintf($daProjecao, $tabela) . ' SET ' . $tabela . '_T018_Id = T018_Id'
                . ' WHERE ' . $tabela . '_T018_Id IS NULL AND ' . $tabela . '_C004_Id = ? AND ' . $data . ' LIKE ?',
                array($ano, $mes, $empresa, $empresa, $ano . '-' . $mes . '%'),
            );
        }
        $passos[] = array(self::realizado() . ' WHERE T018_C004_Id = ? AND T018_Ano = ? AND T018_Mes = ?', array($empresa, $ano, $mes));
        foreach ($passos as [$sql, $valores]) {
            if ($db->executar($sql, $valores) === false) {
                return false;
            }
        }
        return $db->confirmar();
    }

    /**
     * O realizado da conta e do mês de um lançamento (FIN009.php:204-304, FIN009CalculaProjecao), que o
     * legado refaz ao alterar a T019 (configuracoes/T019.php:71-84), menos no lançamento de título a
     * receber. Como lá: na empresa da sessão, sem mexer no valor projetado, na conta antiga nem na
     * projeção que o lançamento já tem. O saldo segue o tipo da conta, como no Recalcular; o
     * CalculaProjecao do legado usa a fórmula do PG para todas.
     *
     * @return list<string> SQL para a transação de quem grava o lançamento
     */
    public static function doLancamento(string $empresa, string $lancamento): array
    {
        $empresa = Literal::texto($empresa);
        $ano = "DATE_FORMAT(T019_Data_Lancamento, '%Y')";
        $mes = "DATE_FORMAT(T019_Data_Lancamento, '%m')";
        $qual = 'T019_Id = ' . Literal::texto($lancamento) . ' AND IFNULL(T019_T002_Id, 0) <= 0';
        $linha = "T018_D014_Id = T019_D014_Id AND T018_Ano = $ano AND T018_Mes = $mes AND T018_C004_Id = $empresa";
        return array(
            "INSERT INTO T018 (T018_Mes, T018_Ano, T018_D014_Id, T018_Valor, T018_C004_Id) SELECT $mes, $ano, T019_D014_Id, 0, $empresa FROM T019"
            . " WHERE $qual AND NOT EXISTS (SELECT 1 FROM T018 WHERE $linha)",
            "UPDATE T019 INNER JOIN T018 ON $linha SET T019_T018_Id = T018_Id WHERE $qual AND IFNULL(T019_T018_Id, 0) <= 0 AND T019_C004_Id = $empresa",
            self::realizado() . " WHERE T018_C004_Id = $empresa AND (T018_D014_Id, T018_Ano, T018_Mes) = (SELECT T019_D014_Id, $ano, $mes FROM T019 WHERE $qual)",
        );
    }

    /**
     * O UPDATE do realizado, sem o WHERE. Tabela única, como o legado: só nela o SET vai da esquerda
     * para a direita, e o saldo lê o realizado recém-gravado. O tipo da conta vem por subconsulta.
     */
    private static function realizado(): string
    {
        $lancado = static fn (string $funcao, string $lado): string => 'IFNULL(' . $funcao . '(T018_C004_Id, T018_D014_Id, T018_Mes, T018_Ano, \'' . $lado . '\'), 0)';
        return 'UPDATE T018 SET'
            . ' T018_Valor_Receber = ' . $lancado('T018_lancado', 'E') . ', T018_Valor_Pagar = ' . $lancado('T018_lancado', 'S') . ','
            . ' T018_Valor_Recebido = ' . $lancado('T018_lancado_banco', 'E') . ', T018_Valor_Pago = ABS(' . $lancado('T018_lancado_banco', 'S') . '),'
            . " T018_Valor_Saldo = IF((SELECT D014_Flag_Tipo FROM D014 WHERE D014_Id = T018_D014_Id) = 'PG', T018_Valor - (T018_Valor_Pagar + T018_Valor_Pago) + (T018_Valor_Recebido + T018_Valor_Receber),"
            . ' T018_Valor + (T018_Valor_Pagar + T018_Valor_Pago) - (T018_Valor_Recebido + T018_Valor_Receber))';
    }
}
