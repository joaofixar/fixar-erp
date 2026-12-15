<?php

namespace Fx\Prog\Est\Cotacaogrupo;

use Fx\Framework\Contexto;
use Fx\Prog\Est\Cotacaoprodutos\Itens;

/**
 * Marcar melhor preço e marcar melhor prazo do grupo. O legado recalcula os flags ao abrir o
 * comparativo (est015/grid.php:2933-3060) e os botões só marcam o comprar pelos flags
 * (grid_func-ajax.php:570-625); aqui o comando faz os dois, numa transação. Fica só na empresa da
 * pessoa (o legado marca o comprar do grupo inteiro).
 */
final class Melhores
{
    public const SEM_GRUPO = 'A cotação não está em um grupo.';

    public static function marcar(Contexto $contexto, string $cotacao, bool $preco): array
    {
        $banco = $contexto->banco;
        $linhas = ctype_digit($cotacao) ? $banco?->consultar('SELECT T218_Grupo FROM T218 WHERE T218_Id = ' . $cotacao . ' AND T218_C004_Id = ' . $contexto->empresa) : null;
        $grupo = is_array($linhas) ? (string) ($linhas[0]['T218_Grupo'] ?? '') : '';
        if (!ctype_digit($grupo) || (int) $grupo === 0) {
            return array('ok' => false, 'geral' => self::SEM_GRUPO);
        }
        $doGrupo = "T218_Grupo = '" . $grupo . "' AND T218_C004_Id = " . $contexto->empresa;
        $itens = $banco->consultar('SELECT T219_Id, T219_Codigo_Produto, T219_T006_Id, T219_T004_Id, T219_Valor_Custo_Unitario, T219_Valor_Preco_Venda, T219_Observacao_Entrega'
            . " FROM T219 JOIN T218 ON T218_Id = T219_T218_Id WHERE " . $doGrupo . " AND T218_Flag_Perdido != 'S' ORDER BY T219_Id");
        [$precos, $prazos] = self::melhores(is_array($itens) ? $itens : array());
        $flag = $preco ? 'T219_Flag_Melhor_Preco' : 'T219_Flag_Melhor_Prazo';
        $passos = array("UPDATE T219 JOIN T218 ON T218_Id = T219_T218_Id SET T219_Flag_Melhor_Prazo = 'N', T219_Flag_Melhor_Preco = 'N' WHERE " . $doGrupo . " AND T218_Flag_Perdido != 'S'");
        if ($precos !== array()) {
            $passos[] = "UPDATE T219 SET T219_Flag_Melhor_Preco = 'S' WHERE T219_Id IN (" . implode(', ', $precos) . ')';
        }
        if ($prazos !== array()) {
            $passos[] = "UPDATE T219 SET T219_Flag_Melhor_Prazo = 'S' WHERE T219_Id IN (" . implode(', ', $prazos) . ')';
        }
        $passos[] = "UPDATE T219 JOIN T218 ON T218_Id = T219_T218_Id SET T219_Flag_Comprar = 'N' WHERE " . $doGrupo;
        $passos[] = "UPDATE T219 JOIN T218 ON T218_Id = T219_T218_Id LEFT JOIN T225 ON T225_T219_Id = T219_Id SET T219_Flag_Comprar = 'S' WHERE "
            . $doGrupo . ' AND ' . $flag . " = 'S' AND T225_Id IS NULL";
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
        return array('ok' => true);
    }

    /**
     * Por produto (o código, separado pelo pedido de venda T006 ou orçamento T004 que pediu o item):
     * melhor preço = menor venda, ou custo quando não há venda, entre os de custo > 0 (grid.php:2966-3000);
     * melhor prazo = menor T219_Observacao_Entrega (como texto, igual ao ORDER BY do legado) e, no
     * empate, o menor valor (grid.php:3027-3052). No empate geral, o item mais antigo.
     *
     * @return array{0: list<string>, 1: list<string>}
     */
    public static function melhores(array $itens): array
    {
        $preco = array();
        $prazo = array();
        foreach ($itens as $item) {
            $custo = (float) ($item['T219_Valor_Custo_Unitario'] ?? 0);
            if ($custo == 0) {
                continue;
            }
            $chave = $item['T219_Codigo_Produto'] . '|' . (int) ($item['T219_T006_Id'] ?? 0) . '|' . (int) ($item['T219_T004_Id'] ?? 0);
            $venda = (float) ($item['T219_Valor_Preco_Venda'] ?? 0);
            $pedido = (int) ($item['T219_T006_Id'] ?? 0) > 0 || (int) ($item['T219_T004_Id'] ?? 0) > 0;
            $item += array('fx_preco' => $venda > 0 ? $venda : $custo, 'fx_prazo' => mb_strtolower((string) ($item['T219_Observacao_Entrega'] ?? '')), 'fx_valor' => $pedido ? $venda : $custo);
            if ($custo > 0 && (!isset($preco[$chave]) || $item['fx_preco'] < $preco[$chave]['fx_preco'])) {
                $preco[$chave] = $item;
            }
            $atual = $prazo[$chave] ?? null;
            if ($atual === null || strcmp($item['fx_prazo'], $atual['fx_prazo']) < 0
                || ($item['fx_prazo'] === $atual['fx_prazo'] && $item['fx_valor'] < $atual['fx_valor'])) {
                $prazo[$chave] = $item;
            }
        }
        return array(array_values(array_map(static fn (array $i): string => (string) (int) $i['T219_Id'], $preco)), array_values(array_map(static fn (array $i): string => (string) (int) $i['T219_Id'], $prazo)));
    }
}
