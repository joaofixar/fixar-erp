<?php

namespace Fx\Prog\Fin\Creditostroca;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Prog\Fin\Receber\Baixa;
use Fx\Prog\Fin\Receber\Titulos;

/**
 * O Abater saldo de crédito troca (FIN001::abaterSaldoCreditoTrocaEmTitulo): o crédito do
 * cliente baixa um título a receber em aberto dele, no menor valor entre o saldo de crédito e o
 * saldo do título. O consumo do crédito é um título auxiliar no portador de abatimento (flag 4),
 * baixado junto. As duas baixas são a nativa do Contas a Receber (Baixa::lancar, ADR 0039), numa
 * transação só, com a totalização do cliente antes e depois.
 *
 * A baixa nativa também põe a conta no título, abre o lote T045 e limpa a T103, como no Receber;
 * agência e conta do T019 vêm do título.
 *
 * Diferença do legado, decidida com o usuário em 18/12/2026: o título com boleto ativo é recusado. O legado cancelava o boleto e
 * lançava o valor como desconto, que é outra baixa; aqui cancela-se o boleto antes, em Boletos.
 */
final class Abatimento
{
    public const COMANDO = 'abaterCreditoTroca';

    /** O boleto ativo do título: o do título ou um T117 vinculado a ele, não cancelado. */
    private const BOLETO = "GREATEST(IFNULL(T002_T117_Id, 0), IFNULL((SELECT T117_Id FROM T117 WHERE T117_T002_Id = T002.T002_Id AND IFNULL(T117_Flag_Cancelado, 'N') != 'S' LIMIT 1), 0))";

    private const PORTADOR = 'A empresa precisa de exatamente um portador ativo de abatimento de crédito troca, com baixa automática em zero dias e conta bancária ativa.';
    private const CLIENTE = 'O cliente não existe, não está ativo ou não pertence à empresa atual.';
    private const SEM_CREDITO = 'O cliente não tem saldo positivo de crédito troca.';
    private const FALHA = 'Não foi possível gravar o abatimento. Nada foi alterado.';
    private const CONFERENCIA = 'O saldo não ficou como o esperado depois do abatimento. Nada foi alterado.';

    /** Os títulos a receber em aberto do cliente que podem ser abatidos (fin001GridAbaterSaldoCreditoTroca). */
    public static function titulos(Contexto $contexto, string $cliente): array
    {
        $linhas = $contexto->banco?->consultar(
            "SELECT T002_Id, T002_Numero_Duplicata, T002_Numero_Documento, T002_Data_Emissao, T002_Data_Vencimento, D027_Portador,"
            . ' IF(' . self::BOLETO . " > 0, 'Boleto', 'Título') AS Tipo, T002_Valor_Total, T002_Valor_Recebido, T002_Valor_Saldo"
            . ' FROM T002 LEFT JOIN D027 ON D027_Id = T002_D027_Id'
            . ' WHERE T002_D024_Id = ? AND T002_C004_Id = ?'
            . " AND (T002_Data_Recebimento = '0000-00-00' OR T002_Data_Recebimento IS NULL) AND T002_Flag_Cancelada != 'S'"
            . ' AND (T002_T002_Id_Agrupado <= 0 OR T002_T002_Id_Agrupado IS NULL) AND IFNULL(T002_Valor_Saldo, 0) > 0'
            // shortcut: só os 200 primeiros títulos, sem aviso; paginar se algum cliente passar disso.
            . ' AND IFNULL(T002_T035_Id, 0) <= 0 ORDER BY T002_Data_Vencimento, T002_Id LIMIT 200',
            array($cliente, $contexto->empresa),
        );
        $data = static fn (mixed $valor): string => Titulos::data(trim((string) $valor));
        return array_map(static fn (array $t): array => array(
            'id' => (string) $t['T002_Id'],
            'duplicata' => trim((string) ($t['T002_Numero_Duplicata'] ?? '')),
            'documento' => trim((string) ($t['T002_Numero_Documento'] ?? '')),
            'emissao' => $data($t['T002_Data_Emissao'] ?? ''),
            'vencimento' => $data($t['T002_Data_Vencimento'] ?? ''),
            'portador' => trim((string) ($t['D027_Portador'] ?? '')),
            'tipo' => (string) ($t['Tipo'] ?? ''),
            'total' => Titulos::valor($t['T002_Valor_Total'] ?? 0),
            'recebido' => Titulos::valor($t['T002_Valor_Recebido'] ?? 0),
            'saldo' => Titulos::valor($t['T002_Valor_Saldo'] ?? 0),
        ), is_array($linhas) ? $linhas : array());
    }

