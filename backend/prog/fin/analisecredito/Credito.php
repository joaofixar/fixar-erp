<?php

namespace Fx\Prog\Fin\Analisecredito;

use Fx\Framework\Contexto;
use Fx\Prog\Ven\Crm\Apoio;
use Fx\Prog\Ven\Crm\Separacao;

/**
 * A análise de crédito do pedido (o fin007 do Hardness, aba Análise de Crédito, C029 39): a fila
 * dos pedidos da empresa em Financeiro (T005_Flag_Status 6), para onde o Liberar para Expedição
 * manda o pedido quando o crédito pede análise (VEN002.php faturarPedido).
 *
 * Tudo é nativo, portado de bibliotecas/classes/FIN007.php:
 * - Liberar (validaCampoLiberar, 265). Na primeira liberação o pedido volta a Pendente (0) e o
 *   vendedor libera para expedição de novo; o Faturar do legado então compara valor, desconto,
 *   prazo médio, cliente e portador com os gravados aqui e só pede outra análise se mudaram
 *   (VEN002.php:2686). Na segunda em diante, segue para o statusInicialPedido (na Fixar, 1) e
 *   daí para a Separação, como o Liberar para Expedição da tela nova (Separacao::separar).
 * - Não liberar (naoLiberar, 198): status 9 (Não liberado), com o motivo obrigatório.
 * - Devolver ao vendedor (validaCampoRetornarAlmx, 103): volta a Pendente.
 * - Aguardar (updateCheckboxAguardar, 165): marca ou desmarca o pedido como aguardando.
 *
 * Ficam de fora, por não serem usados na Fixar: o pedido de transporte entre empresas
 * (VEN002::gerarPedidoTransporte, item com estoque de outra empresa: recusa), a integração WMS e
 * o pedido duplicado na matriz (faturamentoMultiEmpresa). A Análise de Crédito
 * (Nota) virou a aba Notas (Notas); a aba Clientes do fin007 virou fin/limites.
 */
final class Credito
{
    public const PERMISSAO = 39;

    public const LIBERAR = 'liberarMarcados';
    public const NAO_LIBERAR = 'naoLiberarMarcados';
    public const DEVOLVER = 'devolverMarcados';
    public const AGUARDAR = 'aguardarMarcados';

    public const MOTIVO = 'Preencha o campo Motivo.';
    public const FORA_DA_FILA = 'já foi analisado por outro usuário. Atualize a tela.';
    public const PRE_CADASTRO = 'O cadastro do cliente está incompleto (pré-cadastro). Complete o cadastro antes de liberar.';
    public const OUTRA_EMPRESA = 'tem item com estoque de outra empresa. O pedido de transporte entre empresas ainda não migrou.';
    /** T005_Motivo_Nao_Liberado é tinytext: data, hora e motivo cabem em 255. */
    public const MOTIVO_MAXIMO = 230;

    /** Na primeira liberação o pedido volta ao vendedor; o histórico diz o que falta. */
    public const LIBEROU = 'Liberou crédito. Falta o vendedor liberar para expedição';
    /** O destino de cada status da segunda liberação em diante (FIN007.php:303-314). */
    public const LIBEROU_PARA = array(
        '1' => 'Liberou crédito. Enviado para separação',
        '2' => 'Liberou crédito. Enviado para separação',
        '10' => 'Liberou crédito. Enviado para conferência',
        '3' => 'Liberou crédito. Enviado para emissão de NF',
        '21' => 'Liberou crédito. Enviado para aguardando peças',
    );
    public const DEVOLVEU = 'Devolveu ao vendedor na análise de crédito';

    /** O pedido da empresa que está na fila. */
    public static function naFila(Contexto $contexto): string
    {
        return 'T005_C004_Id = ' . (int) $contexto->empresa . " AND T005_Flag_Status = '6'";
    }

    public static function pertence(Contexto $contexto, string $id): bool
    {
        if (!ctype_digit($id) || $contexto->banco === null || $contexto->empresa <= 0) {
            return false;
        }
        $linhas = $contexto->banco->consultar('SELECT T005_Id FROM T005 WHERE T005_Id = ' . $id . ' AND ' . self::naFila($contexto));
        return is_array($linhas) && isset($linhas[0]);
    }

