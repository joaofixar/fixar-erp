<?php

namespace Fx\Dominio\Notificacoes;

use Fx\Framework\Banco\Conexao;

/**
 * A vigia (docs/adr/0060): vira em notificação as marcas que os documentos já levam, ponha quem
 * puser, o framework ou o Hardness:
 *  - T003/T005_Flag_Notificacao_Liberacao: S aprovado, N negado na análise comercial
 *    (AlcadaDoDocumento::aprovar, crm/Analise, VEN005, VEN013);
 *  - T005_Flag_Notificacao_Financeiro: S crédito liberado, N negado (fin/analisecredito, FIN007);
 *  - T005_Flag_Reenviado_Almoxarifado = S com o _Lido = N: o pedido voltou ao vendedor
 *    (Devolver da fin/analisecredito, FIN007, EST002 e VEN012 do Hardness);
 *  - T005_Flag_Notificacao_Estoque: S entrou saldo que cobre um item (Estoque\Reserva e o
 *    CAD002::processaEstoquePedidos do Hardness, também na entrada de NF de compra).
 *
 * Cada marca lida é apagada na mesma transação da notificação, como o Hardness fazia ao abrir o
 * documento (ven001/ven002 content.php). Os recortes de data são os do NOTIFICACOES.php do
 * Hardness: 30 dias de emissão para a liberação e o crédito, 90 para o estoque.
 *
 * Quem dispara é a consulta do sino (no máximo uma passada a cada INTERVALO segundos, com a trava
 * do banco para duas abas não rodarem juntas): não há rotina agendada no servidor. Na primeira
 * passada, o que já estava marcado entra como lido, para o sino não amanhecer com meses de aviso.
 * Quem agiu não é avisado do que fez (o vendedor que aprovou o próprio orçamento).
 */
final class Vigia
{
    public const INTERVALO = 20;
    private const TRAVA = 'fx_notificacao_vigia';
    private const LIMITE = 200;
    /** Os status em que o pedido ainda pode ser liberado (Prog\Ven\Crm\Liberacao::LIBERAVEIS). */
    public const LIBERAVEIS = '0, 9, 14, 15, 22, 26';

    /** Uma passada, se a última foi há mais de $intervalo segundos. Devolve quantas mandou. */
    public static function rodar(Conexao $banco, int $intervalo = self::INTERVALO): int
    {
        $trava = $banco->consultar("SELECT GET_LOCK('" . self::TRAVA . "', 0) AS ok");
        if (!is_array($trava) || (string) ($trava[0]['ok'] ?? '') !== '1') {
            return 0;
        }
        try {
            $relogio = Estrutura::consultar(
                $banco,
                "SELECT rodou_em > NOW() - INTERVAL ? SECOND AS recente FROM fx_notificacao_vigia WHERE nome = 'vigia'",
                array((string) $intervalo),
            );
            if ($relogio === false || (string) ($relogio[0]['recente'] ?? '0') === '1') {
                return 0;
            }
            $primeira = !isset($relogio[0]);
            if ($banco->executar("INSERT INTO fx_notificacao_vigia (nome, rodou_em) VALUES ('vigia', NOW()) ON DUPLICATE KEY UPDATE rodou_em = NOW()") === false) {
                return 0;
            }
            return self::orcamentos($banco, $primeira) + self::pedidos($banco, $primeira)
                + self::credito($banco, $primeira) + self::estoque($banco, $primeira)
                + self::devolvidos($banco, $primeira);
        } finally {
            $banco->consultar("SELECT RELEASE_LOCK('" . self::TRAVA . "')");
        }
    }

