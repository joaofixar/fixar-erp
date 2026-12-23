<?php

namespace Fx\Prog\Est\Ordemanalise;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Prog\Est\Ordemprodutos\Itens;

/**
 * Aprovar e não liberar a OC (est016AprovarPedido e est016NaoLiberarPedido,
 * EST016.php:5211-5258 e 5170-5202). O gatilho PersonalizacaoTriggerPosAprovacaoOc está vazio
 * (EST016.php:6936). O reprocesso de alçada ao abrir a tela (aplicarAlcadaOC, 6011) fica na
 * abertura, fora destes dois comandos.
 */
final class Analise
{
    public const SEM_MOTIVO = 'Preencha o campo Motivo.';
    public const FALHA = 'Não foi possível gravar na base local.';

    /** est016NaoLiberarPedido: status 2, liberação 3, motivo obrigatório. */
    public static function naoLiberar(Contexto $contexto, string $ordem, string $motivo): array
    {
        $motivo = trim($motivo);
        if ($motivo === '') {
            return array('ok' => false, 'erros' => array('motivo' => self::SEM_MOTIVO));
        }
        return self::gravar($contexto, $ordem, array(
            'UPDATE T224 SET T224_Liberou_Alcada_C007_Id = ' . $contexto->usuario . ', T224_Liberou_Alcada_Data = now(),'
                . " T224_Flag_Status = '2', T224_Nome_Status = T224_Status_Pedido(T224_Flag_Status, T224_Id),"
                . ' T224_Liberou_Alcada_IPV = 0, T224_Liberou_Alcada_Prazo_Medio = 0, T224_Liberou_Alcada_Desconto = 0,'
                . " T224_Flag_Status_Liberacao = '3', T224_Liberou_Alcada_Observacao_Nao_Liberado = " . Literal::texto($motivo) . ','
                . " T224_Flag_Visualizou_Liberacao = 'N' WHERE T224_Id = " . $ordem,
        ));
    }

    /**
     * est016AprovarPedido. Coleta marcada vai para o status 5; senão, 3. O total gravado é o
     * T224_Valor_Total (EST016.php:5227), o prazo é a média da T226 e o desconto sai de
     * calculaPercentualDescontoPedido (3508-3538).
     */
    public static function aprovar(Contexto $contexto, string $ordem): array
    {
        $cabeca = self::linha($contexto, "SELECT 'fx_aprovar_oc' AS fx_origem, T224_Valor_Total, T224_Flag_Coleta FROM T224 WHERE T224_Id = ?", $ordem);
        $prazo = self::linha($contexto, "SELECT 'fx_prazo_oc' AS fx_origem, AVG(T226_Prazos_Dias) AS PrazoMedio FROM T226 WHERE T226_T224_Id = ?", $ordem);
        $desconto = self::desconto($contexto, $ordem);
        $saldos = $contexto->banco?->consultar("SELECT 'fx_saldo_oc' AS fx_origem, T225_Id, D009_Quantidade_Estoque_Liquido FROM T225 JOIN D009 ON D009_Id = T225_D009_Id WHERE T225_T224_Id = ?", array($ordem));
        if ($cabeca === null || $prazo === null || $desconto === null || !is_array($saldos)) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $status = ($cabeca['T224_Flag_Coleta'] ?? '') === 'S' ? '5' : '3';
        $medio = $prazo['PrazoMedio'] ?? null;
        return self::gravar($contexto, $ordem, array(
            'UPDATE T224 SET T224_Liberou_Alcada_C007_Id = ' . $contexto->usuario . ', T224_Liberou_Alcada_Data = now(),'
                . ' T224_Liberou_Alcada_IPV = T224_IPV, T224_Flag_Status = ' . Literal::texto($status) . ','
                . ' T224_Nome_Status = T224_Status_Pedido(T224_Flag_Status, T224_Id),'
                . " T224_Flag_Status_Liberacao = '2', T224_Liberou_Alcada_Valor_Total = " . self::numero((string) ($cabeca['T224_Valor_Total'] ?? '0')) . ','
                . ' T224_Liberou_Alcada_Prazo_Medio = ' . (is_numeric($medio) ? self::numero((string) $medio) : "''") . ','
                . ' T224_Liberou_Alcada_Desconto = ' . self::numero((string) $desconto) . ','
                . " T224_Flag_Visualizou_Liberacao = 'N', T224_Liberou_Alcada_Observacao_Nao_Liberado = ''"
                . ' WHERE T224_Id = ' . $ordem,
            // EST016.php:5254 junta D009 por T219_D009_Id, coluna que o UPDATE não traz. O saldo é o do item.
            'UPDATE T225 SET T225_Liberou_Alcada_Saldo_Futuro = ' . Itens::saldo('T225_Id', $saldos) . ' - T225_Quantidade'
                . ' WHERE T225_T224_Id = ' . $ordem,
        ));
    }

    /** calculaPercentualDescontoPedido (EST016.php:3508-3538); null quando a consulta falha. */
    public static function desconto(Contexto $contexto, string $ordem): ?float
    {
        $bruto = $contexto->configuracao('precopadraoVendaProduto') === 'bruto';
        $pedido = $bruto ? 'T225_Valor_Preco_Original_Bruto' : 'T225_Valor_Preco_Original';
        $tabela = $bruto ? 'T225_Valor_Preco_Bruto' : 'T225_Valor_Preco_Sem_Desconto_Unitario';
        $linha = self::linha($contexto, "SELECT 'fx_desconto_oc' AS fx_origem, sum(" . $pedido . '*T225_Quantidade) as Total_Pedido, sum('
            . $tabela . '*T225_Quantidade) as Total_Tabela FROM T225 WHERE T225_T224_Id = ?', $ordem);
        if ($linha === null) {
            return null;
        }
        $total = (float) ($linha['Total_Pedido'] ?? 0);
        if ($total <= 0) {
            return 0.0;
        }
        return (1 - ((float) ($linha['Total_Tabela'] ?? 0) / $total)) * 100;
    }

    /** @return array<string, mixed>|null null quando a consulta falha */
    private static function linha(Contexto $contexto, string $sql, string $ordem): ?array
    {
        $linhas = $contexto->banco?->consultar($sql, array($ordem));
        return is_array($linhas) ? ($linhas[0] ?? array()) : null;
    }

    private static function numero(string $valor): string
    {
        $texto = rtrim(rtrim(number_format((float) $valor, 5, '.', ''), '0'), '.');
        return Literal::texto($texto === '' || $texto === '-' ? '0' : $texto);
    }

    /** @param list<string> $sql */
    private static function gravar(Contexto $contexto, string $ordem, array $sql): array
    {
        $banco = $contexto->banco;
        if ($banco === null || !$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        foreach ($sql as $passo) {
            if ($banco->executar($passo) === false) {
                $banco->desfazer();
                return array('ok' => false, 'geral' => self::FALHA);
            }
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::FALHA);
        }
        return array('ok' => true, 'chave' => $ordem);
    }
}
