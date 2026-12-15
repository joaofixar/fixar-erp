<?php

namespace Fx\Prog\Fin\Pagar;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Prog\Fin\Receber\Baixa as Receber;

/**
 * Baixa, estorno e exclusão do título a pagar, portados do FIN002 (bibliotecas/classes/FIN002.php).
 *
 * Baixar (FIN002::baixar, linha 291): numa transação, o lote T045, os juros e o desconto em T033
 * (insereAcrescimoDesconto, 3269), o débito em T019 (valor negativo, "DUPLI . No. ...") na data
 * da baixa e a rotina T015_Baixar_Titulo, que só põe a data de pagamento com o saldo zerado. O
 * legado recusa o título sem portador (D031).
 * Estornar (FIN002::estornar, linha 198): lança o pago inteiro de volta, positivo, no banco do
 * título, com o motivo, e reabre. Com a C031 HabilitarDataAtualEstornoPagar a data é hoje.
 * Excluir (FIN002::excluir, linha 13, C029 111): só o título sem lançamento e que não veio de nota;
 * marca cancelado e devolve à vida os títulos que ele agrupou.
 */
final class Pagamento
{
    /** C029 111: excluir títulos e lançamentos (fin002/grid.php:254, configuracoes/T019.php). */
    public const PERMISSAO_EXCLUIR = 111;

    public const NAO_ABERTO = 'O título já foi pago, cancelado ou reparcelado.';

    /** Os bancos/caixas ativos da empresa, ou de todas com contasPagarUnificado (fin002/form.php:1047). */
    public static function bancos(Contexto $contexto): array
    {
        $sql = "SELECT D007_Id, D007_Nome_Banco FROM D007 WHERE IFNULL(D007_Flag_Ativo, 'S') = 'S'";
        if ($contexto->configuracao('contasPagarUnificado') !== 'S') {
            $sql .= ' AND D007_C004_Id = ' . $contexto->empresa;
        }
        $linhas = $contexto->banco?->consultar($sql . ' ORDER BY D007_Nome_Banco');
        $saida = array();
        foreach (is_array($linhas) ? $linhas : array() as $linha) {
            $saida[(string) $linha['D007_Id']] = trim((string) $linha['D007_Nome_Banco']);
        }
        return $saida;
    }

    public static function portadores(Contexto $contexto): array
    {
        $linhas = $contexto->banco?->consultar('SELECT D031_Id, D031_Portador FROM D031 ORDER BY D031_Portador');
        $saida = array();
        foreach (is_array($linhas) ? $linhas : array() as $linha) {
            $saida[(string) $linha['D031_Id']] = trim((string) $linha['D031_Portador']);
        }
        return $saida;
    }