    /** Orçamento aprovado ou negado na análise comercial. */
    public static function orcamentos(Conexao $banco, bool $primeira = false): int
    {
        $linhas = $banco->consultar(
            'SELECT T003_Id AS id, T003_C004_Id AS empresa, T003_Flag_Notificacao_Liberacao AS marca,'
            . ' COALESCE(NULLIF(T003_C007_Id_Vendedor_Interno, 0), T003_C007_Id, 0) AS vendedor,'
            . ' T003_Valor_Total AS total, ' . self::CLIENTE . ' AS cliente,'
            . ' T003_Liberou_Alcada_Observacao_Nao_Liberado AS motivo,'
            . ' IFNULL(T003_Liberou_Alcada_C007_Id, 0) AS agiu, ' . self::QUEM . ' AS quem'
            . ' FROM T003'
            . ' LEFT JOIN D024 ON D024_Id = T003_D024_Id'
            . ' LEFT JOIN C007 ON C007_Id = T003_Liberou_Alcada_C007_Id'
            . " WHERE T003_Flag_Notificacao_Liberacao IN ('S', 'N')"
            . ' AND T003_Data_Emissao >= CURRENT_DATE() - INTERVAL 30 DAY'
            . ' ORDER BY T003_Id LIMIT ' . self::LIMITE
        );
        $gerou = 0;
        foreach (is_array($linhas) ? $linhas : array() as $linha) {
            $id = (string) $linha['id'];
            $aprovado = (string) $linha['marca'] === 'S';
            $aviso = $aprovado
                ? array(
                    'tipo' => Tipos::ORCAMENTO_APROVADO,
                    'titulo' => 'Orçamento ' . $id . ' aprovado',
                    'detalhe' => self::juntar(array((string) $linha['cliente'], self::reais($linha['total']), self::por('aprovado por', $linha['quem']))),
                    'acoes' => array(self::abrir('Abrir orçamento', 'VEN ' . $id)),
                )
                : array(
                    'tipo' => Tipos::ORCAMENTO_NEGADO,
                    'titulo' => 'Orçamento ' . $id . ' negado',
                    'detalhe' => self::juntar(array(self::motivo($linha['motivo']), self::por('por', $linha['quem']))),
                    'acoes' => array(self::abrir('Abrir orçamento', 'VEN ' . $id)),
                );
            $aviso += array('documento' => 'orcamento', 'numero' => $id);
            $gerou += self::entregar($banco, $linha, $aviso, $primeira,
                "UPDATE T003 SET T003_Flag_Notificacao_Liberacao = '' WHERE T003_Id = ? AND T003_Flag_Notificacao_Liberacao = ?");
        }
        return $gerou;
    }

    /** Pedido aprovado ou negado na análise comercial. */
    public static function pedidos(Conexao $banco, bool $primeira = false): int
    {
        $linhas = $banco->consultar(
            'SELECT T005_Id AS id, T005_C004_Id AS empresa, T005_Flag_Notificacao_Liberacao AS marca,'
            . ' ' . self::VENDEDOR . ' AS vendedor, T005_Valor_Total AS total, ' . self::CLIENTE . ' AS cliente,'
            . ' T005_Liberou_Alcada_Observacao_Nao_Liberado AS motivo,'
            . ' IFNULL(T005_Liberou_Alcada_C007_Id, 0) AS agiu, ' . self::QUEM . ' AS quem'
            . ' FROM T005'
            . ' LEFT JOIN D024 ON D024_Id = T005_D024_Id'
            . ' LEFT JOIN C007 ON C007_Id = T005_Liberou_Alcada_C007_Id'
            . " WHERE T005_Flag_Notificacao_Liberacao IN ('S', 'N')"
            . ' AND T005_Data_Emissao >= CURRENT_DATE() - INTERVAL 30 DAY'
            . ' ORDER BY T005_Id LIMIT ' . self::LIMITE
        );
        $gerou = 0;
        foreach (is_array($linhas) ? $linhas : array() as $linha) {
            $id = (string) $linha['id'];
            $aprovado = (string) $linha['marca'] === 'S';
            $aviso = $aprovado
                ? array(
                    'tipo' => Tipos::PEDIDO_APROVADO,
                    'titulo' => 'Pedido ' . $id . ' aprovado na análise comercial',
                    'detalhe' => self::juntar(array((string) $linha['cliente'], self::reais($linha['total']), self::por('aprovado por', $linha['quem']))),
                    'acoes' => array(self::abrir('Abrir pedido', 'PED ' . $id)),
                )
                : array(
                    'tipo' => Tipos::PEDIDO_NEGADO,
                    'titulo' => 'Pedido ' . $id . ' negado na análise comercial',
                    'detalhe' => self::juntar(array(self::motivo($linha['motivo']), self::por('por', $linha['quem']))),
                    'acoes' => array(self::abrir('Abrir pedido', 'PED ' . $id)),
                );
            $aviso += array('documento' => 'pedido', 'numero' => $id);
            $gerou += self::entregar($banco, $linha, $aviso, $primeira,
                "UPDATE T005 SET T005_Flag_Notificacao_Liberacao = '' WHERE T005_Id = ? AND T005_Flag_Notificacao_Liberacao = ?");
        }
        return $gerou;
    }

