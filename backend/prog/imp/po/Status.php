<?php

namespace Fx\Prog\Imp\Po;

use Closure;
use Fx\Dominio\Comex\SaldoDaQuotation;
use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Auditoria;
use Fx\Prog\Imp\Di\Regras as DaDi;
use Fx\Prog\Imp\Poanalise\Alcada;

/**
 * O status da PO (T295_Status_Pedido.sql): 0 pendente, 1 análise, 2 negada, 3 aprovada, 4 saldo parcial, 5 finalizada e
 * 6 cancelada. Aprovar e negar são da imp/poanalise.
 */
final class Status
{
    public const FORA_DO_ENVIO = 'Só a PO pendente ou negada, ou a aprovada que mudou de valor, vai para análise.';
    public const FORA_DO_CANCELAMENTO = 'A Purchase Order só pode ser cancelada se estiver com status Pendente ou Negado!';
    public const COM_DI = 'A Purchase Order já tem Declaração de Importação e não se cancela.';
    public const FALHA = 'Não foi possível gravar a PO. Tente de novo.';
    public const SEM_APROVACAO = 'não está aprovada, e só a aprovada gera D.I.';
    public const FINALIZADA = 'está finalizada, sem saldo para outra D.I.';
    public const VALOR_MUDOU = 'mudou de valor depois da aprovação. Envie para análise antes de gerar a D.I.';

    public const SO_APROVADA = 'O PDF só sai da Purchase Order aprovada.';
    public const MUDOU_SEM_PDF = 'A Purchase Order mudou de valor depois da aprovação. Envie para análise antes de imprimir.';

    /** @return list<array<string, mixed>> os comandos; o que o status não aceita diz o motivo */
    public static function daFicha(Contexto $contexto, string $po): array
    {
        $atual = self::ler($contexto, $po);
        return $atual === null ? array() : array(
            array('nome' => 'pdf', 'rotulo' => 'PDF', 'arquivo' => true, 'motivo' => self::recusaImprimir($atual)),
            array('nome' => 'enviar', 'rotulo' => 'Enviar para análise', 'motivo' => self::aceitaEnvio($atual) ? null : self::FORA_DO_ENVIO),
            array('nome' => 'cancelar', 'rotulo' => 'Cancelar PO', 'perigo' => true, 'motivo' => self::recusaCancelar($atual)),
        );
    }

    /** imp005enviarParaAnalise (IMP005.php:2725), já com a alçada, que o Hardness calcula ao abrir a janela da análise (outro.php:440). */
    public static function enviar(Contexto $contexto, string $po): array
    {
        return self::naTransacao($contexto, $po, 1, static function (array $atual) use ($contexto, $po): string|array|false {
            if (!self::aceitaEnvio($atual)) {
                return self::FORA_DO_ENVIO;
            }
            $calculo = Alcada::calcular($contexto, $po);
            return $calculo !== null && Alcada::gravar($contexto, $po, $calculo)
                ? array(self::mudar($po, 1, ", T295_Flag_Status_Liberacao = '1'"), self::refazerOc($po)) : false;
        });
    }

    /** cancelarPO (IMP005.php:28-56). Aqui, a negada que já tinha D.I. não se cancela: é compra em andamento. E o saldo volta à Quotation. */
    public static function cancelar(Contexto $contexto, string $po): array
    {
        $itens = 'SELECT T296_T294_Id FROM T296 WHERE T296_T295_Id = ' . (int) $po;
        $resposta = self::naTransacao($contexto, $po, 6, static fn (array $atual): string|array => self::recusaCancelar($atual)
            ?? array(self::mudar($po, 6, ", T295_Flag_Cancelado = 'S'"), ...SaldoDaQuotation::refazer($itens)));
        if ($resposta['ok']) {
            SaldoDaQuotation::auditar($contexto, $itens, 'cancelar a PO ' . (int) $po);
        }
        return $resposta;
    }

