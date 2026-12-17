<?php

namespace Fx\Prog\Est\Notaparcelas;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;
use Fx\Prog\Est\Notasrecebidas\Nota;

/**
 * est004AtualizarParcelas (EST004.php:4915). O prazo redefine o vencimento a partir da emissão.
 * O valor reparte o que sobra nas parcelas seguintes e recusa sobra negativa.
 *
 * shortcut: o legado muda o prazo ao editar o vencimento com date('d') da diferença, que devolve
 * o dia do mês; aqui o vencimento segue o prazo (DATE_ADD da emissão).
 */
final class Regras extends Base
{
    public const NEGATIVA = 'O valor inserido irá gerar parcelas negativas. Favor alterar novamente';

    public function pertence(Contexto $contexto, string $id): bool
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return false;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT T154_Id FROM T154 JOIN T013 ON T013_Id = T154_T013_Id WHERE T154_Id = ' . $id . ' AND T013_C004_Id = ' . $contexto->empresa
        );
        return is_array($linhas) && $linhas !== array();
    }

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        if (!$contexto->pode(189)) {
            return Nota::SEM_PERMISSAO;
        }
        $id = (string) $pedido->acaoId;
        if ($id === '' || !ctype_digit($id)) {
            return 'As parcelas se geram pelo comando da nota.';
        }
        $linhas = $contexto->banco?->consultar('SELECT T154_T013_Id FROM T154 WHERE T154_Id = ' . $id);
        $nota = is_array($linhas) ? (string) ($linhas[0]['T154_T013_Id'] ?? '') : '';
        $linha = ctype_digit($nota) ? Nota::daEmpresa($contexto, $nota) : null;
        return $linha === null ? null : Nota::travada($linha);
    }

    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        if (!isset($pedido->campos['T154_Valor_Parcela']) || $contexto->banco === null) {
            return array();
        }
        $id = (string) $pedido->acaoId;
        if (!ctype_digit($id)) {
            return array();
        }
        $linhas = $contexto->banco->consultar(
            'SELECT T154_Numero_Parcela, T013_Valor_Total,'
            . ' (SELECT COALESCE(SUM(anterior.T154_Valor_Parcela), 0) FROM T154 anterior'
            . ' WHERE anterior.T154_T013_Id = T154.T154_T013_Id AND anterior.T154_Numero_Parcela < T154.T154_Numero_Parcela) AS anteriores,'
            . ' (SELECT COUNT(*) FROM T154 posterior WHERE posterior.T154_T013_Id = T154.T154_T013_Id'
            . ' AND posterior.T154_Numero_Parcela > T154.T154_Numero_Parcela) AS posteriores'
            . ' FROM T154 JOIN T013 ON T013_Id = T154_T013_Id WHERE T154_Id = ' . $id
        );
        $linha = is_array($linhas) ? ($linhas[0] ?? null) : null;
        if ($linha === null || (int) ($linha['posteriores'] ?? 0) === 0) {
            return array();
        }
        $novo = (float) str_replace(',', '.', (string) $pedido->campos['T154_Valor_Parcela']);
        $sobra = (float) $linha['T013_Valor_Total'] - (float) $linha['anteriores'] - $novo;
        return $sobra < 0 ? array('T154_Valor_Parcela' => self::NEGATIVA) : array();
    }

    /** O vencimento acompanha o prazo; as parcelas seguintes dividem o que sobrou (EST004.php:4923 e 4962). */
    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        return array(
            'UPDATE T154 JOIN T013 ON T013_Id = T154_T013_Id'
            . ' SET T154_Data_Vencimento = DATE_ADD(T013_Data_Emissao, INTERVAL T154_Prazos_Dias DAY) WHERE T154_Id = ' . $id,
            'UPDATE T154 AS resto JOIN ('
            . ' SELECT T154_T013_Id, T154_Numero_Parcela,'
            . ' (SELECT T013_Valor_Total FROM T013 WHERE T013_Id = T154.T154_T013_Id)'
            . ' - (SELECT COALESCE(SUM(s.T154_Valor_Parcela), 0) FROM T154 s WHERE s.T154_T013_Id = T154.T154_T013_Id'
            . ' AND s.T154_Numero_Parcela <= T154.T154_Numero_Parcela) AS restante,'
            . ' (SELECT COUNT(*) FROM T154 s WHERE s.T154_T013_Id = T154.T154_T013_Id AND s.T154_Numero_Parcela > T154.T154_Numero_Parcela) AS qtd'
            . ' FROM T154 WHERE T154_Id = ' . $id
            . ') AS calc ON resto.T154_T013_Id = calc.T154_T013_Id AND resto.T154_Numero_Parcela > calc.T154_Numero_Parcela'
            . ' SET resto.T154_Valor_Parcela = calc.restante / calc.qtd WHERE calc.qtd > 0 AND calc.restante >= 0',
        );
    }
}
