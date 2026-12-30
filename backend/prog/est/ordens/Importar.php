<?php

namespace Fx\Prog\Est\Ordens;

use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Auditoria;
use Fx\Prog\Est\Ordemprodutos\Itens;

/**
 * Importar itens de outra OC (EST016::importarItens, EST016.php:1200-1305): os itens saem da origem e entram nesta, com o número
 * da origem no pedido de venda. A origem volta a pendente, vazia.
 *
 * Diferenças: a trava da OC (Regras::trava) vale para as duas, porque lá só se olhava o T224_Flag_Travar_Pedido desta; pergunta
 * antes; e a conferência do cadastro na empresa, que lá nunca casava, não entra: as duas OCs são da mesma empresa.
 */
final class Importar
{
    public const NUMERO = 'Digite o numero do pedido';
    public const ELA_MESMA = 'Voce não pode importar o pedido para ele mesmo';
    public const TRAVADA = 'PEDIDO ESTA TRAVADO, NÃO PODE SER ALTERADO!';
    public const SEM_ITENS = 'A ordem de origem não tem itens.';
    private const DIFERENTES = array(
        'T224_Flag_Status' => 'Os pedidos estão com Status diferentes.',
        'T224_D024_Id' => 'Os pedidos são de Clientes diferentes.',
        'T224_D006_Id' => 'Os pedidos possuem CFOP diferentes.',
    );

    /** @return array<string, mixed> */
    public static function itens(Contexto $contexto, string $ordem, string $origem, string $confirmado): array
    {
        $origem = trim($origem);
        if (!ctype_digit($origem)) {
            return array('ok' => false, 'erros' => array('origem' => self::NUMERO));
        }
        $origem = (string) (int) $origem;
        if ($origem === $ordem) {
            return array('ok' => false, 'erros' => array('origem' => self::ELA_MESMA));
        }
        if (!(new Regras())->pertence($contexto, $origem)) {
            return array('ok' => false, 'erros' => array('origem' => 'Ordem de compra não encontrada.'));
        }
        $banco = $contexto->banco;
        if ($banco === null || !$banco->iniciar()) {
            return array('ok' => false, 'geral' => Itens::FALHA);
        }
        $linhas = $banco->consultar("SELECT 'fx_importar_ordens' AS fx_origem, T224_Id, T224_Flag_Status, T224_D024_Id, T224_D006_Id, T224_Flag_Travar_Pedido,"
            . ' (SELECT COUNT(*) FROM T225 WHERE T225_T224_Id = T224_Id) AS Itens FROM T224 WHERE T224_Id IN (?, ?) ORDER BY T224_Id FOR UPDATE', array($ordem, $origem));
        $recusa = is_array($linhas) ? self::recusa($contexto, array_column($linhas, null, 'T224_Id'), $ordem, $origem) : Itens::FALHA;
        if ($recusa !== null || $confirmado !== 'S') {
            $banco->desfazer();
            return array('ok' => false) + ($recusa !== null ? array('geral' => $recusa) : array('confirmar' => 'Os itens da OC ' . $origem . ' passam para a OC ' . $ordem . ', e a ' . $origem . ' fica vazia. Continuar?'));
        }
        $passos = array_merge(array(
            "UPDATE T225 SET T225_T224_Id = {$ordem}, T225_Numero_Pedido_Venda = '{$origem}' WHERE T225_T224_Id = {$origem}",
            "UPDATE T224 SET T224_Flag_Status = '0', T224_Nome_Status = T224_Status_Pedido(T224_Flag_Status, T224_Id), T224_Flag_Almoxarifado = 'N' WHERE T224_Id = {$origem}",
        ), Itens::refazerOrdem($ordem), Itens::refazerOrdem($origem));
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
        foreach (array($ordem, $origem) as $id) {
            $auditoria = Auditoria::sql('U', 'T224', $id, array(), 'itens da OC ' . $origem . ' importados na OC ' . $ordem, $contexto->usuario, $contexto->ip);
            if ($auditoria !== '') {
                $banco->executar($auditoria);
            }
        }
        return array('ok' => true, 'chave' => $ordem);
    }

    /** @param array<int|string, array<string, mixed>> $ordens */
    private static function recusa(Contexto $contexto, array $ordens, string $ordem, string $origem): ?string
    {
        if (!isset($ordens[$ordem], $ordens[$origem])) {
            return Itens::FALHA;
        }
        foreach (array($ordem, $origem) as $id) {
            if (($ordens[$id]['T224_Flag_Travar_Pedido'] ?? '') === 'S') {
                return self::TRAVADA;
            }
            $trava = Regras::trava($contexto, $id);
            if ($trava !== null) {
                return $trava;
            }
        }
        foreach (self::DIFERENTES as $coluna => $motivo) {
            if ((int) $ordens[$ordem][$coluna] !== (int) $ordens[$origem][$coluna]) {
                return 'IMPORTAÇÃO CANCELADA! ' . $motivo;
            }
        }
        return (int) $ordens[$origem]['Itens'] === 0 ? self::SEM_ITENS : null;
    }
}
