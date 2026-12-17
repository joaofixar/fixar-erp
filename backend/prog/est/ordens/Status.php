<?php

namespace Fx\Prog\Est\Ordens;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Prog\Est\Ordemanalise\Alcada;
use Fx\Prog\Est\Ordemanalise\Analise;

/**
 * Status da OC (ticket 24). Cancela a ordem e o item, reativa a vencida, finaliza com ou sem nota,
 * devolve a aprovada para pendente e processa as vencidas da empresa. Cada mudança grava a T228:
 * o legado só grava no cancelamento da ordem (EST016.php:4200-4209) e na reativação
 * (est016/form_func-ajax.php:1124); o restante entra porque o ticket pede o histórico em toda mudança.
 *
 * O reprocesso de estoque (CAD002::D001_reprocessa_historico e reprocessaOCPedidos, EST016.php:4233,
 * form_func-ajax.php:1120 e 1437, cancelarProduto em EST016.php:6444) fica de fora desta gravação.
 */
final class Status
{
    public const SEM_OBS = 'Necessario o preenchimento do campo: Observação';
    public const JA_FINALIZADA = 'OC já está finalizada, não é permitido finalizar novamente.';
    public const COM_SALDO = 'OC possui valor pendente, favor verificar.';
    public const SEM_NF = 'Não é possível finalizar a OC: Existem produtos sem vinculo com NF de entrada.';
    public const SEM_VENCIDA = 'Não foram encontrada ordens de compra para processar';
    public const FORA_DA_REATIVACAO = 'Só a ordem vencida se reativa.';
    public const FORA_DO_RETORNO = 'Só a ordem no status 3 volta para pendente.';
    public const FORA_DA_FINALIZACAO = 'A finalização manual vale a partir do status 3.';
    public const FORA_DO_CANCELAMENTO = 'Esta ordem não se cancela neste status.';
    public const SEM_ALCADA = 'Cancelar a ordem pede a alçada 4.';
    public const NAO_E_COMPRA = 'Este comando vale para a ordem de compra.';
    public const FORA_DA_LIBERACAO = 'Só a ordem pendente ou negada se libera.';
    public const ENVIADA = 'A OC passa da sua alçada e foi para a análise (%s).';
    public const LIBERADA = 'OC liberada.';
    public const ITEM_RECEBIDO = 'Este item já foi cancelado ou já entrou em nota.';

    /**
     * est016CancelarPedido (EST016.php:4158-4241), inclusive a ordem filha (est016VerificaCancelarPedido, 4123-4150).
     * A observação é obrigatória e vai em maiúsculas.
     */
    public static function cancelar(Contexto $contexto, string $ordem, string $observacao, string $motivo = ''): array
    {
        $obs = self::maiusculas($observacao);
        if ($obs === '') {
            return array('ok' => false, 'erros' => array('observacao' => self::SEM_OBS));
        }
        $recusa = self::recusaCancelar($contexto, $ordem);
        if ($recusa !== null) {
            return array('ok' => false, 'geral' => $recusa);
        }
        $motivo = self::maiusculas($motivo);
        $passos = self::cancelamento($contexto, $ordem, $obs, $motivo);
        $filhas = $contexto->banco?->consultar('SELECT T224_Id FROM T224 WHERE T224_T224_Id_Origem = ?', array($ordem));
        $filha = is_array($filhas) ? (string) ($filhas[0]['T224_Id'] ?? '') : '';
        if (ctype_digit($filha) && $filha !== $ordem) {
            array_push($passos, ...self::cancelamento($contexto, $filha, $obs, $motivo));
        }
        return self::gravar($contexto, $ordem, $passos);
    }

