<?php

namespace Fx\Prog\Fin\Receber;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;

/**
 * Baixa e estorno do título a receber, portados do FIN001 (bibliotecas/classes/FIN001.php).
 *
 * Baixar (FIN001::baixar, linha 28): numa transação, um lote T045, e por título os juros e o
 * desconto em T020 (insereAcrecimoDesconto, 6214), o crédito em T019 ("DUPLI . No. ...") na data
 * do recebimento e as rotinas da base T002_Gravar_Totalizacao e T002_Baixar_Titulo, que só põem a
 * data de recebimento quando o saldo zera: baixa parcial é o mesmo caminho. O legado passa por uma
 * tabela de trabalho (T103) para a pessoa editar valor e portador; aqui eles chegam no pedido, e
 * a T103 que tiver sobrado do legado para o título é apagada, como ele faz ao terminar.
 *
 * Estornar (FIN001::estornar, linha 880): recusa o título baixado em mais de um banco/caixa e
 * lança em T019 o recebido inteiro, negativo, com o motivo; o título volta a aberto.
 */
final class Baixa
{
    /** C029 267 (form.php:1076-1078): baixa só hoje e só no banco/caixa do usuário. */
    public const PERMISSAO_BANCO_DO_USUARIO = 267;

    /** C029 190 (configuracoes/T002.php, restricaoTravar): alterar o título. */
    public const PERMISSAO_ALTERAR = 190;

    public const COM_LANCAMENTO = 'O título tem lançamento em banco/caixa; estorne antes de cancelar.';
    public const PERSONALIZADA = 'Esta empresa usa a baixa personalizada (C031 baixaTitulos). Baixe pelo Contas a Receber do legado.';
    public const SEM_BANCO = 'Escolha o banco/caixa.';
    public const BANCO_DO_USUARIO = 'Seu perfil só baixa no banco/caixa do seu usuário.';
    public const DATA = 'Data inválida.';
    public const VALOR = 'Informe um valor maior que zero.';
    public const ACIMA_DO_SALDO = 'O valor passa do saldo do título.';
    public const SEM_PORTADOR = 'Falta o portador.';
    public const NAO_ABERTO = 'O título já foi recebido, cancelado ou reparcelado.';
    public const FALHA = 'Não foi possível gravar a baixa. Nada foi alterado.';
    public const NADA_A_ESTORNAR = 'O título não tem recebimento para estornar.';
    public const BANCOS_DIFERENTES = 'Este título foi baixado em bancos diferentes; o estorno não é possível.';
    public const SEM_MOTIVO = 'Diga o motivo do estorno.';
    public const SEM_LANCAMENTO = 'O recebimento deste título não tem lançamento em banco/caixa; estorne pelo Contas a Receber do legado.';
    public const JA_RECEBIDO = 'O título tem valor recebido; estorne antes de cancelar.';

    /** Os bancos/caixas ativos (form.php:1083), ou só o do usuário com a C029 267 (todos, se ele não tiver banco). */
    public static function bancos(Contexto $contexto): array
    {
        if ($contexto->banco === null) {
            return array();
        }
        $sql = "SELECT D007_Id, D007_Nome_Banco FROM D007 WHERE IFNULL(D007_Flag_Ativo, 'S') = 'S'";
        if ($contexto->pode(self::PERMISSAO_BANCO_DO_USUARIO)) {
            // Sem banco no usuário (o perfil de administrador tem todas as permissões, a 267 junto),
            // a lista vazia travaria a baixa: aí valem todos os bancos ativos.
            $sql .= ' AND (D007_Id = (SELECT C007_D007_Id FROM C007 WHERE C007_Id = ' . (int) $contexto->usuario . ')'
                . ' OR NOT EXISTS (SELECT 1 FROM C007 WHERE C007_Id = ' . (int) $contexto->usuario . ' AND IFNULL(C007_D007_Id, 0) > 0))';
        }
        $linhas = $contexto->banco->consultar($sql . ' ORDER BY D007_Nome_Banco');
        $saida = array();
        foreach (is_array($linhas) ? $linhas : array() as $linha) {
            $saida[(string) $linha['D007_Id']] = trim((string) $linha['D007_Nome_Banco']);
        }
        return $saida;
    }

