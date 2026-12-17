<?php

namespace Fx\Prog\Est\Divergenciaspedido;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;

/**
 * O D.E. do item (est003FormIncluirDE, src/hardness3/prog/est/est003/form.php:15) grava o movimento
 * T001 ligado ao item. A linha que já tem movimento não lança de novo.
 */
final class Acoes
{
    public const QUANTIDADE = 'Informe a quantidade.';
    public const OPERACAO = 'Informe a operação: E, S ou B.';
    public const JA_TEM = 'Este item já tem divergência de estoque.';
    public const NAO_ACHADO = 'Este item não está na divergência.';
    public const FALHA = 'Não foi possível gravar na base local.';

    public static function item(Contexto $contexto, string $id): ?array
    {
        if (!ctype_digit($id) || $contexto->banco === null || $contexto->empresa <= 0) {
            return null;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT T006_Id, T005_Id, D009_Id, T006_Codigo_Produto FROM T006'
            . ' LEFT JOIN D009 ON D009_Id = T006_D009_Id LEFT JOIN T005 ON T005_Id = T006_T005_Id'
            . " WHERE T006_Id = ? AND T006_C004_Id = ? AND T006_Flag_Divergencia = 'S' AND T006_Flag_Status != '3'"
            . ' /* fx_divergencia_item */ LIMIT 1',
            array($id, $contexto->empresa),
        );
        return is_array($linhas) && isset($linhas[0]) ? $linhas[0] : null;
    }

    public static function lancar(Contexto $contexto, string $id, string $quantidade, string $operacao): array
    {
        $banco = $contexto->banco;
        $item = self::item($contexto, $id);
        if ($item === null || $banco === null) {
            return array('ok' => false, 'geral' => self::NAO_ACHADO);
        }
        $quantidade = str_replace(',', '.', trim($quantidade));
        if (preg_match('/^\d+(\.\d+)?$/', $quantidade) !== 1 || (float) $quantidade <= 0) {
            return array('ok' => false, 'geral' => self::QUANTIDADE);
        }
        $operacao = strtoupper(trim($operacao));
        if (!in_array($operacao, array('E', 'S', 'B'), true)) {
            return array('ok' => false, 'geral' => self::OPERACAO);
        }
        $ja = $banco->consultar(
            'SELECT T001_Id FROM T001 WHERE T001_T006_Id = ? /* fx_divergencia_ja */ LIMIT 1',
            array($item['T006_Id']),
        );
        if (is_array($ja) && $ja !== array()) {
            return array('ok' => false, 'geral' => self::JA_TEM);
        }
        $descricao = 'Divergencia Ped.' . (string) $item['T005_Id'];
        $gravou = $banco->executar(
            'INSERT INTO T001 (T001_T006_Id, T001_D009_Id, T001_C004_Id, T001_Codigo_Produto, T001_Data_Lancamento,'
            . ' T001_Descricao_Operacao, T001_Quantidade, T001_Flag_Operacao, T001_Flag_MMF, T001_Flag_Atualiza_Custo)'
            . ' VALUES (' . (int) $item['T006_Id'] . ', ' . (int) $item['D009_Id'] . ', ' . $contexto->empresa . ', '
            . Literal::texto((string) $item['T006_Codigo_Produto']) . ', CURDATE(), ' . Literal::texto($descricao) . ', '
            . $quantidade . ", '" . $operacao . "', 'N', 'N')"
        );
        return $gravou === false
            ? array('ok' => false, 'geral' => self::FALHA)
            : array('ok' => true, 'chave' => (string) $item['T006_Id']);
    }
}