    /** cancelarProduto (EST016.php:6424-6456). A observação e a T228 são do ticket; o legado não as pede. */
    public static function cancelarItem(Contexto $contexto, string $item, string $observacao): array
    {
        $obs = self::maiusculas($observacao);
        if ($obs === '') {
            return array('ok' => false, 'erros' => array('observacao' => self::SEM_OBS));
        }
        if (!ctype_digit($item)) {
            return array('ok' => false, 'geral' => 'Item não encontrado.');
        }
        $linhas = $contexto->banco?->consultar("SELECT 'fx_item_oc' AS fx_origem, T225_T224_Id, T225_Flag_Cancelada, T014_Id"
            . " FROM T225 LEFT JOIN T014 ON T014_T225_Id = T225_Id AND T014_Flag_Cancelada != 'S' WHERE T225_Id = ?", array($item));
        $itemRow = is_array($linhas) ? ($linhas[0] ?? array()) : array();
        $ordem = (string) ($itemRow['T225_T224_Id'] ?? '');
        if (!ctype_digit($ordem)) {
            return array('ok' => false, 'geral' => 'Item não encontrado.');
        }
        if (($itemRow['T225_Flag_Cancelada'] ?? '') === 'S' || (int) ($itemRow['T014_Id'] ?? 0) > 0) {
            return array('ok' => false, 'geral' => self::ITEM_RECEBIDO);
        }
        $resposta = self::gravar($contexto, $ordem, array(
            'UPDATE T006 SET T006_T225_Id = 0 WHERE T006_T225_Id = ' . $item,
            "UPDATE T225 SET T225_Flag_Cancelada = 'S', T225_T219_Id = 0 WHERE T225_Id = " . $item,
            "CALL T224_Gravar_Totalizacao_3('" . $ordem . "')",
            'UPDATE T224 SET ' . self::nome() . ' WHERE T224_Id = ' . $ordem,
            self::historia($ordem, $contexto->usuario, 'Item cancelado', $obs),
        ));
        if (($resposta['ok'] ?? false) === true) {
            $resposta['chave'] = $item;
        }
        return $resposta;
    }

    /** reativarPedido (form_func-ajax.php:1105-1125). O botão só aparece na compra, no status 12 (content.php:104 e 126-128). */
    public static function reativar(Contexto $contexto, string $ordem): array
    {
        $recusa = self::recusaDaCompra($contexto, $ordem);
        if ($recusa !== null) {
            return array('ok' => false, 'geral' => $recusa);
        }
        if (self::flag($contexto, $ordem) !== '12') {
            return array('ok' => false, 'geral' => self::FORA_DA_REATIVACAO);
        }
        return self::gravar($contexto, $ordem, array(
            "UPDATE T224 SET T224_Flag_Status = '', " . self::nome() . ' WHERE T224_Id = ' . $ordem,
            self::historia($ordem, $contexto->usuario, 'Reativado', ''),
        ));
    }

    /**
     * O botão Finaliza manual (content.php:135-136 e 190-218). Com a C031 obrigatorioOCNotaFiscalCompra,
     * segue alterarStatusOCVinculada (EST004.php:9027-9081). Sem ela, status 13 (form_func-ajax.php:1419-1442).
     */
    public static function finalizar(Contexto $contexto, string $ordem): array
    {
        $recusa = self::recusaDaCompra($contexto, $ordem);
        if ($recusa !== null) {
            return array('ok' => false, 'geral' => $recusa);
        }
        $status = self::flag($contexto, $ordem);
        if ($status === '10') {
            return array('ok' => false, 'geral' => self::JA_FINALIZADA);
        }
        if (!is_numeric($status) || (int) $status < 3) {
            return array('ok' => false, 'geral' => self::FORA_DA_FINALIZACAO);
        }
        return $contexto->configuracao('obrigatorioOCNotaFiscalCompra') === 'S'
            ? self::comNota($contexto, $ordem)
            : self::gravar($contexto, $ordem, array(
                "UPDATE T224 SET T224_Flag_Status = '13', " . self::nome() . ' WHERE T224_Id = ' . $ordem,
                self::historia($ordem, $contexto->usuario, 'OC finalizada manual', ''),
            ));
    }