    /** Os portadores a receber (D027). */
    public static function portadores(Contexto $contexto): array
    {
        $linhas = $contexto->banco?->consultar('SELECT D027_Id, D027_Portador FROM D027 ORDER BY D027_Portador');
        $saida = array();
        foreach (is_array($linhas) ? $linhas : array() as $linha) {
            $saida[(string) $linha['D027_Id']] = trim((string) $linha['D027_Portador']);
        }
        return $saida;
    }

    /** O usuário com a C029 267 não escolhe a data: é hoje. */
    public static function datasLivres(Contexto $contexto): bool
    {
        return !$contexto->pode(self::PERMISSAO_BANCO_DO_USUARIO);
    }

    /**
     * Baixa os títulos. $itens: id => array('valor', 'juros', 'desconto', 'portador'), em reais
     * (float) e portador vazio para manter o do título. As datas chegam em Y-m-d.
     * $peloRetorno: a baixa automática do retorno bancário, na conta e nas datas do arquivo; não
     * passa pelas travas do usuário (C029 267: só hoje e só no banco dele).
     *
     * @param array<string, array{valor: float, juros?: float, desconto?: float, portador?: string}> $itens
     * @return array<string, mixed> resposta do comando (ok, ou geral/erros)
     */
    public static function baixar(Contexto $contexto, array $itens, string $banco, string $dataRecebimento, string $dataBaixa, bool $peloRetorno = false): array
    {
        if ($contexto->configuracao('baixaTitulos') === 'S') {
            return array('ok' => false, 'geral' => self::PERSONALIZADA);
        }
        $erros = array();
        $bancos = self::bancos($contexto);
        if ($peloRetorno) {
            if (!ctype_digit($banco) || (int) $banco <= 0) {
                $erros['banco'] = self::SEM_BANCO;
            }
        } elseif ($banco === '' || !isset($bancos[$banco])) {
            $erros['banco'] = $contexto->pode(self::PERMISSAO_BANCO_DO_USUARIO) && $banco !== '' ? self::BANCO_DO_USUARIO : self::SEM_BANCO;
        }
        if (!$peloRetorno && !self::datasLivres($contexto)) {
            $dataRecebimento = $dataBaixa = date('Y-m-d');
        }
        if (!self::dataValida($dataRecebimento)) {
            $erros['recebimento'] = self::DATA;
        }
        if (!self::dataValida($dataBaixa)) {
            $erros['baixa'] = self::DATA;
        }
        if ($erros !== array()) {
            return array('ok' => false, 'erros' => $erros);
        }
        $db = $contexto->banco;
        if ($db === null || $itens === array() || !$db->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $falha = self::lancar($contexto, $db, $itens, $banco, $dataRecebimento, $dataBaixa, $contexto->configuracao('atualizaPortadorPagamentoTitulo') === 'S');
        if ($falha !== null) {
            return $falha;
        }
        if (!$db->confirmar()) {
            return self::desfazer($db, self::FALHA);
        }
        $quantos = count($itens);
        return array('ok' => true, 'chave' => (string) array_key_first($itens), 'mensagem' => $quantos === 1 ? 'Título baixado.' : $quantos . ' títulos baixados.');
    }

    /**
     * O miolo da baixa, dentro da transação que o chamador abriu: o lote, e por título o T020, o
     * T019 e as rotinas da base. Não confirma: o abatimento de crédito troca baixa junto o título
     * auxiliar que ele mesmo insere. Devolve null, ou a resposta de falha já com a transação desfeita.
     * $banco e as datas chegam conferidos. $atualizaPortador: a C031 atualizaPortadorPagamentoTitulo.
     *
     * @param array<string, array{valor: float, juros?: float, desconto?: float, portador?: string}> $itens
     */
    public static function lancar(Contexto $contexto, Conexao $db, array $itens, string $banco, string $dataRecebimento, string $dataBaixa, bool $atualizaPortador): ?array
    {
        $lote = $db->executar('INSERT INTO T045 (T045_C004_Id, T045_C007_Id, T045_Data) VALUES (?, ?, NOW())', array($contexto->empresa, $contexto->usuario));
        if ($lote === false) {
            return self::desfazer($db, self::FALHA);
        }
        foreach ($itens as $id => $item) {
            $id = (string) $id;
            $titulo = self::tituloAberto($contexto, $db, $id);
            if ($titulo === null) {
                return self::desfazer($db, 'Título ' . $id . ': ' . self::NAO_ABERTO);
            }
            $nome = trim((string) $titulo['T002_Numero_Duplicata']) !== '' ? trim((string) $titulo['T002_Numero_Duplicata']) : $id;
            $valor = round((float) $item['valor'], 2);
            $juros = round(max(0.0, (float) ($item['juros'] ?? 0)), 2);
            $desconto = round(max(0.0, (float) ($item['desconto'] ?? 0)), 2);
            $saldo = round((float) $titulo['T002_Valor_Saldo'], 2);
            // FIN001.php:63-98: recebido + juros − desconto não passa do saldo + juros − desconto.
            if ($valor <= 0) {
                return self::desfazer($db, 'Título ' . $nome . ': ' . self::VALOR, array('valor' => self::VALOR));
            }
            if ($valor > $saldo) {
                return self::desfazer($db, 'Título ' . $nome . ': ' . self::ACIMA_DO_SALDO, array('valor' => self::ACIMA_DO_SALDO));
            }
            $portador = trim((string) ($item['portador'] ?? ''));
            if ($portador === '') {
                $portador = (string) ($titulo['T002_D027_Id'] ?? '');
            }
            // FIN001.php:122-126: o título sem portador não baixa.
            if (!ctype_digit($portador) || (int) $portador <= 0) {
                return self::desfazer($db, 'Título ' . $nome . ': ' . self::SEM_PORTADOR, array('portador' => self::SEM_PORTADOR));
            }
            foreach (array(array($desconto, 'DESCONTO', 'D'), array($juros, 'JUROS', 'C')) as [$quanto, $historico, $flag]) {
                if ($quanto > 0 && $db->executar(
                    'INSERT INTO T020 (T020_Valor, T020_Historico, T020_Flag_Deb_Cred, T020_Data_Lancamento, T020_T002_Id, T020_C004_Id) VALUES (?, ?, ?, NOW(), ?, ?)',
                    array(number_format($quanto, 2, '.', ''), $historico, $flag, $id, $contexto->empresa),
                ) === false) {
                    return self::desfazer($db, self::FALHA);
                }
            }
            $passos = array(
                array('UPDATE T002 SET T002_D007_Id = ?, T002_T045_Id = ?, T002_Flag_Baixar_Lote = \'N\' WHERE T002_Id = ?', array($banco, $lote, $id)),
                array(
                    'INSERT INTO T019 (T019_T002_Id, T019_D007_Id, T019_D027_Id, T019_C004_Id, T019_D024_Id, T019_D014_Id, T019_Complemento,'
                    . ' T019_Numero_Agencia, T019_Numero_Conta, T019_Numero_Cheque, T019_Data_Lancamento, T019_Referente, T019_Valor_Lancamento, T019_Flag_Deb_Crd)'
                    . " VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '1')",
                    array(
                        $id, $banco, $portador, $titulo['T002_C004_Id'], $titulo['T002_D024_Id'], $titulo['T002_D014_Id'],
                        self::cabido((string) $titulo['T002_Nome_Cliente'], 100),
                        (int) $titulo['T002_Numero_Agencia'], self::cabido((string) $titulo['T002_Numero_Conta'], 10), (int) $titulo['T002_Numero_Cheque'],
                        $dataRecebimento, self::cabido('DUPLI . No. ' . $nome, 100),
                        number_format($valor + $juros - $desconto, 2, '.', ''),
                    ),
                ),
                array('CALL T002_Gravar_Totalizacao(?)', array($id)),
                // A rotina só põe a data de recebimento quando a acha em '0000-00-00'; com NULL (a
                // coluna nasce NULL e o Incluir título não a preenchia) o título zerava o saldo e
                // seguia em aberto.
                array("UPDATE T002 SET T002_Data_Recebimento = '0000-00-00' WHERE T002_Id = ? AND T002_Data_Recebimento IS NULL", array($id)),
                array('CALL T002_Baixar_Titulo(?, ?)', array($id, $dataBaixa)),
            );
            if ($atualizaPortador) {
                $passos[] = array('UPDATE T002 SET T002_D027_Id = ? WHERE T002_Id = ?', array($portador, $id));
            }
            $passos[] = array('DELETE FROM T103 WHERE T103_T002_Id = ?', array($id));
            foreach ($passos as [$sql, $valores]) {
                if ($db->executar($sql, $valores) === false) {
                    self::registrar($db, $sql);
                    return self::desfazer($db, self::FALHA);
                }
            }
        }
        return null;
    }

    /** Estorna o recebido do título (FIN001::estornar). $data em Y-m-d. */
    public static function estornar(Contexto $contexto, string $id, string $motivo, string $data): array
    {
        $motivo = trim($motivo);
        if ($motivo === '') {
            return array('ok' => false, 'erros' => array('motivo' => self::SEM_MOTIVO));
        }
        // FIN001.php:910: com a C031 ligada, o estorno é sempre de hoje.
        if ($contexto->configuracao('HabilitarDataAtualEstornoReceber') === 'S') {
            $data = date('Y-m-d');
        }
        if (!self::dataValida($data)) {
            return array('ok' => false, 'erros' => array('data' => self::DATA));
        }
        $db = $contexto->banco;
        if ($db === null || !ctype_digit($id) || !$db->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $linhas = $db->consultar(
            'SELECT T002_Id, T002_C004_Id, T002_D024_Id, T002_D014_Id, T002_Nome_Cliente, T002_Numero_Agencia, T002_Numero_Conta, T002_Numero_Cheque,'
            . ' T002_Numero_Duplicata, T002_Valor_Recebido FROM T002 WHERE T002_Id = ? AND T002_C004_Id = ? FOR UPDATE',
            array($id, $contexto->empresa),
        );
        $titulo = is_array($linhas) ? ($linhas[0] ?? null) : null;
        if ($titulo === null || round((float) $titulo['T002_Valor_Recebido'], 2) <= 0) {
            return self::desfazer($db, self::NADA_A_ESTORNAR);
        }
        $lancamentos = $db->consultar(
            "SELECT COUNT(DISTINCT T019_D007_Id) AS Bancos, MAX(T019_Id) AS Ultimo FROM T019 WHERE T019_T002_Id = ? AND IFNULL(T019_Flag_Excluido, 'N') <> 'S'",
            array($id),
        );
        $resumo = is_array($lancamentos) ? ($lancamentos[0] ?? array()) : array();
        if ((int) ($resumo['Bancos'] ?? 0) > 1) {
            return self::desfazer($db, self::BANCOS_DIFERENTES);
        }
        // Recebido sem lançamento em banco/caixa: não há conta para devolver o valor.
        if ((int) ($resumo['Ultimo'] ?? 0) <= 0) {
            return self::desfazer($db, self::SEM_LANCAMENTO);
        }
        $ultimo = $db->consultar('SELECT T019_D007_Id, T019_D027_Id FROM T019 WHERE T019_Id = ?', array((string) ($resumo['Ultimo'] ?? '0')));
        $origem = is_array($ultimo) ? ($ultimo[0] ?? array()) : array();
        $nome = trim((string) $titulo['T002_Numero_Duplicata']);
        $passos = array(
            array(
                'INSERT INTO T019 (T019_T002_Id, T019_D007_Id, T019_C004_Id, T019_D024_Id, T019_D014_Id, T019_Complemento, T019_Numero_Agencia,'
                . ' T019_Numero_Conta, T019_Numero_Cheque, T019_Data_Lancamento, T019_Referente, T019_Valor_Lancamento, T019_Flag_Deb_Crd, T019_Obs_Estorno, T019_D027_Id)'
                . " VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '0', ?, ?)",
                array(
                    $id, $origem['T019_D007_Id'] ?? null, $titulo['T002_C004_Id'], $titulo['T002_D024_Id'], $titulo['T002_D014_Id'],
                    self::cabido((string) $titulo['T002_Nome_Cliente'], 100), (int) $titulo['T002_Numero_Agencia'],
                    self::cabido((string) $titulo['T002_Numero_Conta'], 10), (int) $titulo['T002_Numero_Cheque'], $data,
                    self::cabido('ESTORNO DUPLI . No. ' . ($nome !== '' ? $nome : $id), 100),
                    number_format(-1 * (float) $titulo['T002_Valor_Recebido'], 2, '.', ''),
                    self::cabido($motivo, 2000), $origem['T019_D027_Id'] ?? null,
                ),
            ),
            array("UPDATE T002 SET T002_Data_Recebimento = '0000-00-00' WHERE T002_Id = ?", array($id)),
            // O legado monta o CALL T002_Gravar_Totalizacao e não o roda (FIN001.php:985): o
            // recebido ficava velho. Aqui as duas rotinas rodam, como na baixa.
            array('CALL T002_Gravar_Totalizacao(?)', array($id)),
            array('CALL T002_Baixar_Titulo(?, ?)', array($id, $data)),
        );
        foreach ($passos as [$sql, $valores]) {
            if ($db->executar($sql, $valores) === false) {
                self::registrar($db, $sql);
                return self::desfazer($db, self::FALHA);
            }
        }
        if (!$db->confirmar()) {
            return self::desfazer($db, self::FALHA);
        }
        return array('ok' => true, 'chave' => $id, 'mensagem' => 'Recebimento estornado.');
    }

    /**
     * Cancela o título sem lançamento (FIN001::cancelarTitulo, linha 4843, pela janela
     * fin001CancelarTitulos de form.php:2572): grava o motivo, lança o total como desconto
     * "CANCELADO" em T020 e marca T002_Flag_Cancelada. O legado só oferece o cancelar ao título sem
     * nenhum T019 (funcoesCallback/campoCancelarTituloReceber.php) e grava pela restricaoTravar da
     * T002 (configuracoes/T002.php): C029 190 e título não reparcelado.
     */
    public static function cancelar(Contexto $contexto, string $id, string $motivo): array
    {
        if (!$contexto->pode(self::PERMISSAO_ALTERAR)) {
            return array('ok' => false, 'geral' => 'Seu perfil não altera títulos (C029 190).');
        }
        $motivo = trim($motivo);
        if ($motivo === '') {
            return array('ok' => false, 'erros' => array('motivo' => 'Diga o motivo do cancelamento.'));
        }
        $db = $contexto->banco;
        if ($db === null || !ctype_digit($id) || !$db->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $linhas = $db->consultar(
            'SELECT T002_Id, T002_Valor_Total, T002_Valor_Recebido, IFNULL(T002_T002_Id_Agrupado, 0) AS Agrupado,'
            . ' (SELECT COUNT(*) FROM T019 WHERE T019_T002_Id = T002_Id) AS Lancamentos'
            . " FROM T002 WHERE T002_Id = ? AND T002_C004_Id = ? AND IFNULL(T002_Flag_Cancelada, 'N') <> 'S' FOR UPDATE",
            array($id, $contexto->empresa),
        );
        $titulo = is_array($linhas) ? ($linhas[0] ?? null) : null;
        if ($titulo === null) {
            return self::desfazer($db, 'Título não encontrado ou já cancelado.');
        }
        if ((int) $titulo['Agrupado'] > 0) {
            return self::desfazer($db, 'Título reparcelado, não é possível alterar.');
        }
        if ((int) $titulo['Lancamentos'] > 0) {
            return self::desfazer($db, self::COM_LANCAMENTO);
        }
        if ((float) ($titulo['T002_Valor_Recebido'] ?? 0) > 0) {
            return self::desfazer($db, self::JA_RECEBIDO);
        }
        $passos = array(
            array('UPDATE T002 SET T002_Motivo_Cancelamento = ? WHERE T002_Id = ?', array(self::cabido($motivo, 2000), $id)),
            array(
                "INSERT INTO T020 (T020_T002_Id, T020_C004_Id, T020_Data_Lancamento, T020_Hora_Lancamento, T020_Valor, T020_Flag_Deb_Cred, T020_Historico) VALUES (?, ?, CURRENT_DATE(), CURRENT_TIME(), ?, 'D', 'CANCELADO')",
                array($id, $contexto->empresa, number_format((float) $titulo['T002_Valor_Total'], 2, '.', '')),
            ),
            array("UPDATE T002 SET T002_Flag_Cancelada = 'S' WHERE T002_Id = ?", array($id)),
        );
        foreach ($passos as [$sql, $valores]) {
            if ($db->executar($sql, $valores) === false) {
                self::registrar($db, $sql);
                return self::desfazer($db, self::FALHA);
            }
        }
        if (!$db->confirmar()) {
            return self::desfazer($db, self::FALHA);
        }
        return array('ok' => true, 'chave' => $id, 'mensagem' => 'Título cancelado.');
    }

    /** O título aberto da empresa, travado para a baixa; null se não puder baixar. */
    private static function tituloAberto(Contexto $contexto, Conexao $db, string $id): ?array
    {
        if (!ctype_digit($id)) {
            return null;
        }
        $linhas = $db->consultar(
            'SELECT T002_Id, T002_C004_Id, T002_D024_Id, T002_D014_Id, T002_D027_Id, T002_Nome_Cliente, T002_Numero_Agencia, T002_Numero_Conta,'
            . ' T002_Numero_Cheque, T002_Numero_Duplicata, T002_Valor_Saldo FROM T002'
            . ' WHERE T002_Id = ? AND T002_C004_Id = ? AND ' . Titulos::ABERTO
            . " AND IFNULL(T002_Flag_Cancelada, 'N') <> 'S' AND IFNULL(T002_T002_Id_Agrupado, 0) <= 0 FOR UPDATE",
            array($id, $contexto->empresa),
        );
        return is_array($linhas) && isset($linhas[0]) ? $linhas[0] : null;
    }

    /** "1.234,56", "1234,56" ou "1234.56" viram 1234.56; o que não é número vira null. */
    public static function numero(string $texto): ?float
    {
        $texto = trim($texto);
        if ($texto === '') {
            return 0.0;
        }
        if (str_contains($texto, ',')) {
            $texto = str_replace(array('.', ','), array('', '.'), $texto);
        }
        return is_numeric($texto) ? (float) $texto : null;
    }

    /** "14/12/2026" ou "2026-12-14" vira "2026-12-14"; o resto vira ''. */
    public static function dataIso(string $texto): string
    {
        $texto = trim($texto);
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $texto, $p) === 1) {
            $texto = $p[3] . '-' . $p[2] . '-' . $p[1];
        }
        return self::dataValida($texto) ? $texto : '';
    }

    public static function dataValida(string $data): bool
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $data, $p) === 1 && checkdate((int) $p[2], (int) $p[3], (int) $p[1]);
    }

    /** O texto que cabe na coluna latin1 (o banco roda em modo estrito). */
    public static function cabido(string $texto, int $largura): string
    {
        $latin1 = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $texto);
        $limpo = $latin1 === false ? $texto : (string) iconv('ISO-8859-1', 'UTF-8', $latin1);
        return mb_substr(trim($limpo), 0, $largura);
    }

    private static function desfazer(Conexao $db, string $mensagem, array $erros = array()): array
    {
        $db->desfazer();
        return $erros !== array() ? array('ok' => false, 'geral' => $mensagem, 'erros' => $erros) : array('ok' => false, 'geral' => $mensagem);
    }

    private static function registrar(Conexao $db, string $sql): void
    {
        error_log('[fx financeiro] o banco recusou: ' . $db->erro() . ' | ' . mb_substr(preg_replace('/\s+/', ' ', $sql) ?? $sql, 0, 300));
    }
}