    /** Crédito liberado ou negado na análise de crédito. */
    public static function credito(Conexao $banco, bool $primeira = false): int
    {
        $linhas = $banco->consultar(
            'SELECT T005_Id AS id, T005_C004_Id AS empresa, T005_Flag_Notificacao_Financeiro AS marca,'
            . ' ' . self::VENDEDOR . ' AS vendedor, T005_Valor_Total AS total, ' . self::CLIENTE . ' AS cliente,'
            . ' T005_Motivo_Nao_Liberado AS motivo, T005_Nome_Status AS situacao,'
            . ' IFNULL(T005_Liberacao_Credito_Id, 0) AS agiu, ' . self::QUEM . ' AS quem'
            . ' FROM T005'
            . ' LEFT JOIN D024 ON D024_Id = T005_D024_Id'
            . ' LEFT JOIN C007 ON C007_Id = T005_Liberacao_Credito_Id'
            . " WHERE T005_Flag_Notificacao_Financeiro IN ('S', 'N')"
            . ' AND T005_Data_Emissao >= CURRENT_DATE() - INTERVAL 30 DAY'
            . ' ORDER BY T005_Id LIMIT ' . self::LIMITE
        );
        $gerou = 0;
        foreach (is_array($linhas) ? $linhas : array() as $linha) {
            $id = (string) $linha['id'];
            $liberado = (string) $linha['marca'] === 'S';
            $situacao = trim((string) ($linha['situacao'] ?? ''));
            $aviso = $liberado
                ? array(
                    'tipo' => Tipos::CREDITO_LIBERADO,
                    'titulo' => 'Pedido ' . $id . ' liberado no crédito',
                    'detalhe' => self::juntar(array((string) $linha['cliente'], $situacao === '' ? '' : 'foi para ' . $situacao)),
                )
                : array(
                    'tipo' => Tipos::CREDITO_NEGADO,
                    'titulo' => 'Pedido ' . $id . ': crédito negado',
                    // FIN007 e fin/analisecredito põem a data e a hora na frente do motivo.
                    'detalhe' => self::juntar(array(
                        self::motivo(preg_replace('#^\d{2}/\d{2}/\d{4} \d{2}:\d{2}:\d{2} #', '', (string) ($linha['motivo'] ?? '')) ?? ''),
                        self::por('por', $linha['quem']),
                    )),
                );
            $aviso += array('documento' => 'pedido', 'numero' => $id, 'acoes' => array(self::abrir('Abrir pedido', 'PED ' . $id)));
            $gerou += self::entregar($banco, $linha, $aviso, $primeira,
                "UPDATE T005 SET T005_Flag_Notificacao_Financeiro = '' WHERE T005_Id = ? AND T005_Flag_Notificacao_Financeiro = ?");
        }
        return $gerou;
    }