    /**
     * O status da PO aprovada depois de mudar item, saldo ou total. Com outro valor, volta para análise e perde a
     * aprovação (no Hardness, só na ação seguinte: imp005VerificaAlcada, IMP005.php:2744). Com o mesmo valor, o saldo todo
     * recebido ou encerrado finaliza (alteraStatusPO, IMP005.php:3176-3208), e o que sobrou é saldo parcial se já houve D.I.
     *
     * @param string $po o id ou um SELECT de ids
     * @return list<string>
     */
    public static function refazer(string $po): array
    {
        $dela = ' WHERE T295_Id IN (' . $po . ')';
        return array(
            'UPDATE T295 SET T295_Flag_Status = IF(NOT (T295_Valor_Total <=> T295_Liberou_Alcada_Valor_Total), 1,'
            . ' IF(EXISTS (SELECT 1 FROM T296 WHERE T296_T295_Id = T295_Id) AND IFNULL(' . Grade::SALDO . ', 0) <= 0, 5,'
            . ' IF(EXISTS (SELECT 1 FROM T055 JOIN T296 ON T296_Id = T055_T296_Id WHERE T296_T295_Id = T295_Id), 4, 3)))' . $dela . ' AND T295_Flag_Status IN (3, 4, 5)',
            // A alçada gravada era a do valor de antes, também na que já estava em análise.
            "UPDATE T295 SET T295_Flag_Status_Liberacao = '1', T295_Flag_Alcada = ''" . $dela . ' AND T295_Flag_Status = 1',
            // Em outro UPDATE: no mesmo, o MariaDB calcula o nome com o status antigo.
            'UPDATE T295 SET T295_Nome_Status = T295_Status_Pedido(T295_Flag_Status, T295_Id)' . $dela,
            self::refazerOc($po),
        );
    }

    /**
     * A PO aprovada antes de o Hardness guardar o valor aprovado: vale o total que ela tem, para não voltar à análise sem
     * o valor mudar. Roda antes de o total ser refeito.
     */
    public static function guardarAprovado(string $po): string
    {
        return 'UPDATE T295 SET T295_Liberou_Alcada_Valor_Total = T295_Valor_Total WHERE T295_Id IN (' . $po . ') AND T295_Flag_Status IN (3, 4, 5) AND IFNULL(T295_Liberou_Alcada_Valor_Total, 0) = 0';
    }

    /** O total da PO, que a aprovação confere (T295_Gravar_Totalizacao.sql). $po: o id, ou um SELECT de ids. */
    public static function totalizar(string $po): string
    {
        return 'UPDATE T295 SET T295_Valor_Total = (SELECT IFNULL(SUM(T296_Valor_Total_Custo), 0) FROM T296 WHERE T296_T295_Id = T295_Id),'
            . ' T295_Valor_VMLE = (SELECT IFNULL(SUM(T296_Valor_Total_Custo), 0) FROM T296 WHERE T296_T295_Id = T295_Id) WHERE T295_Id IN (' . $po . ')';
    }

    /** $colunas: o que mais muda, já com a vírgula na frente. */
    public static function mudar(string $po, int $status, string $colunas = ''): string
    {
        return 'UPDATE T295 SET T295_Flag_Status = ' . $status . ', T295_Nome_Status = T295_Status_Pedido(' . $status . ', T295_Id)' . $colunas . ' WHERE T295_Id = ' . (int) $po;
    }

    /**
     * Trava a PO, pergunta a $decide, leva ao $status e audita. $decide recebe a PO e devolve o SQL, o texto da recusa ou
     * false (falhou). A recusa não desfaz: a alçada que ela calculou fica para a fila.
     *
     * @param array<string, string> $mais o que mais entra na auditoria
     * @param Closure(array<string, mixed>): (string|list<string>|false) $decide
     */
    public static function naTransacao(Contexto $contexto, string $po, int $status, Closure $decide, array $mais = array()): array
    {
        $banco = $contexto->banco;
        if ($banco === null || !$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $atual = self::ler($contexto, $po, ' FOR UPDATE');
        $sql = $atual === null ? false : $decide($atual);
        $gravou = $sql !== false;
        foreach (is_array($sql) ? $sql : array() as $passo) {
            $gravou = $gravou && $banco->executar($passo) !== false;
        }
        if (!$gravou || !$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::FALHA);
        }
        if (is_string($sql)) {
            return array('ok' => false, 'geral' => $sql);
        }
        // A T162 é MyISAM e fica fora da transação. A decisão seguinte troca quem, quando e o valor: a história fica aqui.
        $mais += array('T295_Flag_Status' => (string) $status) + ($status === 3 ? array('T295_Liberou_Alcada_Valor_Total' => (string) $atual['T295_Valor_Total']) : array());
        $auditoria = Auditoria::sql('U', 'T295', $po, Auditoria::alterados($atual, $mais), $sql[0], $contexto->usuario, $contexto->ip);
        if ($auditoria !== '') {
            $banco->executar($auditoria);
        }
        return array('ok' => true, 'chave' => $po);
    }