    public static function comandosDaLista(): array
    {
        return array(
            array('nome' => self::LIBERAR, 'rotulo' => 'Liberar', 'onde' => 'selecao', 'permissao' => self::PERMISSAO),
            array(
                'nome' => self::NAO_LIBERAR,
                'rotulo' => 'Não liberar',
                'onde' => 'selecao',
                'perigo' => true,
                'permissao' => self::PERMISSAO,
                'descricao' => 'O pedido fica como Não liberado e o motivo vai para o histórico.',
                'campos' => array(
                    array('id' => 'motivo', 'rotulo' => 'Motivo', 'tipo' => 'area', 'valor' => '', 'obrigatorio' => true, 'maximo' => self::MOTIVO_MAXIMO),
                ),
            ),
            array('nome' => self::DEVOLVER, 'rotulo' => 'Devolver ao vendedor', 'onde' => 'selecao', 'permissao' => self::PERMISSAO),
            array('nome' => self::AGUARDAR, 'rotulo' => 'Aguardar', 'onde' => 'selecao', 'permissao' => self::PERMISSAO),
        );
    }

    public static function executar(string $nome, Contexto $contexto, array $dados): ?array
    {
        if (!in_array($nome, array(self::LIBERAR, self::NAO_LIBERAR, self::DEVOLVER, self::AGUARDAR), true)) {
            return null;
        }
        if ($contexto->banco === null || $contexto->empresa <= 0 || $contexto->usuario <= 0) {
            return Apoio::geral(Apoio::FALHA);
        }
        $chaves = array();
        foreach (is_array($dados['chaves'] ?? null) ? $dados['chaves'] : array() as $chave) {
            $chave = Apoio::id($chave);
            if ($chave === '') {
                return Apoio::geral(Apoio::NAO_ACHADO);
            }
            $chaves[] = $chave;
        }
        if ($chaves === array()) {
            return Apoio::geral(Apoio::NAO_ACHADO);
        }
        $motivo = trim((string) ($dados['motivo'] ?? ''));
        if ($nome === self::NAO_LIBERAR && $motivo === '') {
            return Apoio::erros(array('motivo' => self::MOTIVO));
        }

        // O Servico\Json já conferiu a fila; aqui de novo, porque outro analista pode ter decidido
        // entre a lista e o clique (FIN007.php:292).
        $pedidos = array();
        foreach ($chaves as $chave) {
            $pedido = self::pedido($contexto, $chave);
            if ($pedido === null) {
                return Apoio::geral('Pedido ' . $chave . ' ' . self::FORA_DA_FILA);
            }
            $pedidos[$chave] = $pedido;
        }

        $passos = array();
        $separar = array();
        foreach ($pedidos as $chave => $pedido) {
            if ($nome === self::LIBERAR) {
                $liberacao = self::liberacao($contexto, (string) $chave, $pedido);
                if (is_string($liberacao)) {
                    return Apoio::geral($liberacao);
                }
                [$sql, $status] = $liberacao;
                $passos = array_merge($passos, $sql);
                if ($status === '1') {
                    $separar[] = (string) $chave;
                }
            } elseif ($nome === self::NAO_LIBERAR) {
                $passos = array_merge($passos, self::naoLiberacao($contexto, (string) $chave, $pedido, $motivo));
            } elseif ($nome === self::DEVOLVER) {
                $passos = array_merge($passos, self::devolucao($contexto, (string) $chave));
            } else {
                // FIN007.php:165: 1 = aguardando; 2 = não.
                $passos[] = "UPDATE T005 SET T005_Flag_Aguardar_Liberacao = IF(T005_Flag_Aguardar_Liberacao = 1, 2, 1)"
                    . ' WHERE T005_Id = ' . $chave . ' AND ' . self::naFila($contexto);
            }
        }
        $gravou = Apoio::gravar($contexto->banco, $passos);
        if ($gravou[1] === null) {
            return Apoio::geral(Apoio::FALHA);
        }
        // O que a impressão fazia (reserva e conferência do estoque) leva o pedido à Separação. Se
        // não der, ele fica em Imprimir, que a Expedição nova mostra na aba Separação.
        foreach ($separar as $chave) {
            Separacao::separar($contexto, array('chave' => $chave));
        }
        return Apoio::ok($chaves[0]);
    }