    /**
     * Entrou estoque para um pedido que ainda não foi liberado. Com todos os itens que movimentam
     * estoque cobertos, diz que já pode liberar; com parte, diz quantos. A notificação só abre o
     * pedido: liberar é no documento, com o vendedor olhando (decisão do Jhon, 16/12).
     */
    public static function estoque(Conexao $banco, bool $primeira = false): int
    {
        $linhas = $banco->consultar(
            'SELECT T005_Id AS id, T005_C004_Id AS empresa, T005_Flag_Notificacao_Estoque AS marca,'
            . ' ' . self::VENDEDOR . ' AS vendedor, T005_Valor_Total AS total, ' . self::CLIENTE . ' AS cliente,'
            . ' 0 AS agiu,'
            . ' (SELECT COUNT(*) FROM T006 INNER JOIN D006 ON D006_Id = T006_D006_Id'
            . "   WHERE T006_T005_Id = T005_Id AND D006_Flag_Estoque = 'D') AS itens,"
            . ' (SELECT COUNT(*) FROM T006 INNER JOIN D006 ON D006_Id = T006_D006_Id'
            . "   WHERE T006_T005_Id = T005_Id AND D006_Flag_Estoque = 'D'"
            . '   AND IFNULL(T006_Quantidade_Estoque, 0) >= T006_Quantidade) AS cobertos'
            . ' FROM T005'
            . ' LEFT JOIN D024 ON D024_Id = T005_D024_Id'
            . " WHERE T005_Flag_Notificacao_Estoque = 'S'"
            . ' AND T005_Data_Emissao >= CURRENT_DATE() - INTERVAL 90 DAY'
            . ' AND IFNULL(T005_Flag_Status, 0) IN (' . self::LIBERAVEIS . ')'
            . ' ORDER BY T005_Id LIMIT ' . self::LIMITE
        );
        $gerou = 0;
        $apagar = "UPDATE T005 SET T005_Flag_Notificacao_Estoque = 'N' WHERE T005_Id = ? AND T005_Flag_Notificacao_Estoque = ?";
        foreach (is_array($linhas) ? $linhas : array() as $linha) {
            $id = (string) $linha['id'];
            $itens = (int) ($linha['itens'] ?? 0);
            $cobertos = (int) ($linha['cobertos'] ?? 0);
            if ($itens <= 0 || $cobertos <= 0) {
                // Nada que avisar (o saldo já foi para outro pedido): só tira a marca.
                $banco->executar($apagar, array($id, (string) $linha['marca']));
                continue;
            }
            $todos = $cobertos >= $itens;
            $aviso = $todos
                ? array(
                    'tipo' => Tipos::ESTOQUE_CHEGOU,
                    'titulo' => 'Entrou estoque para o pedido ' . $id,
                    'detalhe' => self::juntar(array((string) $linha['cliente'], $itens === 1 ? 'o item tem estoque agora' : 'os ' . $itens . ' itens têm estoque agora', 'já pode liberar para expedição')),
                    'acoes' => array(self::abrir('Abrir pedido', 'PED ' . $id)),
                )
                : array(
                    'tipo' => Tipos::ESTOQUE_PARCIAL,
                    'titulo' => 'Estoque parcial para o pedido ' . $id,
                    'detalhe' => self::juntar(array((string) $linha['cliente'], $cobertos . ' de ' . $itens . ' itens com estoque')),
                    'acoes' => array(self::abrir('Abrir pedido', 'PED ' . $id)),
                );
            $aviso += array('documento' => 'pedido', 'numero' => $id);
            $gerou += self::entregar($banco, $linha, $aviso, $primeira, $apagar);
        }
        return $gerou;
    }