    /** Só a PO em 3 ou 4 conta como OC do produto (D009_Quantidade_OC_3.sql:49). */
    private static function refazerOc(string $po): string
    {
        return DaDi::refazerOc('SELECT T296_D009_Id FROM T296 WHERE T296_T295_Id IN (' . $po . ')');
    }

    /** @return array<string, mixed>|null */
    private static function ler(Contexto $contexto, string $po, string $trava = ''): ?array
    {
        $linhas = $contexto->banco?->consultar("SELECT 'fx_po_situacao' AS fx_origem, IFNULL(T295_Flag_Status, 0) AS T295_Flag_Status, T295_Valor_Total, T295_Liberou_Alcada_Valor_Total,"
            . ' (SELECT COUNT(*) FROM T055 JOIN T296 ON T296_Id = T055_T296_Id WHERE T296_T295_Id = T295_Id) AS DIs FROM T295 WHERE T295_Id = ? AND T295_C004_Id = ?' . $trava, array($po, $contexto->empresa));
        return is_array($linhas) ? ($linhas[0] ?? null) : null;
    }

    /** @param array<string, mixed> $atual */
    private static function aceitaEnvio(array $atual): bool
    {
        $status = (int) $atual['T295_Flag_Status'];
        return $status === 0 || $status === 2
            || (($status === 3 || $status === 4) && (string) $atual['T295_Valor_Total'] !== (string) $atual['T295_Liberou_Alcada_Valor_Total']);
    }

    /**
     * A D.I. sai da PO aprovada, e pelo valor aprovado (imp005VerificaAlcada, IMP005.php:2744). A aprovada antes de o
     * Hardness guardar esse valor passa (guardarAprovado).
     *
     * @param array<string, mixed> $atual
     */
    public static function recusaGerar(array $atual): ?string
    {
        $status = (int) $atual['T295_Flag_Status'];
        if ($status !== 3 && $status !== 4) {
            return $status === 5 ? self::FINALIZADA : self::SEM_APROVACAO;
        }
        return self::mudouDeValor($atual) ? self::VALOR_MUDOU : null;
    }

    /**
     * O exportador só recebe o que foi aprovado (content.php:92-140 do imp005). A de saldo parcial e a finalizada foram.
     *
     * @param array<string, mixed> $atual
     */
    public static function recusaImprimir(array $atual): ?string
    {
        if (!in_array((int) $atual['T295_Flag_Status'], array(3, 4, 5), true)) {
            return self::SO_APROVADA;
        }
        return self::mudouDeValor($atual) ? self::MUDOU_SEM_PDF : null;
    }

    /** @param array<string, mixed> $atual */
    private static function mudouDeValor(array $atual): bool
    {
        $aprovado = (float) $atual['T295_Liberou_Alcada_Valor_Total'];
        return $aprovado !== 0.0 && $aprovado !== (float) $atual['T295_Valor_Total'];
    }

    /** @param array<string, mixed> $atual */
    private static function recusaCancelar(array $atual): ?string
    {
        if (!in_array((int) $atual['T295_Flag_Status'], array(0, 2), true)) {
            return self::FORA_DO_CANCELAMENTO;
        }
        return (int) $atual['DIs'] > 0 ? self::COM_DI : null;
    }
}