    /**
     * Liberar a OC pendente ou negada (verificaAlcada e enviarParaAnalise, est016/form_func-ajax.php:1229-1285
     * e EST016.php:3725): dentro da alçada de quem pede (ou sem o controle), aprova como a análise;
     * fora, vai para a fila da análise (status 1) com a alçada que exige.
     */
    public static function liberar(Contexto $contexto, string $ordem): array
    {
        if (!in_array(self::flag($contexto, $ordem), array('', '0', '2'), true)) {
            return array('ok' => false, 'geral' => self::FORA_DA_LIBERACAO);
        }
        $recusa = Alcada::recusa($contexto, $ordem);
        if ($recusa === null) {
            $resposta = Analise::aprovar($contexto, $ordem);
            if (($resposta['ok'] ?? false) === true) {
                $contexto->banco?->executar(self::historia($ordem, $contexto->usuario, 'OC liberada', ''));
                $resposta['mensagem'] = self::LIBERADA;
            }
            return $resposta;
        }
        $alcada = Alcada::calcular($contexto, $ordem)['alcada'];
        $resposta = self::gravar($contexto, $ordem, array(
            "UPDATE T224 SET T224_Flag_Status_Liberacao = '1', T224_Flag_Status = '1', " . self::nome() . ' WHERE T224_Id = ' . $ordem,
            self::historia($ordem, $contexto->usuario, 'Enviada para análise', 'Exige alçada: ' . (Alcada::NOMES[$alcada] ?? $alcada)),
        ));
        if (($resposta['ok'] ?? false) === true) {
            $resposta['mensagem'] = sprintf(self::ENVIADA, Alcada::NOMES[$alcada] ?? $alcada);
        }
        return $resposta;
    }

    /** retornarOCPendente (form_func-ajax.php:1445-1448). O botão só aparece na compra, no status 3 (content.php:104 e 130-131). */
    public static function retornar(Contexto $contexto, string $ordem): array
    {
        $recusa = self::recusaDaCompra($contexto, $ordem);
        if ($recusa !== null) {
            return array('ok' => false, 'geral' => $recusa);
        }
        if (self::flag($contexto, $ordem) !== '3') {
            return array('ok' => false, 'geral' => self::FORA_DO_RETORNO);
        }
        return self::gravar($contexto, $ordem, array(
            "UPDATE T224 SET T224_Flag_Status = '0', " . self::nome() . ", T224_Liberou_Alcada_Data = '0000-00-00 00:00:00',"
                . " T224_Flag_Status_Liberacao = '0', T224_Liberou_Alcada_C007_Id = '0' WHERE T224_Id = " . $ordem,
            self::historia($ordem, $contexto->usuario, 'Ordem de Compra retornada', ''),
        ));
    }

    /**
     * EST016ProcessarOCVencida sem id (EST016.php:5359-5390): a empresa, o prazo da C031, fora a nota
     * travada e os status 8 e 12. O legado não grava a T228; aqui grava um 'Pedido Vencido' por ordem.
     */
    public static function vencidas(Contexto $contexto): array
    {
        $prazo = $contexto->configuracao('PrazoVencerOrdemCompra');
        $linhas = $contexto->banco?->consultar("SELECT 'fx_vencidas_oc' AS fx_origem, T224_Id FROM T224"
            . ' LEFT JOIN T225 ON T224_Id = T225_T224_Id'
            . ' LEFT JOIN T014 ON T014_T225_Id = T225_Id'
            . ' LEFT JOIN T013 ON T013_Id = T014_T013_Id'
            . ' WHERE T224_C004_Id = ?'
            . ' AND DATEDIFF(CURDATE(), T224_Data_Emissao) > ?'
            . " AND (T014_T225_Id IS NULL OR T013_Flag_Travar_Nota != 'S')"
            . ' AND T224_Flag_Status != 8 AND T224_Flag_Status != 12 GROUP BY T224_Id', array($contexto->empresa, is_numeric($prazo) ? $prazo : '0'));
        $passos = array();
        $primeira = '';
        foreach (is_array($linhas) ? $linhas : array() as $linha) {
            $id = (string) ($linha['T224_Id'] ?? '');
            if (!ctype_digit($id)) {
                continue;
            }
            $primeira = $primeira === '' ? $id : $primeira;
            $passos[] = "UPDATE T224 SET T224_Flag_Status = '12', " . self::nome() . ' WHERE T224_Id = ' . $id;
            $passos[] = self::historia($id, $contexto->usuario, 'Pedido Vencido', '');
        }
        if ($passos === array()) {
            return array('ok' => false, 'geral' => self::SEM_VENCIDA);
        }
        return self::gravar($contexto, $primeira, $passos);
    }