    /**
     * O pedido voltou para o vendedor (NOTIFICACOES.php::pedidoRetornoAlmoxarifado): o financeiro
     * devolveu na análise de crédito, ou o almoxarifado na expedição. A marca lida vira _Lido = S,
     * como o Hardness fazia ao abrir o pedido.
     */
    public static function devolvidos(Conexao $banco, bool $primeira = false): int
    {
        $linhas = $banco->consultar(
            "SELECT T005_Id AS id, T005_C004_Id AS empresa, 'N' AS marca,"
            . ' ' . self::VENDEDOR . ' AS vendedor, ' . self::CLIENTE . ' AS cliente, 0 AS agiu'
            . ' FROM T005'
            . ' LEFT JOIN D024 ON D024_Id = T005_D024_Id'
            . " WHERE T005_Flag_Reenviado_Almoxarifado = 'S' AND T005_Flag_Reenviado_Almoxarifado_Lido = 'N'"
            . " AND IFNULL(T005_Flag_Status, '') IN ('', '0', '14', '15')"
            . ' AND T005_Data_Emissao >= CURRENT_DATE() - INTERVAL 30 DAY'
            . ' ORDER BY T005_Id LIMIT ' . self::LIMITE
        );
        $gerou = 0;
        foreach (is_array($linhas) ? $linhas : array() as $linha) {
            $id = (string) $linha['id'];
            $gerou += self::entregar($banco, $linha, array(
                'tipo' => Tipos::PEDIDO_DEVOLVIDO,
                'titulo' => 'Pedido ' . $id . ' voltou para você',
                'detalhe' => self::juntar(array((string) $linha['cliente'], 'devolvido pelo financeiro ou almoxarifado', 'veja o histórico do pedido')),
                'documento' => 'pedido',
                'numero' => $id,
                'acoes' => array(self::abrir('Abrir pedido', 'PED ' . $id)),
            ), $primeira, "UPDATE T005 SET T005_Flag_Reenviado_Almoxarifado_Lido = 'S' WHERE T005_Id = ? AND T005_Flag_Reenviado_Almoxarifado_Lido = ?");
        }
        return $gerou;
    }

    private const VENDEDOR = 'COALESCE(NULLIF(T005_C007_Id_Vendedor_Interno, 0), T005_C007_Id, 0)';
    private const CLIENTE = "COALESCE(NULLIF(D024_Nome_Fantasia, ''), D024_Nome_Empresa, '')";
    private const QUEM = "COALESCE(NULLIF(C007_Nome, ''), C007_Login, '')";

    /**
     * A notificação e a marca apagada, juntas. Sem vendedor, ou quando foi ele quem agiu, só a marca.
     *
     * @param array<string, mixed> $linha
     * @param array<string, mixed> $aviso
     */
    private static function entregar(Conexao $banco, array $linha, array $aviso, bool $primeira, string $apagar): int
    {
        $vendedor = (int) ($linha['vendedor'] ?? 0);
        $avisar = $vendedor > 0 && $vendedor !== (int) ($linha['agiu'] ?? 0);
        $banco->iniciar();
        if ($avisar && !Caixa::enviar($banco, $aviso + array(
            'empresa' => (int) ($linha['empresa'] ?? 0),
            'usuario' => $vendedor,
            'lida' => $primeira,
        ))) {
            $banco->desfazer();
            return 0;
        }
        if ($banco->executar($apagar, array((string) $linha['id'], (string) $linha['marca'])) === false) {
            error_log('[fx notificacoes] não apagou a marca: ' . $banco->erro());
            $banco->desfazer();
            return 0;
        }
        $banco->confirmar();
        return $avisar ? 1 : 0;
    }

    /** @return array<string, mixed> */
    public static function abrir(string $rotulo, string $ir): array
    {
        return array('rotulo' => $rotulo, 'tipo' => 'abrir', 'ir' => $ir);
    }

    /** @param list<string> $partes */
    public static function juntar(array $partes): string
    {
        return implode(' · ', array_values(array_filter(array_map('trim', $partes), static fn (string $parte): bool => $parte !== '')));
    }

    public static function reais(mixed $valor): string
    {
        $numero = (float) $valor;
        return $numero > 0 ? 'R$ ' . number_format($numero, 2, ',', '.') : '';
    }

    private static function por(string $verbo, mixed $quem): string
    {
        $quem = trim((string) $quem);
        return $quem === '' ? '' : $verbo . ' ' . $quem;
    }

    private static function motivo(mixed $motivo): string
    {
        $texto = trim(strip_tags(html_entity_decode((string) $motivo, ENT_QUOTES, 'UTF-8')));
        return $texto === '' ? '' : '“' . $texto . '”';
    }
}