    /** @param list<array<string, string>> $titulos os de titulos() */
    public static function comando(array $titulos): array
    {
        // O título com boleto aparece na janela, mas não se escolhe: o Abater o recusa.
        $opcoes = array();
        foreach ($titulos as $t) {
            if ($t['tipo'] !== 'Boleto') {
                $opcoes[$t['id']] = ($t['duplicata'] !== '' ? $t['duplicata'] : $t['id']) . ' · venc. ' . $t['vencimento'] . ' · saldo ' . $t['saldo'];
            }
        }
        return array(
            'nome' => self::COMANDO,
            'rotulo' => 'Abater saldo',
            'permissao' => Creditos::PERMISSAO,
            'descricao' => 'Usa o saldo de crédito troca para baixar um título a receber em aberto do cliente, até o saldo do título.',
            'campos' => array(
                array('id' => 'titulo', 'rotulo' => 'Título', 'tipo' => 'escolha', 'obrigatorio' => true, 'opcoes' => $opcoes),
            ),
        );
    }

    public static function abater(Contexto $contexto, array $dados): array
    {
        $cliente = trim((string) ($dados['chave'] ?? ''));
        $id = trim((string) ($dados['titulo'] ?? ''));
        $db = $contexto->banco;
        if (!ctype_digit($cliente) || $db === null) {
            return self::recusa(self::CLIENTE);
        }
        if (!ctype_digit($id)) {
            return array('ok' => false, 'erros' => array('titulo' => 'Escolha o título.'));
        }
        // ADR 0039: com a baixa personalizada a baixa nativa não vale.
        if ($contexto->configuracao('baixaTitulos') === 'S') {
            return self::recusa(Baixa::PERSONALIZADA);
        }
        $portadores = $db->consultar(
            'SELECT D027_Id, D027_D007_Id FROM D027 LEFT JOIN D007 ON D007_Id = D027_D007_Id'
            . " WHERE D027_Flag_Credito_Antecipado = '4' AND D027_Flag_Ativo = 'S' AND D027_Flag_Baixa_Automatica = 'S'"
            . " AND IFNULL(D027_Baixa_Automatica_Dias, 0) = 0 AND IFNULL(D027_D007_Id, 0) > 0 AND D007_Flag_Ativo = 'S'"
            . ' AND D007_C004_Id = ' . $contexto->empresa
        );
        if (!is_array($portadores) || count($portadores) !== 1) {
            return self::recusa(self::PORTADOR);
        }
        $portador = (string) $portadores[0]['D027_Id'];
        $conta = (string) $portadores[0]['D027_D007_Id'];
        if (!$db->iniciar()) {
            return self::recusa(self::FALHA);
        }
        $linhas = $db->consultar(
            'SELECT D024_Id, D024_Nome_Empresa FROM D024 WHERE D024_Id = ' . $cliente . ' AND ' . implode(' AND ', Creditos::condicoes($contexto)) . ' FOR UPDATE'
        );
        if (!is_array($linhas) || !isset($linhas[0])) {
            return self::desfazer($db, self::CLIENTE);
        }
        $nome = trim((string) $linhas[0]['D024_Nome_Empresa']);
        $credito = self::credito($db, $cliente);
        if ($credito === null) {
            return self::desfazer($db, self::FALHA);
        }
        if ($credito < 0.01) {
            return self::desfazer($db, self::SEM_CREDITO);
        }
        $linhas = $db->consultar(
            'SELECT T002_Id, T002_D024_Id, T002_C004_Id, T002_Data_Recebimento, T002_Flag_Cancelada, T002_T002_Id_Agrupado, T002_Valor_Saldo, T002_T035_Id, T002_Numero_Duplicata,'
            . ' ' . self::BOLETO . ' AS Boleto'
            . ' FROM T002 WHERE T002_Id = ? FOR UPDATE',
            array($id),
        );
        $titulo = is_array($linhas) && isset($linhas[0]) ? $linhas[0] : null;
        $motivo = self::motivo($contexto, $titulo, $cliente);
        if ($motivo !== null) {
            return self::desfazer($db, $motivo);
        }
        $saldo = round((float) $titulo['T002_Valor_Saldo'], 2);
        $valor = min($credito, $saldo);
        if (($dados['confirmado'] ?? '') !== 'S') {
            $db->desfazer();
            return array('ok' => false, 'confirmar' => 'Abater ' . Titulos::valor($valor) . ' do crédito troca (saldo ' . Titulos::valor($credito) . ') no título ' . self::nome($titulo) . '?');
        }
        $texto = number_format($valor, 2, '.', '');
        $auxiliar = 'ABCT-' . date('YmdHis') . '-' . $cliente . '-' . $id;
        $observacao = Baixa::cabido('ABATIMENTO DE CRÉDITO TROCA NO TÍTULO ' . $id . ' - DUPLICATA ' . self::nome($titulo) . ' | USUÁRIO: ' . $contexto->usuario, 255);
        $novo = $db->executar(
            'INSERT INTO T002 (T002_D024_Id, T002_C004_Id, T002_D027_Id, T002_Nome_Cliente, T002_Numero_Duplicata, T002_Numero_Documento,'
            . ' T002_Data_Emissao, T002_Data_Vencimento, T002_Data_Vencimento_Original, T002_Data_Recebimento, T002_Valor_Duplicata, T002_Valor_Saldo,'
            . ' T002_Valor_Recebido, T002_Valor_Juros, T002_Valor_Desconto, T002_Valor_Total, T002_Valor_Original, T002_Data_Lancamento,'
            . ' T002_Hora_Lancamento, T002_Numero_Parcela, T002_Total_Parcelas, T002_Flag_Status, T002_Observacao, T002_Observacao_2)'
            . " VALUES (?, ?, ?, ?, ?, ?, CURRENT_DATE(), CURRENT_DATE(), CURRENT_DATE(), '0000-00-00', ?, ?, 0, 0, 0, ?, ?, CURRENT_DATE(), CURRENT_TIME(), 1, 1, '1', ?, ?)",
            array($cliente, $contexto->empresa, $portador, Baixa::cabido($nome, 100), $auxiliar, $auxiliar, $texto, $texto, $texto, $texto, $observacao, Baixa::cabido($observacao, 40)),
        );
        if ($novo === false || !ctype_digit((string) $novo) || (int) $novo <= 0) {
            return self::desfazer($db, self::FALHA);
        }
        // O título e o auxiliar, na conta do portador de abatimento. O portador do título fica o
        // dele (sem a C031 atualizaPortadorPagamentoTitulo): com o de abatimento ele contaria
        // como crédito utilizado, junto do auxiliar.
        $hoje = date('Y-m-d');
        $falha = Baixa::lancar($contexto, $db, array(
            $id => array('valor' => $valor, 'portador' => $portador),
            (string) $novo => array('valor' => $valor, 'portador' => $portador),
        ), $conta, $hoje, $hoje, false);
        if ($falha !== null) {
            return $falha;
        }
        // Como o legado: o título cai no valor abatido, o auxiliar fica baixado e o crédito cai junto.
        $restante = self::credito($db, $cliente);
        $finais = array();
        foreach ($db->consultar('SELECT T002_Id, T002_Valor_Saldo AS Saldo_Final FROM T002 WHERE T002_Id IN (?, ?)', array($id, (string) $novo)) ?: array() as $linha) {
            $finais[(string) $linha['T002_Id']] = (float) $linha['Saldo_Final'];
        }
        if ($restante === null || abs($restante - ($credito - $valor)) >= 0.01
            || abs(($finais[$id] ?? -1) - ($saldo - $valor)) >= 0.01 || abs($finais[(string) $novo] ?? -1) >= 0.01) {
            return self::desfazer($db, self::CONFERENCIA);
        }
        if (!$db->confirmar()) {
            return self::desfazer($db, self::FALHA);
        }
        return array('ok' => true, 'chave' => $cliente, 'mensagem' => 'Abatidos ' . Titulos::valor($valor) . ' no título ' . self::nome($titulo) . '. Crédito troca restante: ' . Titulos::valor($restante) . '.');
    }

