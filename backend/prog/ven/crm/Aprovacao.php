<?php

namespace Fx\Prog\Ven\Crm;

use Fx\Framework\Contexto;

/**
 * O vendedor pede análise (VEN001.php enviarParaAnalise, 7821). A situação vai para L, a
 * liberação fica 1 e o PDF impresso volta a N. O Hardness não escreve histórico do orçamento.
 * A linha desta leva fica na T178, com T178_T005_Id 0 e a observação T003:{id}, porque a
 * janela pede o pedido de aprovação no histórico. Não grava a decisão nem abre fila:
 * Aprovado e Negado já saem da T003 quando a análise do Hardness gravou.
 */
final class Aprovacao
{
    public static function pedir(Contexto $contexto, array $dados): array
    {
        $banco = $contexto->banco;
        if ($banco === null || $contexto->empresa <= 0 || $contexto->usuario <= 0) {
            return Apoio::geral(Apoio::FALHA);
        }
        $chave = Apoio::id($dados['chave'] ?? '');
        if ($chave === '') {
            return Apoio::geral(Apoio::NAO_ACHADO);
        }
        $linhas = $banco->consultar(
            'SELECT T003_Id, T003_C004_Id FROM T003 WHERE T003_Id = ' . $chave . ' AND T003_C004_Id = ' . $contexto->empresa
        );
        if ($linhas === false) {
            return Apoio::geral(Apoio::FALHA);
        }
        if (!isset($linhas[0]) || (string) ($linhas[0]['T003_C004_Id'] ?? '') !== (string) $contexto->empresa) {
            return Apoio::geral(Apoio::NAO_ACHADO);
        }
        $passos = array(
            "UPDATE T003 SET T003_Flag_Status_Orcamento = 'L', T003_Flag_Status_Liberacao = '1', T003_Flag_PDF_Impresso = 'N' WHERE T003_Id = " . $chave,
            'INSERT INTO T178 (T178_T005_Id, T178_C007_Id, T178_Data, T178_Descricao, T178_Observacao) VALUES ('
                . '0, ' . $contexto->usuario . ", CURRENT_TIMESTAMP(), 'Pediu aprovação', " . Apoio::texto('T003:' . $chave) . ')',
        );
        $gravou = Apoio::gravar($banco, $passos);
        if ($gravou[1] === null) {
            return Apoio::geral(Apoio::FALHA);
        }
        return Apoio::ok($chave);
    }
}