    /**
     * @param array<string, array{valor: float, juros?: float, desconto?: float, portador?: string}> $itens
     */
    public static function baixar(Contexto $contexto, array $itens, string $banco, string $data): array
    {
        $erros = array();
        if ($banco === '' || !isset(self::bancos($contexto)[$banco])) {
            $erros['banco'] = Receber::SEM_BANCO;
        }
        if (!Receber::dataValida($data)) {
            $erros['baixa'] = Receber::DATA;
        }
        if ($erros !== array()) {
            return array('ok' => false, 'erros' => $erros);
        }
        $db = $contexto->banco;
        if ($db === null || $itens === array() || !$db->iniciar()) {
            return array('ok' => false, 'geral' => Receber::FALHA);
        }
        $lote = $db->executar('INSERT INTO T045 (T045_C004_Id, T045_C007_Id, T045_Data) VALUES (?, ?, NOW())', array($contexto->empresa, $contexto->usuario));
        if ($lote === false) {
            return self::desfazer($db, Receber::FALHA);
        }
        foreach ($itens as $id => $item) {
            $id = (string) $id;
            $titulo = self::tituloAberto($contexto, $db, $id);
            if ($titulo === null) {
                return self::desfazer($db, 'Título ' . $id . ': ' . self::NAO_ABERTO);
            }
            $nome = trim((string) $titulo['T015_Numero_Duplicata']) !== '' ? trim((string) $titulo['T015_Numero_Duplicata']) : $id;
            $valor = round((float) $item['valor'], 2);
            $juros = round(max(0.0, (float) ($item['juros'] ?? 0)), 2);
            $desconto = round(max(0.0, (float) ($item['desconto'] ?? 0)), 2);
            if ($valor <= 0) {
                return self::desfazer($db, 'Título ' . $nome . ': ' . Receber::VALOR, array('valor' => Receber::VALOR));
            }
            if ($valor > round((float) $titulo['T015_Valor_Saldo'], 2)) {
                return self::desfazer($db, 'Título ' . $nome . ': ' . Receber::ACIMA_DO_SALDO, array('valor' => Receber::ACIMA_DO_SALDO));
            }
            $portador = trim((string) ($item['portador'] ?? ''));
            if ($portador === '') {
                $portador = (string) ($titulo['T015_D031_Id'] ?? '');
            }
            // FIN002.php:358-365: sem portador não paga.
            if (!ctype_digit($portador) || (int) $portador <= 0) {
                return self::desfazer($db, 'Título ' . $nome . ': ' . Receber::SEM_PORTADOR, array('portador' => Receber::SEM_PORTADOR));
            }
            foreach (array(array($desconto, 'DESCONTO', 'D'), array($juros, 'JUROS', 'C')) as [$quanto, $historico, $flag]) {
                if ($quanto > 0 && $db->executar(
                    'INSERT INTO T033 (T033_Valor, T033_Historico, T033_Flag_Deb_Cred, T033_Data_Lancamento, T033_T015_Id, T033_C004_Id) VALUES (?, ?, ?, NOW(), ?, ?)',
                    array(number_format($quanto, 2, '.', ''), $historico, $flag, $id, $contexto->empresa),
                ) === false) {
                    return self::desfazer($db, Receber::FALHA);
                }
            }
            $passos = array(
                array('CALL T015_Gravar_Totalizacao(?)', array($id)),
                array("UPDATE T015 SET T015_D007_Id = ?, T015_T045_Id = ?, T015_Flag_Baixar_Lote = 'N' WHERE T015_Id = ?", array($banco, $lote, $id)),
                array(
                    'INSERT INTO T019 (T019_T015_Id, T019_D007_Id, T019_D031_Id, T019_C004_Id, T019_D024_Id, T019_D014_Id, T019_Complemento,'
                    . ' T019_Numero_Agencia, T019_Numero_Conta, T019_Numero_Cheque, T019_Data_Lancamento, T019_Referente, T019_Flag_Deb_Crd, T019_Observacao, T019_Valor_Lancamento)'
                    . " VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '0', ?, ?)",
                    array(
                        $id, $banco, $portador, $titulo['T015_C004_Id'], $titulo['T015_D024_Id'], $titulo['T015_D014_Id'],
                        // FIN002.php:440: o complemento do pagamento é a observação do título.
                        Receber::cabido((string) $titulo['T015_Observacao'], 100),
                        (int) $titulo['T015_Numero_Agencia'], Receber::cabido((string) $titulo['T015_Numero_Conta'], 10), (int) $titulo['T015_Numero_Cheque'],
                        $data, Receber::cabido('DUPLI . No. ' . $nome, 100), Receber::cabido((string) $titulo['T015_Observacao_1'], 2000),
                        number_format(-1 * ($valor + $juros - $desconto), 2, '.', ''),
                    ),
                ),
                array('CALL T015_Baixar_Titulo(?, ?)', array($id, $data)),
                array('DELETE FROM T103 WHERE T103_T015_Id = ?', array($id)),
            );
            if (!self::rodar($db, $passos)) {
                return self::desfazer($db, Receber::FALHA);
            }
        }
        if (!$db->confirmar()) {
            return self::desfazer($db, Receber::FALHA);
        }
        $quantos = count($itens);
        return array('ok' => true, 'chave' => (string) array_key_first($itens), 'mensagem' => $quantos === 1 ? 'Título pago.' : $quantos . ' títulos pagos.');
    }