    /** O pedido na fila, com o que a liberação confere; null se saiu da fila. */
    private static function pedido(Contexto $contexto, string $id): ?array
    {
        $linhas = $contexto->banco?->consultar(
            'SELECT T005_Id, T005_Flag_Primeira_Liberacao_Credito, D024_Flag_Pre_Cadastro, T005_D024_Id,'
            . ' T005_Valor_Total_Produtos, T005_Flag_Separacao, T005_D027_Id, T005_Valor_Desconto_Manual'
            . ' FROM T005 LEFT JOIN D024 ON D024_Id = T005_D024_Id'
            . ' WHERE T005_Id = ' . $id . ' AND ' . self::naFila($contexto)
        );
        return is_array($linhas) && isset($linhas[0]) ? $linhas[0] : null;
    }

    /**
     * FIN007::validaCampoLiberar. Os valores liberados são os que o Faturar compara depois
     * (VEN002.php:2662-2687), calculados aqui antes do UPDATE: o desconto pela mesma conta do
     * VEN002::calculaPercentualDescontoPedido (4569) e o prazo médio pela média dos prazos.
     *
     * @return string|array{0: list<string>, 1: string} a recusa, ou os SQL e o status novo
     */
    private static function liberacao(Contexto $contexto, string $id, array $pedido): string|array
    {
        if (($pedido['D024_Flag_Pre_Cadastro'] ?? '') === 'S') {
            return self::PRE_CADASTRO;
        }
        $banco = $contexto->banco;
        $primeira = (int) ($pedido['T005_Flag_Primeira_Liberacao_Credito'] ?? 0);
        if ($primeira > 0) {
            $outra = $banco->consultar(
                'SELECT T006_Id FROM T006 WHERE T006_T005_Id = ' . $id
                . ' AND IFNULL(T006_C004_Id_Estoque, 0) > 0 AND T006_C004_Id_Estoque <> ' . (int) $contexto->empresa . ' LIMIT 1'
            );
            if ($outra === false) {
                return Apoio::FALHA;
            }
            if (isset($outra[0])) {
                return 'Pedido ' . $id . ' ' . self::OUTRA_EMPRESA;
            }
            $status = $contexto->configuracao('statusInicialPedido');
            $status = isset(self::LIBEROU_PARA[$status]) ? $status : '1';
            $frase = self::LIBEROU_PARA[$status];
            if ($contexto->configuracao('modeloExpedicao') === '2') {
                $status = ($pedido['T005_Flag_Separacao'] ?? '') === 'S' ? '21' : '3';
                $frase = self::LIBEROU_PARA[$status];
            }
        } else {
            $status = '0';
            $frase = self::LIBEROU;
        }

        $bruto = $contexto->configuracao('precopadraoVendaProduto') === 'bruto';
        $original = $bruto ? 'T006_Valor_Preco_Original_Bruto' : 'T006_Valor_Preco_Original';
        $tabela = $bruto ? 'T006_Valor_Preco_Bruto' : 'T006_Valor_Preco_Sem_Desconto_Unitario';
        $somas = $banco->consultar(
            'SELECT SUM(' . $original . ' * T006_Quantidade) AS Total_Pedido, SUM(' . $tabela . ' * T006_Quantidade) AS Total_Tabela,'
            . ' (SELECT AVG(T090_Prazos_Dias) FROM T090 WHERE T090_T005_Id = ' . $id . ') AS Prazo_Medio'
            . ' FROM T006 WHERE T006_T005_Id = ' . $id
        );
        if (!is_array($somas)) {
            return Apoio::FALHA;
        }
        $totalPedido = (float) ($somas[0]['Total_Pedido'] ?? 0);
        $totalTabela = (float) ($somas[0]['Total_Tabela'] ?? 0) - (float) ($pedido['T005_Valor_Desconto_Manual'] ?? 0);
        $desconto = $totalPedido > 0 ? (1 - $totalTabela / $totalPedido) * 100 : 0.0;
        $prazo = (float) ($somas[0]['Prazo_Medio'] ?? 0);
        $portador = (int) ($pedido['T005_D027_Id'] ?? 0);
        $cliente = (int) ($pedido['T005_D024_Id'] ?? 0);
        $usuario = (int) $contexto->usuario;

        return array(array(
            'UPDATE T005 LEFT JOIN T005A ON T005A_T005_Id = T005_Id SET'
                . " T005_Flag_Status = '" . $status . "', T005_Nome_Status = T005_Status_Pedido('" . $status . "', 1),"
                . ' T005_Liberacao_Credito_Id = ' . $usuario . ','
                . " T005_Flag_Separacao_Liberar = 'N', T005_Flag_Notificacao_Financeiro = 'S', T005_Flag_Primeira_Liberacao_Credito = '2',"
                . ' T005_Liberou_Credito_Valor_Total = ' . number_format((float) ($pedido['T005_Valor_Total_Produtos'] ?? 0), 2, '.', '') . ','
                . ' T005_Liberou_Credito_Desconto = ' . number_format($desconto, 2, '.', '') . ','
                . ' T005_Liberou_Credito_Prazo_Medio = ' . number_format($prazo, 4, '.', '') . ','
                . ' T005_Liberou_D024_Id = ' . ($cliente > 0 ? $cliente : 'NULL') . ','
                . ' T005A_Liberou_Credito_Portador = ' . ($portador > 0 ? $portador : 'NULL') . ','
                . ' T005_Data_Hora_Almoxarifado = NOW()'
                . ' WHERE T005_Id = ' . $id . ' AND ' . self::naFila($contexto),
            self::historico($id, $usuario, $frase),
        ), $status);
    }

