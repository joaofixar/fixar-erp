<?php

namespace Fx\Dominio\Fiscal;

use Fx\Dominio\Comex\EstoqueDaDi;
use Fx\Dominio\Estoque\Historico;
use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;

/**
 * Desfaz o que a finalização gravou: títulos, boletos, histórico, saldo e o ST da compra (VEN003.php:8460-8560 e
 * 17524-17737). Finalizar de novo, habilitar a edição e excluir partem daqui, na transação de quem chama.
 */
final class EstornoDaFinalizacao
{
    /** @return string|null por que não desfez; null = desfez, ou não havia o que desfazer */
    public static function desfazer(Contexto $contexto, Conexao $banco, string $nota): ?string
    {
        foreach (array(
            'A nota tem título em remessa bancária.' => "SELECT T002_Id FROM T002 WHERE T002_T007_Id = ? AND T002_T035_Id > 0 AND T002_Flag_Cancelada != 'S' LIMIT 1",
            'A nota tem boleto que também cobra outra nota.' => 'SELECT outra.T002_Id FROM T002 AS atual JOIN T002 AS outra ON outra.T002_T117_Id = atual.T002_T117_Id AND outra.T002_T007_Id <> atual.T002_T007_Id'
                . ' WHERE atual.T002_T007_Id = ? AND atual.T002_T117_Id > 0 LIMIT 1',
            // O Hardness apagaria o recebimento junto; o cancelamento da nota já o recusa.
            'A nota tem título já recebido.' => "SELECT T002_Id AS Recebido FROM T002 LEFT JOIN D027 ON D027_Id = T002_D027_Id WHERE T002_T007_Id = ? AND T002_Data_Recebimento != '0000-00-00'"
                . " AND IFNULL(D027_Flag_Baixa_Automatica, 'N') <> 'S' LIMIT 1",
            // O reparcelado também tem data de pagamento. A trava segura a baixa que chegar no meio.
            'A nota tem título a pagar já pago ou reparcelado.' => "SELECT T015_Id FROM T015 WHERE T015_T007_Id = ? AND (T015_Data_Pagamento != '0000-00-00' OR T015_Valor_Pago > 0) LIMIT 1 FOR UPDATE",
        ) as $motivo => $sql) {
            $achou = $banco->consultar($sql, array($nota));
            if ($achou !== array()) {
                return $achou === false ? FinalizacaoDaNota::FALHA : $motivo;
            }
        }
        $ligadas = $banco->consultar(
            "SELECT DISTINCT T007_Numero_Nota_Fiscal, 1 AS Ligada FROM T008 AS item JOIN T008 AS filho ON filho.T008_T008_Id = item.T008_Id JOIN T007 ON T007_Id = filho.T008_T007_Id AND IFNULL(T007_Flag_Cancelada, 'N') <> 'S'"
            . " AND IFNULL(T007_Flag_Inutilizado, 'N') <> 'S' WHERE item.T008_T007_Id = ?",
            array($nota)
        );
        if ($ligadas !== array()) {
            return $ligadas === false ? FinalizacaoDaNota::FALHA : 'Existem notas emitidas relacionadas a esta nota: ' . implode(', ', array_column($ligadas, 'T007_Numero_Nota_Fiscal')) . '.';
        }
        $movidos = self::movidos($banco, $nota);
        if ($movidos === false) {
            return FinalizacaoDaNota::FALHA;
        }
        return self::estornarSt($banco, $nota) ?? self::rodar($banco, array(
            array('DELETE T117 FROM T117 JOIN T002 ON T002_T117_Id = T117_Id WHERE T002_T007_Id = ?', array($nota)),
            array('DELETE T019 FROM T019 JOIN T002 ON T002_Id = T019_T002_Id WHERE T002_T007_Id = ?', array($nota)),
            array('DELETE FROM T019 WHERE T019_T007_Id = ?', array($nota)),
            EstoqueDaDi::limpar($nota),
            array('DELETE FROM T001 WHERE T001_T007_Id = ?', array($nota)),
            array('DELETE FROM T002 WHERE T002_T007_Id = ?', array($nota)),
            array('DELETE FROM T015 WHERE T015_T007_Id = ?', array($nota)),
        )) ?? self::refazerSaldos($contexto, $banco, $movidos);
    }