    public static function estornar(Contexto $contexto, string $id, string $motivo, string $data): array
    {
        if (trim($motivo) === '') {
            return array('ok' => false, 'erros' => array('motivo' => Receber::SEM_MOTIVO));
        }
        if ($contexto->configuracao('HabilitarDataAtualEstornoPagar') === 'S') {
            $data = date('Y-m-d');
        }
        if (!Receber::dataValida($data)) {
            return array('ok' => false, 'erros' => array('data' => Receber::DATA));
        }
        $db = $contexto->banco;
        if ($db === null || !ctype_digit($id) || !$db->iniciar()) {
            return array('ok' => false, 'geral' => Receber::FALHA);
        }
        $linhas = $db->consultar(
            'SELECT T015_Id, T015_C004_Id, T015_D007_Id, T015_D024_Id, T015_D014_Id, T015_Nome_Cliente, T015_Numero_Agencia, T015_Numero_Conta,'
            . ' T015_Numero_Cheque, T015_Numero_Duplicata, T015_Valor_Pago FROM T015 WHERE T015_Id = ? AND ' . Titulos::daEmpresa($contexto) . ' FOR UPDATE',
            array($id),
        );
        $titulo = is_array($linhas) ? ($linhas[0] ?? null) : null;
        if ($titulo === null || round((float) $titulo['T015_Valor_Pago'], 2) <= 0) {
            return self::desfazer($db, 'O título não tem pagamento para estornar.');
        }
        $nome = trim((string) $titulo['T015_Numero_Duplicata']);
        $passos = array(
            array(
                'INSERT INTO T019 (T019_T015_Id, T019_D007_Id, T019_C004_Id, T019_D024_Id, T019_D014_Id, T019_Complemento, T019_Numero_Agencia,'
                . ' T019_Numero_Conta, T019_Numero_Cheque, T019_Data_Lancamento, T019_Referente, T019_Valor_Lancamento, T019_Flag_Deb_Crd, T019_Obs_Estorno)'
                . " VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '1', ?)",
                array(
                    $id, $titulo['T015_D007_Id'], $titulo['T015_C004_Id'], $titulo['T015_D024_Id'], $titulo['T015_D014_Id'],
                    Receber::cabido((string) $titulo['T015_Nome_Cliente'], 100), (int) $titulo['T015_Numero_Agencia'],
                    Receber::cabido((string) $titulo['T015_Numero_Conta'], 10), (int) $titulo['T015_Numero_Cheque'], $data,
                    Receber::cabido('ESTORNO DUPLI . No. ' . ($nome !== '' ? $nome : $id), 100),
                    number_format((float) $titulo['T015_Valor_Pago'], 2, '.', ''), Receber::cabido(trim($motivo), 2000),
                ),
            ),
            array("UPDATE T015 SET T015_Data_Pagamento = '0000-00-00' WHERE T015_Id = ?", array($id)),
            // FIN002.php:283 monta o CALL e não roda; aqui as rotinas rodam e o pago fica certo.
            array('CALL T015_Gravar_Totalizacao(?)', array($id)),
            array('CALL T015_Baixar_Titulo(?, ?)', array($id, $data)),
        );
        if (!self::rodar($db, $passos) || !$db->confirmar()) {
            return self::desfazer($db, Receber::FALHA);
        }
        return array('ok' => true, 'chave' => $id, 'mensagem' => 'Pagamento estornado.');
    }

