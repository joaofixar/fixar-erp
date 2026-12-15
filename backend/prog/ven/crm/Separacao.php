<?php

namespace Fx\Prog\Ven\Crm;

use Fx\Dominio\Estoque\Reserva;
use Fx\Framework\Contexto;

/**
 * Leva o pedido liberado para a expedição direto à Separação, sem a etapa Imprimir.
 *
 * O Liberar para Expedição (Liberacao) já leva o pedido direto à Separação. Este comando serve ao
 * pedido parado em 1 (Imprimir), liberado pelo legado ou pela análise de crédito. Faz o que a
 * impressão faria (EST002.php ImprimirPedidoUsuarioAutenticado, 100, e ImprimirPedido, 130):
 * reprocessa a reserva de estoque dos itens, recusa sem estoque, e passa a 2 (Separação), 10 ou 3
 * conforme desabilitarSeparacao e desabilitarConferencia. O usuário da sessão fica como quem
 * imprimiu, como na impressão autenticada. Pedido em outro status fica como está.
 */
final class Separacao
{
    public const NAO_LIBERADO = 'Este pedido ainda não foi liberado para a expedição.';
    public const SEM_ESTOQUE = 'Existem produtos sem estoque. Favor verificar.';

    public static function separar(Contexto $contexto, array $dados): array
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
            'SELECT T005_Id, T005_Flag_Status, T005_Nome_Status FROM T005'
            . ' WHERE T005_Id = ' . $chave . ' AND T005_C004_Id = ' . $contexto->empresa
        );
        if ($linhas === false) {
            return Apoio::geral(Apoio::FALHA);
        }
        if (!isset($linhas[0])) {
            return Apoio::geral(Apoio::NAO_ACHADO);
        }
        $flag = (string) ($linhas[0]['T005_Flag_Status'] ?? '');
        // Já passou da impressão (EST002.php:155): não há o que fazer, e não é erro.
        if ((int) $flag > 1) {
            return array('ok' => true, 'chave' => $chave, 'status' => (string) ($linhas[0]['T005_Nome_Status'] ?? ''));
        }
        // 0 é Pendente: o Faturar não liberou (foi para análise ou recusou).
        if ($flag !== '1') {
            return Apoio::geral(self::NAO_LIBERADO);
        }

        $banco->iniciar();
        $falha = self::reservarEConferir($contexto, $chave);
        if ($falha !== null) {
            $banco->desfazer();
            return Apoio::geral($falha);
        }

        [$status, $frase] = self::destino($contexto);
        $passos = array(
            // EST002.php:190-202. T005_Status_Pedido lê o status já trocado, como no Hardness.
            "UPDATE T005 SET T005_Usuario_Pecas = '" . $contexto->usuario . "', T005_Data_Separacao_Pecas = NOW(),"
                . " T005_Flag_Status = '" . $status . "', T005_Nome_Status = T005_Status_Pedido(T005_Flag_Status, 1),"
                . " T005_C007_Id_Separou = '" . $contexto->usuario . "', T005_Flag_Marcado = 'N'"
                . ' WHERE T005_Id = ' . $chave,
            'INSERT INTO T178 (T178_T005_Id, T178_C007_Id, T178_Data, T178_Descricao, T178_Observacao) VALUES ('
                . $chave . ', ' . $contexto->usuario . ', CURRENT_TIMESTAMP(), ' . Apoio::texto($frase) . ", '')",
        );
        foreach ($passos as $sql) {
            if ($banco->executar($sql) === false) {
                $banco->desfazer();
                return Apoio::geral(Apoio::FALHA);
            }
        }
        $banco->confirmar();
        return array('ok' => true, 'chave' => $chave, 'status' => $status);
    }

    /**
     * Reprocessa a reserva dos produtos do pedido e confere o estoque dos itens (EST002.php:162-178),
     * dentro da transação de quem chama. null: tudo certo; senão, a mensagem.
     */
    public static function reservarEConferir(Contexto $contexto, string $chave): ?string
    {
        $banco = $contexto->banco;
        // EST002.php:162-165: a reserva dos itens deste pedido, produto a produto.
        $produtos = $banco->consultar(
            'SELECT DISTINCT D009_Id, (D009_Quantidade_Estoque - D009_Quantidade_Estoque_Loja) AS Saldo'
            . ' FROM T006 LEFT JOIN D009 ON D009_Id = T006_D009_Id'
            . ' WHERE T006_T005_Id = ' . $chave . ' AND D009_Id IS NOT NULL'
        );
        if ($produtos === false) {
            return Apoio::FALHA;
        }
        foreach ($produtos as $produto) {
            if (!Reserva::reprocessar($banco, (string) $produto['D009_Id'], (float) ($produto['Saldo'] ?? 0))) {
                return Apoio::FALHA;
            }
        }
        // EST002.php:167-178: item com mais quantidade que a reserva recusa, salvo permitirFaturarSemEstoque.
        if ($contexto->configuracao('permitirFaturarSemEstoque') === 'S') {
            return null;
        }
        $falta = $banco->consultar(
            'SELECT T006_Id FROM T006'
            . ' LEFT JOIN T005 ON T005_Id = T006_T005_Id'
            . ' LEFT JOIN T055 ON T055_D009_Id = T006_D009_Id AND T055_T075_Id = T006_T075_Id'
            . ' WHERE T006_T005_Id = ' . $chave
            . ' AND (T006_Quantidade > IF(IFNULL(T006_T075_Id, 0) > 0, IFNULL(T055_Quantidade, 0),'
            . ' IF(IFNULL(T006_T206_Id, 0) > 0, D009_Quantidade_DF(T006_D009_Id, T006_T206_Id, T006_Id), IFNULL(T006_Quantidade_Estoque, 0))))'
            . ' AND IF(IFNULL(T006_C004_Id_Estoque, 0) > 0, T006_C004_Id_Estoque, T005_C004_Id) = T005_C004_Id'
            . ' LIMIT 1'
        );
        if ($falta === false) {
            return Apoio::FALHA;
        }
        return $falta === array() ? null : self::SEM_ESTOQUE;
    }

    /**
     * O status depois da impressão (EST002.php:180-189).
     *
     * @return array{0: string, 1: string}
     */
    public static function destino(Contexto $contexto): array
    {
        $semSeparacao = $contexto->configuracao('desabilitarSeparacao') === 'S';
        $semConferencia = $contexto->configuracao('desabilitarConferencia') === 'S';
        if ($semSeparacao && $semConferencia) {
            return array('3', 'Enviou para emissão de NF');
        }
        if ($semSeparacao) {
            return array('10', 'Enviou para conferência');
        }
        return array('2', 'Enviou para separação');
    }
}