    /** O ST da compra: a venda devolve ao lote o que consumiu; a devolução tira de novo o que devolveu. */
    private static function estornarSt(Conexao $banco, string $nota): ?string
    {
        $devolvidos = $banco->consultar(
            'SELECT T290_Id, T290_T289_Id, T290A_Quantidade_Devolucao, IFNULL(T290A_T008_Id_Devolucao, 0) = atual.T008_Id AS Minha,'
            . ' EXISTS (SELECT 1 FROM T008 AS outro JOIN T001 ON T001_T008_Id = outro.T008_Id WHERE outro.T008_T008_Id = atual.T008_T008_Id AND outro.T008_Id <> atual.T008_Id) AS Outra'
            . " FROM T008 AS atual JOIN T290 ON T290_T008_Id = atual.T008_T008_Id AND T290_Flag_Operacao = 'C' LEFT JOIN T290A ON T290A_T290_Id = T290_Id"
            . ' WHERE atual.T008_T007_Id = ? AND atual.T008_T008_Id > 0 AND EXISTS (SELECT 1 FROM T001 WHERE T001_T008_Id = atual.T008_Id)',
            array($nota)
        );
        if ($devolvidos === false) {
            return FinalizacaoDaNota::FALHA;
        }
        $passos = array();
        foreach ($devolvidos as $d) {
            // A T290A guarda só a última devolução do lote: com outra, ou sem o registro, não se sabe quanto voltar.
            if ((int) $d['Minha'] !== 1 || (int) $d['Outra'] !== 0) {
                return 'O ST devolvido por esta nota não dá para desfazer aqui: a venda tem outra devolução, ou esta foi finalizada no sistema antigo. Desfaça pelo sistema antigo.';
            }
            $quantidade = (string) $d['T290A_Quantidade_Devolucao'];
            $passos[] = array('UPDATE T289 SET T289_Quantidade_Saldo = T289_Quantidade_Saldo - ? WHERE T289_Id = ?', array($quantidade, (string) $d['T290_T289_Id']));
            $passos[] = array("UPDATE T290 SET T290_Quantidade = T290_Quantidade + ?, T290_Flag_Operacao = 'S' WHERE T290_Id = ?", array($quantidade, (string) $d['T290_Id']));
            $passos[] = array("UPDATE T290A SET T290A_Observacao = '', T290A_T008_Id_Devolucao = NULL, T290A_Quantidade_Devolucao = 0 WHERE T290A_T290_Id = ?", array((string) $d['T290_Id']));
        }
        return self::rodar($banco, array_merge($passos, array(
            array('UPDATE T289 JOIN (SELECT T290_T289_Id AS Lote, SUM(IFNULL(T290_Quantidade, 0)) AS Volta FROM T290 JOIN T008 ON T008_Id = T290_T008_Id WHERE T008_T007_Id = ? GROUP BY T290_T289_Id) AS vendido'
                . ' ON Lote = T289_Id SET T289_Quantidade_Saldo = T289_Quantidade_Saldo + Volta', array($nota)),
            array('DELETE T290A FROM T290A JOIN T290 ON T290_Id = T290A_T290_Id JOIN T008 ON T008_Id = T290_T008_Id WHERE T008_T007_Id = ?', array($nota)),
            array('DELETE T290 FROM T290 JOIN T008 ON T008_Id = T290_T008_Id WHERE T008_T007_Id = ?', array($nota)),
        )));
    }

    /**
     * O item da D.I. que não soma a quantidade ainda pode levar o custo.
     *
     * @return list<array<string, mixed>>|false os produtos que o histórico da nota move, e desde quando
     */
    public static function movidos(Conexao $banco, string $nota): array|false
    {
        return $banco->consultar("SELECT T001_D009_Id, MIN(T001_Data_Lancamento) AS Desde, MAX(T001_Flag_Operacao IN ('E', 'N')) AS Entrada FROM T001"
            . " WHERE T001_T007_Id = ? AND T001_D009_Id > 0 AND (T001_Flag_Operacao <> 'N' OR (T001_T055_Id > 0 AND T001_Flag_Atualiza_Custo = 'S')) GROUP BY T001_D009_Id", array($nota));
    }

    /**
     * O saldo de cada produto. O Historico parte de uma linha já calculada: a janela passa de todas as que a nota
     * pôs ou tirou, senão ele partiria de uma linha nova, de saldo zero. As 20 a mais são as do cancelamento.
     */
    public static function refazerSaldos(Contexto $contexto, Conexao $banco, array $movidos): ?string
    {
        foreach ($movidos as $m) {
            $produto = (string) $m['T001_D009_Id'];
            $linhas = $banco->consultar('SELECT COUNT(*) AS Linhas FROM T001 WHERE T001_D009_Id = ? AND T001_Data_Lancamento >= ?', array($produto, (string) $m['Desde']));
            if ($linhas === false) {
                return FinalizacaoDaNota::FALHA;
            }
            $janela = 20 + (int) ($linhas[0]['Linhas'] ?? 0);
            $erro = (int) $m['Entrada'] > 0 ? Historico::reprocessarEntrada($banco, $contexto, $produto, $janela) : Historico::reprocessarVenda($banco, $produto, $janela);
            if ($erro !== null) {
                return $erro;
            }
        }
        return null;
    }

    /** @param list<array{0: string, 1: list<string|int>}> $passos */
    private static function rodar(Conexao $banco, array $passos): ?string
    {
        foreach ($passos as [$sql, $valores]) {
            if ($banco->executar($sql, $valores) === false) {
                return FinalizacaoDaNota::FALHA;
            }
        }
        return null;
    }
}