    public static function excluir(Contexto $contexto, string $id): array
    {
        if (!$contexto->pode(self::PERMISSAO_EXCLUIR)) {
            return array('ok' => false, 'geral' => 'Seu perfil não exclui títulos (C029 111).');
        }
        $db = $contexto->banco;
        if ($db === null || !ctype_digit($id) || !$db->iniciar()) {
            return array('ok' => false, 'geral' => Receber::FALHA);
        }
        $linhas = $db->consultar(
            'SELECT T015_Id, T015_Valor_Pago, IFNULL(T015_T013_Id, 0) AS Entrada, IFNULL(T015_T007_Id, 0) AS Nota,'
            . ' (SELECT COUNT(*) FROM T019 WHERE T019_T015_Id = T015_Id) AS Lancamentos'
            . ' FROM T015 WHERE T015_Id = ? AND ' . Titulos::daEmpresa($contexto) . " AND IFNULL(T015_Flag_Cancelada, 'N') <> 'S' FOR UPDATE",
            array($id),
        );
        $titulo = is_array($linhas) ? ($linhas[0] ?? null) : null;
        $recusa = match (true) {
            $titulo === null => 'Título não encontrado ou já excluído.',
            (int) $titulo['Lancamentos'] > 0 => 'Titulo não pode ser excluido pois possui lançamentos bancários.',
            (float) ($titulo['T015_Valor_Pago'] ?? 0) > 0 => 'O título tem valor pago; estorne antes de excluir.',
            (int) $titulo['Entrada'] > 0 => 'Titulo não pode ser excluido pois foi gerado a partir de uma nota fiscal recebida.',
            (int) $titulo['Nota'] > 0 => 'Titulo não pode ser excluido pois foi gerado a partir de uma nota fiscal emitida.',
            default => null,
        };
        if ($recusa !== null) {
            return self::desfazer($db, $recusa);
        }
        $passos = array(
            array("UPDATE T015 SET T015_Flag_Cancelada = 'S', T015_T015_Id_Agrupado = 9999999999 WHERE T015_Id = ?", array($id)),
            array("UPDATE T015 SET T015_T015_Id_Agrupado = NULL, T015_Flag_Cancelada = 'N', T015_Data_Pagamento = '0000-00-00', T015_Flag_Reparcelar = '' WHERE T015_T015_Id_Agrupado = ?", array($id)),
        );
        if (!self::rodar($db, $passos) || !$db->confirmar()) {
            return self::desfazer($db, Receber::FALHA);
        }
        return array('ok' => true, 'chave' => $id, 'mensagem' => 'Título excluído.');
    }

    private static function tituloAberto(Contexto $contexto, Conexao $db, string $id): ?array
    {
        if (!ctype_digit($id)) {
            return null;
        }
        $linhas = $db->consultar(
            'SELECT T015_Id, T015_C004_Id, T015_D024_Id, T015_D014_Id, T015_D031_Id, T015_Observacao, T015_Observacao_1, T015_Numero_Agencia,'
            . ' T015_Numero_Conta, T015_Numero_Cheque, T015_Numero_Duplicata, T015_Valor_Saldo FROM T015'
            . ' WHERE T015_Id = ? AND ' . Titulos::daEmpresa($contexto) . ' AND ' . Titulos::ABERTO
            . " AND IFNULL(T015_Flag_Cancelada, 'N') <> 'S' AND IFNULL(T015_T015_Id_Agrupado, 0) <= 0 FOR UPDATE",
            array($id),
        );
        return is_array($linhas) && isset($linhas[0]) ? $linhas[0] : null;
    }

    /** @param list<array{0: string, 1: array}> $passos */
    private static function rodar(Conexao $db, array $passos): bool
    {
        foreach ($passos as [$sql, $valores]) {
            if ($db->executar($sql, $valores) === false) {
                error_log('[fx financeiro] o banco recusou: ' . $db->erro() . ' | ' . mb_substr(preg_replace('/\s+/', ' ', $sql) ?? $sql, 0, 300));
                return false;
            }
        }
        return true;
    }

    private static function desfazer(Conexao $db, string $mensagem, array $erros = array()): array
    {
        $db->desfazer();
        return $erros !== array() ? array('ok' => false, 'geral' => $mensagem, 'erros' => $erros) : array('ok' => false, 'geral' => $mensagem);
    }
}