    /**
     * FIN007::naoLiberar, com os valores que o modo estrito aceita (o legado grava '' em coluna
     * numérica). O motivo vai também para o histórico, que o legado deixava só na T005.
     *
     * @return list<string>
     */
    private static function naoLiberacao(Contexto $contexto, string $id, array $pedido, string $motivo): array
    {
        $usuario = (int) $contexto->usuario;
        $primeira = (int) ($pedido['T005_Flag_Primeira_Liberacao_Credito'] ?? 0) === 0;
        $frase = ($primeira ? 'Crédito não liberado na primeira análise' : 'Crédito não liberado') . '. Motivo: ' . $motivo;
        return array(
            "UPDATE T005 SET T005_Flag_Status = '9', T005_Nome_Status = T005_Status_Pedido('9', 1),"
                . ' T005_Liberacao_Credito_Id = ' . $usuario . ', T005_Flag_Travar_Pedido = 2,'
                . " T005_Flag_Separacao = 'N', T005_Motivo_Nao_Liberado = " . Apoio::textoCabido(date('d/m/Y H:i:s') . ' ' . $motivo, 250) . ','
                . " T005_Flag_Aguardar_Liberacao = 0, T005_Flag_Notificacao_Financeiro = 'N', T005_Flag_Primeira_Liberacao_Credito = '1',"
                . ' T005_Liberou_Credito_Valor_Total = NULL, T005_Liberou_Credito_Desconto = NULL,'
                . ' T005_Liberou_Credito_Prazo_Medio = NULL, T005_Liberou_D024_Id = NULL'
                . ' WHERE T005_Id = ' . $id . ' AND ' . self::naFila($contexto),
            'INSERT INTO T178 (T178_T005_Id, T178_C007_Id, T178_Data, T178_Descricao, T178_Observacao) VALUES ('
                . $id . ', ' . $usuario . ', CURRENT_TIMESTAMP(), ' . Apoio::textoCabido($frase, 1000) . ", '')",
        );
    }

    /**
     * FIN007::validaCampoRetornarAlmx: o pedido volta a Pendente para o vendedor. As recusas do
     * legado (status 4, 8 e 9) não alcançam um pedido que está na fila (6).
     *
     * @return list<string>
     */
    private static function devolucao(Contexto $contexto, string $id): array
    {
        return array(
            "UPDATE T005 SET T005_Flag_Almoxarifado = 'N', T005_Flag_Travar_Pedido = 2,"
                . " T005_Flag_Status = '0', T005_Nome_Status = T005_Status_Pedido('0', 1),"
                . " T005_Flag_Reenviado_Almoxarifado = 'S', T005_Flag_Reenviado_Almoxarifado_Lido = 'N',"
                . " T005_Flag_Separacao = 'N', T005_Flag_Separacao_Liberar = 'N'"
                . ' WHERE T005_Id = ' . $id . ' AND ' . self::naFila($contexto),
            self::historico($id, (int) $contexto->usuario, self::DEVOLVEU),
        );
    }

    private static function historico(string $id, int $usuario, string $frase): string
    {
        return 'INSERT INTO T178 (T178_T005_Id, T178_C007_Id, T178_Data, T178_Descricao, T178_Observacao) VALUES ('
            . $id . ', ' . $usuario . ', CURRENT_TIMESTAMP(), ' . Apoio::texto($frase) . ", '')";
    }
}