    /** O motivo de o título não poder ser abatido, ou null. */
    private static function motivo(Contexto $contexto, ?array $titulo, string $cliente): ?string
    {
        return match (true) {
            $titulo === null => 'Título não encontrado.',
            (string) $titulo['T002_D024_Id'] !== $cliente => 'O título é de outro cliente.',
            (string) $titulo['T002_C004_Id'] !== (string) $contexto->empresa => 'O título é de outra empresa.',
            ($titulo['T002_Flag_Cancelada'] ?? '') === 'S' => 'O título está cancelado.',
            (int) ($titulo['T002_T002_Id_Agrupado'] ?? 0) > 0 => 'O título está agrupado.',
            !in_array((string) ($titulo['T002_Data_Recebimento'] ?? ''), array('', '0000-00-00'), true) => 'O título já foi recebido.',
            (int) ($titulo['T002_T035_Id'] ?? 0) > 0 => 'O título é boleto com remessa bancária.',
            (int) ($titulo['Boleto'] ?? 0) > 0 => 'O título tem boleto ativo; cancele o boleto em Boletos antes de abater.',
            round((float) ($titulo['T002_Valor_Saldo'] ?? 0), 2) < 0.01 => 'O título não tem saldo em aberto.',
            default => null,
        };
    }

    /** Totaliza o cliente e lê o saldo de crédito troca gravado; null se o banco recusar. */
    private static function credito(Conexao $db, string $cliente): ?float
    {
        if ($db->executar('CALL D024_Gravar_Totalizacao(?)', array($cliente)) === false) {
            return null;
        }
        $linhas = $db->consultar('SELECT D024_Valor_Credito_Troca FROM D024 WHERE D024_Id = ?', array($cliente));
        return is_array($linhas) && isset($linhas[0]) ? round((float) $linhas[0]['D024_Valor_Credito_Troca'], 2) : null;
    }

    private static function nome(array $titulo): string
    {
        $duplicata = trim((string) ($titulo['T002_Numero_Duplicata'] ?? ''));
        return $duplicata !== '' ? $duplicata : (string) $titulo['T002_Id'];
    }

    private static function recusa(string $motivo): array
    {
        return array('ok' => false, 'geral' => $motivo);
    }

    private static function desfazer(Conexao $db, string $motivo): array
    {
        $db->desfazer();
        return self::recusa($motivo);
    }
}