    /** @return list<array<string, mixed>> */
    public static function daFicha(Contexto $contexto, string $ordem): array
    {
        $cabeca = self::cabeca($contexto, $ordem);
        $status = (string) ($cabeca['T224_Flag_Status'] ?? '');
        $comandos = array();
        if (in_array($status, array('', '0', '2'), true)) {
            $comandos[] = array('nome' => 'liberar', 'rotulo' => 'Liberar');
        }
        if (self::podeCancelar($contexto, $status)) {
            $comandos[] = array(
                'nome' => 'cancelar',
                'rotulo' => 'Cancelar',
                'campos' => array(array('id' => 'observacao', 'rotulo' => 'Observação', 'tipo' => 'texto', 'obrigatorio' => true)),
            );
        }
        if ((string) ($cabeca['T224_Flag_Tipo'] ?? '') !== '1') {
            return $comandos;
        }
        if ($status === '12') {
            $comandos[] = array('nome' => 'reativar', 'rotulo' => 'Reativar');
        }
        if ($status === '3') {
            $comandos[] = array('nome' => 'retornar', 'rotulo' => 'Retornar pendente');
        }
        if (is_numeric($status) && (int) $status >= 3 && $status !== '10') {
            $comandos[] = array('nome' => 'finalizar', 'rotulo' => 'Finalizar');
        }
        return $comandos;
    }

    /** @return list<string> */
    private static function cancelamento(Contexto $contexto, string $ordem, string $observacao, string $motivo): array
    {
        return array(
            'UPDATE T224 SET T224_D047_Id = ' . Literal::texto($motivo) . ', T224_Observacao_Pedido_Perdido = ' . Literal::texto($observacao) . ','
                . " T224_Flag_Status = '11', " . self::nome() . ", T224_Flag_Travar_Pedido = '1', T224_Flag_Situacao = '',"
                . " T224_Flag_Almoxarifado = '', T224_Flag_Status_Servicos = 3 WHERE T224_Id = " . $ordem,
            self::historia($ordem, $contexto->usuario, 'Pedido Cancelado', $observacao),
            'UPDATE T225 SET T225_T219_Id = 0 WHERE T225_T224_Id = ' . $ordem,
            'UPDATE T006 SET T006_T225_Id = 0 WHERE T006_T225_Id IN (SELECT T225_Id FROM T225 WHERE T225_T224_Id = ' . $ordem . ')',
        );
    }

    /** alterarStatusOCVinculada com o id da OC (EST004.php:9027-9081). */
    private static function comNota(Contexto $contexto, string $ordem): array
    {
        $linhas = $contexto->banco?->consultar("SELECT 'fx_finalizar_oc' AS fx_origem, T224_Flag_Status,"
            . ' T224_Status_Pedido(T224_Flag_Status, T224_Id) AS Status, T224_Valor_Pendente,'
            . " ROUND(SUM(DISTINCT CONCAT(IFNULL(T014_Quantidade,'0.00000'),T014_Id))/SUM(DISTINCT CONCAT(T225_Quantidade,T225_Id)),2)*100 AS Percent"
            . ' FROM T225 LEFT JOIN T014 ON T014_T225_Id = T225_Id LEFT JOIN T224 ON T224_Id = T225_T224_Id'
            . " WHERE T224_Id = ? AND T014_Flag_Cancelada != 'S' AND T225_Flag_Cancelada != 'S' GROUP BY T224_Id", array($ordem));
        $row = is_array($linhas) ? ($linhas[0] ?? array()) : array();
        if (!isset($row['Percent']) && !isset($row['T224_Valor_Pendente'])) {
            return array('ok' => false, 'geral' => self::SEM_NF);
        }
        $flag = (string) ($row['T224_Flag_Status'] ?? '');
        if ($flag === '5' || $flag === '6') {
            return array('ok' => false, 'geral' => 'A OC ' . $ordem . ' está com o status ' . (string) ($row['Status'] ?? '')
                . '. É necessário primeiro concluir a coleta da OC para depois finalizar OC manualmente.');
        }
        if ($flag === '10') {
            return array('ok' => false, 'geral' => self::JA_FINALIZADA);
        }
        if ((float) ($row['T224_Valor_Pendente'] ?? 0) > 0) {
            return array('ok' => false, 'geral' => self::COM_SALDO);
        }
        $fechou = (float) ($row['Percent'] ?? 0) >= 100;
        $codigo = $fechou ? '13' : '9';
        $resposta = self::gravar($contexto, $ordem, array(
            "UPDATE T224 SET T224_Flag_Status = '" . $codigo . "', " . self::nome() . ' WHERE T224_Id = ' . $ordem,
            self::historia($ordem, $contexto->usuario, 'OC finalizada manual', ''),
        ));
        if ($fechou || ($resposta['ok'] ?? false) !== true) {
            return $resposta;
        }
        $resposta['geral'] = self::SEM_NF;
        return $resposta;
    }

