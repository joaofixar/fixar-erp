<?php

namespace Fx\Prog\Est\Cotacoes;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Prog\Est\Cotacaoprodutos\Itens;

/**
 * A análise da cotação: enviar (EST015::enviarParaAnalise, EST015.php:4787-4795) e, na lista de análise
 * (est015GridPrincipalAnalise, grid.php:2532-2580), aprovar (est015AprovarOrcamento, 7839-7887) ou não
 * liberar com motivo (est015NaoLiberarOrcamento, 7798-7830).
 * Diferenças: não há cálculo de alçada (a checagem do legado chama a rota verificaAlcadaNovo, que não
 * existe no est015, content.php:279); quem aprova é quem tem a permissão da lista de análise. O motivo do
 * pedido de liberação (motivoPedidoLiberacao) fica vazio. O prazo médio aprovado sai das parcelas da
 * cotação (T220, como no 3577); o aprovar do legado lê a T089, que não tem a cotação, e grava vazio.
 */
final class Liberacao
{
    public const SEM_SELECAO = 'Marque as cotações.';
    public const MOTIVO = 'Preencha o campo Motivo.';
    public const CANCELADA = 'A cotação está cancelada.';

    public static function enviar(Contexto $contexto, string $cotacao): array
    {
        $linhas = $contexto->banco?->consultar('SELECT T218_Flag_Perdido FROM T218 WHERE T218_Id = ' . $cotacao);
        if (is_array($linhas) && ($linhas[0]['T218_Flag_Perdido'] ?? '') === 'S') {
            return array('ok' => false, 'geral' => self::CANCELADA);
        }
        return self::gravar($contexto, array("UPDATE T218 SET T218_Flag_Status_Orcamento = 'L', T218_Flag_Status_Liberacao = '1', T218_Flag_PDF_Impresso = 'N',"
            . " T218_Motivo_Pedido_Liberacao = '' WHERE T218_Id = " . $cotacao), $cotacao);
    }

    public static function aprovar(Contexto $contexto, mixed $chaves): array
    {
        $ids = self::ids($chaves);
        if ($ids === array()) {
            return array('ok' => false, 'geral' => self::SEM_SELECAO);
        }
        $passos = array();
        foreach ($ids as $id) {
            $prazo = $contexto->banco?->consultar('SELECT IFNULL(AVG(T220_Prazos_Dias), 0) AS prazo FROM T220 WHERE T220_T218_Id = ' . $id);
            $passos[] = 'UPDATE T218 SET T218_Liberou_Alcada_C007_Id = ' . $contexto->usuario . ", T218_Liberou_Alcada_Data = NOW(), T218_Flag_PDF_Impresso = 'N',"
                . " T218_Liberou_Alcada_IPV = T218_IPV, T218_Flag_Status_Orcamento = 'A', T218_Liberou_Alcada_Valor_Total = T218_Valor_Total,"
                . " T218_Liberou_Alcada_Cortesia_Valor_Total = T218_Valor_Total, T218_Flag_Liberou_Alcada_Cortesia = 'S', T218_Flag_Status_Liberacao = '2',"
                . ' T218_Liberou_Alcada_Prazo_Medio = ' . round((float) ($prazo[0]['prazo'] ?? 0), 2) . ", T218_Motivo_Pedido_Liberacao = '',"
                . ' T218_Liberou_Alcada_Desconto = ' . round(self::desconto($contexto, $id), 4) . ", T218_Flag_Visualizou_Liberacao = 'N',"
                . " T218_Liberou_Alcada_Observacao_Nao_Liberado = '' WHERE T218_Id = " . $id;
            // 7885: o saldo futuro de cada item na hora da aprovação.
            $passos[] = 'UPDATE T219 LEFT JOIN D009 ON D009_Id = T219_D009_Id SET T219_Liberou_Alcada_Saldo_Futuro = D009_Quantidade_Estoque_Liquido'
                . ' - IF(T219_Quantidade_Confirmada > 0, T219_Quantidade_Confirmada, T219_Quantidade) WHERE T219_T218_Id = ' . $id;
        }
        return self::gravar($contexto, $passos, implode(',', $ids));
    }

    public static function reprovar(Contexto $contexto, mixed $chaves, string $motivo): array
    {
        $ids = self::ids($chaves);
        if ($ids === array()) {
            return array('ok' => false, 'geral' => self::SEM_SELECAO);
        }
        $motivo = trim($motivo);
        if ($motivo === '') {
            return array('ok' => false, 'erros' => array('motivo' => self::MOTIVO));
        }
        return self::gravar($contexto, array('UPDATE T218 SET T218_Liberou_Alcada_C007_Id = ' . $contexto->usuario . ", T218_Liberou_Alcada_Data = NOW(),"
            . " T218_Flag_PDF_Impresso = 'N', T218_Flag_Status_Orcamento = 'N', T218_Liberou_Alcada_IPV = 0, T218_Liberou_Alcada_Prazo_Medio = 0,"
            . ' T218_Liberou_Alcada_Desconto = 0, T218_Liberou_Alcada_Observacao_Nao_Liberado = ' . Literal::texto($motivo) . ", T218_Flag_Status_Liberacao = '3',"
            . " T218_Flag_Visualizou_Liberacao = 'N' WHERE T218_Id IN (" . implode(', ', $ids) . ')'), implode(',', $ids));
    }

    /**
     * calculaPercentualDescontoOrcamento (EST015.php:4520-4578): o desconto do preço original, pelas
     * quantidades confirmadas quando há total confirmado; bruto ou líquido pela C031
     * precopadraoVendaProduto. Sem preço original, zero (o legado divide por zero).
     */
    public static function desconto(Contexto $contexto, string $cotacao): float
    {
        $bruto = $contexto->configuracao('precopadraoVendaProduto') === 'bruto';
        $cab = $contexto->banco?->consultar('SELECT ' . ($bruto ? 'T218_Valor_Total_Confirmado AS confirmado, T218_Valor_Total AS total'
            : 'T218_Valor_Total_Produtos_Confirmado AS confirmado, T218_Valor_Total_Produtos AS total') . ' FROM T218 WHERE T218_Id = ' . $cotacao);
        $confirmado = (float) ($cab[0]['confirmado'] ?? 0) > 0;
        if (!$confirmado && (float) ($cab[0]['total'] ?? 0) <= 0) {
            return 0.0;
        }
        $quantidade = $confirmado ? 'T219_Quantidade_Confirmada' : 'T219_Quantidade';
        [$original, $preco] = $bruto ? array('T219_Valor_Preco_Original_Bruto', 'T219_Valor_Preco_Bruto') : array('T219_Valor_Preco_Original', 'T219_Valor_Preco_Unitario');
        $somas = $contexto->banco?->consultar('SELECT SUM(' . $original . ' * ' . $quantidade . ') AS original, SUM(' . $preco . ' * ' . $quantidade . ') AS tabela'
            . ' FROM T219 WHERE T219_T218_Id = ' . $cotacao);
        $base = (float) ($somas[0]['original'] ?? 0);
        return $base == 0.0 ? 0.0 : (1 - (float) ($somas[0]['tabela'] ?? 0) / $base) * 100;
    }

    /** @return list<string> */
    private static function ids(mixed $chaves): array
    {
        return is_array($chaves) ? array_values(array_filter($chaves, static fn ($id): bool => is_string($id) && ctype_digit($id))) : array();
    }

    private static function gravar(Contexto $contexto, array $passos, string $chave): array
    {
        $banco = $contexto->banco;
        if ($banco === null || !$banco->iniciar()) {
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
        return array('ok' => true, 'chave' => $chave);
    }
}
