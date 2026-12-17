<?php

namespace Fx\Prog\Est\Cotacoes;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Prog\Est\Cotacaoprodutos\Itens;

/**
 * Cancelar a cotação com motivo: est015FormCancelarOrcamento (form.php:3300-3360) e
 * EST015::cancelarOrcamento (EST015.php:3335-3392). Os itens ficam cancelados e soltos da requisição
 * (T004) e do pedido de venda (T006); a cotação fica perdida com o motivo.
 * Diferenças: o motivo é obrigatório (o legado marca "* Motivo" e aceita vazio); recusa a cotação já
 * cancelada ou com OC fora do status 8, que no legado só escondem o botão (grid_func-callback.php:35-50);
 * o UPDATE dos itens do legado usa mysqli_query sem conexão e não roda; aqui roda, numa transação.
 */
final class Cancelamento
{
    public const OBSERVACAO = 'Preencha o campo Observação.';
    public const CURTA = 'A Observação deve ter no mínimo 20 caracteres.';
    public const MOTIVO = 'Escolha o motivo.';
    public const COM_OC = 'A cotação tem ordem de compra e não se cancela.';
    public const JA_CANCELADA = 'A cotação já está cancelada.';

    /** Os motivos de cancelamento (D047, form.php:3336). */
    public static function motivos(Contexto $contexto): array
    {
        $linhas = $contexto->banco?->consultar('SELECT D047_Id, D047_Descricao_Motivo FROM D047 ORDER BY D047_Descricao_Motivo');
        return array_column(is_array($linhas) ? $linhas : array(), 'D047_Descricao_Motivo', 'D047_Id');
    }

    public static function cancelar(Contexto $contexto, string $cotacao, string $motivo, string $observacao): array
    {
        $observacao = trim($observacao);
        $erros = array();
        if (!isset(self::motivos($contexto)[$motivo])) {
            $erros['motivo'] = self::MOTIVO;
        }
        if ($observacao === '') {
            $erros['observacao'] = self::OBSERVACAO;
        } elseif (mb_strlen($observacao) < 20) {
            $erros['observacao'] = self::CURTA;
        }
        if ($erros !== array()) {
            return array('ok' => false, 'erros' => $erros);
        }
        $banco = $contexto->banco;
        $cab = $banco->consultar('SELECT T218_Flag_Perdido FROM T218 WHERE T218_Id = ' . $cotacao);
        if (is_array($cab) && ($cab[0]['T218_Flag_Perdido'] ?? '') === 'S') {
            return array('ok' => false, 'geral' => self::JA_CANCELADA);
        }
        $oc = $banco->consultar('SELECT T224_Id FROM T224 WHERE T224_T218_Id = ' . $cotacao . " AND T224_Flag_Status != '8' LIMIT 1");
        if (is_array($oc) && $oc !== array()) {
            return array('ok' => false, 'geral' => self::COM_OC);
        }
        $itens = 'SELECT T219_Id FROM T219 WHERE T219_T218_Id = ' . $cotacao;
        $passos = array(
            'UPDATE T004 SET T004_T219_Id = 0 WHERE T004_T219_Id IN (' . $itens . ')',
            'UPDATE T006 SET T006_T219_Id = 0 WHERE T006_T219_Id IN (' . $itens . ')',
            "UPDATE T219 SET T219_Flag_Cancelado = 'S', T219_T004_Id = 0, T219_T006_Id = 0 WHERE T219_T218_Id = " . $cotacao,
            'UPDATE T218 SET T218_Observacao_Orcamento_Perdido = ' . Literal::texto($observacao) . ', T218_D047_Id = ' . $motivo
                . ", T218_Flag_Perdido = 'S' WHERE T218_Id = " . $cotacao,
        );
        if (!$banco->iniciar()) {
            return array('ok' => false, 'geral' => Itens::FALHA);
        }
        foreach ($passos as $sql) {
            if ($banco->executar($sql) === false) {
                $banco->desfazer();
                return array('ok' => false, 'geral' => Itens::FALHA);
            }
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => Itens::FALHA);
        }
        return array('ok' => true, 'chave' => $cotacao);
    }
}