    /** @return array<string, mixed> */
    private static function cabeca(Contexto $contexto, string $ordem): array
    {
        $linhas = $contexto->banco?->consultar("SELECT 'fx_status_oc' AS fx_origem, T224_Flag_Status, T224_Flag_Tipo FROM T224 WHERE T224_Id = ?", array($ordem));
        return is_array($linhas) ? ($linhas[0] ?? array()) : array();
    }

    private static function flag(Contexto $contexto, string $ordem): string
    {
        return (string) (self::cabeca($contexto, $ordem)['T224_Flag_Status'] ?? '');
    }

    /** O ícone da grade, alçada 4, nos status vazio, 0, 2, 3 ou 7 (grid.php:29 e grid_func-callback.php:24). */
    private static function podeCancelar(Contexto $contexto, string $status): bool
    {
        return $contexto->alcada === 4 && (in_array($status, array('', '0', '2', '3'), true) || $status === '7');
    }

    private static function recusaCancelar(Contexto $contexto, string $ordem): ?string
    {
        if ($contexto->alcada !== 4) {
            return self::SEM_ALCADA;
        }
        return self::podeCancelar($contexto, self::flag($contexto, $ordem)) ? null : self::FORA_DO_CANCELAMENTO;
    }

    /** Os botões de status ficam no ramo da compra (content.php:104). */
    private static function recusaDaCompra(Contexto $contexto, string $ordem): ?string
    {
        return (string) (self::cabeca($contexto, $ordem)['T224_Flag_Tipo'] ?? '') === '1' ? null : self::NAO_E_COMPRA;
    }

    private static function nome(): string
    {
        return 'T224_Nome_Status = T224_Status_Pedido(T224_Flag_Status, T224_Id)';
    }

    private static function historia(string $ordem, int $usuario, string $descricao, string $observacao): string
    {
        return 'INSERT INTO T228 (T228_T224_Id, T228_C007_Id, T228_Data, T228_Descricao, T228_Observacao) VALUES ('
            . $ordem . ', ' . $usuario . ', CURRENT_TIMESTAMP(), ' . Literal::texto($descricao) . ', ' . Literal::texto($observacao) . ')';
    }

    private static function maiusculas(string $texto): string
    {
        return mb_strtoupper(trim($texto), 'UTF-8');
    }

    /** @param list<string> $sql */
    private static function gravar(Contexto $contexto, string $ordem, array $sql): array
    {
        $banco = $contexto->banco;
        if ($banco === null || !$banco->iniciar()) {
            return array('ok' => false, 'geral' => Precos::FALHA);
        }
        foreach ($sql as $passo) {
            if ($banco->executar($passo) === false) {
                $banco->desfazer();
                return array('ok' => false, 'geral' => Precos::FALHA);
            }
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => Precos::FALHA);
        }
        return array('ok' => true, 'chave' => $ordem);
    }
}
