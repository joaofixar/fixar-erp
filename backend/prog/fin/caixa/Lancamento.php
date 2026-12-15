<?php

namespace Fx\Prog\Fin\Caixa;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Prog\Fin\Receber\Baixa as Apoio;

/**
 * Lançamento avulso, transferência e "Atualizar saldos" do Caixa e Bancos (fin003).
 *
 * O saldo da conta (D007_Valor_Saldo) e o saldo da linha (T019_Saldo) são da base: as triggers
 * da T019 somam o lançamento ao incluir. O "Atualizar saldos" (fin003/grid_func-ajax.php:33)
 * refaz os dois pela ordem de data e id.
 * Diferença do legado: o lançamento avulso do fin003 grava pelo formulário, que roda a projeção
 * orçamentária do FIN009 (configuracoes/T019.php); aqui ela não roda, como já não rodava na
 * transferência do legado (FIN003::incluirTransferencia, linha 529).
 */
final class Lancamento
{
    public const FALHA = 'Não foi possível gravar o lançamento. Nada foi alterado.';

    /** As contas do plano (D014) ativas, com o grupo (D154) na frente, como o select do fin003. */
    public static function contasDoPlano(Contexto $contexto): array
    {
        $linhas = $contexto->banco?->consultar(
            "SELECT D014_Id, IF(D154_Id > 0, CONCAT(D154_Descricao, ' - ', D014_SubConta), D014_SubConta) AS Nome"
            . " FROM D014 LEFT JOIN D154 ON D154_Id = D014_D154_Id WHERE IFNULL(D014_Flag_Ativo, 'S') = 'S' ORDER BY Nome"
        );
        $saida = array();
        foreach (is_array($linhas) ? $linhas : array() as $linha) {
            $saida[(string) $linha['D014_Id']] = trim((string) $linha['Nome']);
        }
        return $saida;
    }

    /** Destino da transferência: toda conta ativa, de qualquer empresa (fin003/form.php:555). */
    public static function destinos(Contexto $contexto, string $origem): array
    {
        $linhas = $contexto->banco?->consultar(
            "SELECT D007_Id, D007_Nome_Banco, C004_Nome_Abreviado FROM D007 LEFT JOIN C004 ON C004_Id = D007_C004_Id WHERE IFNULL(D007_Flag_Ativo, 'S') = 'S' ORDER BY D007_Nome_Banco"
        );
        $saida = array();
        foreach (is_array($linhas) ? $linhas : array() as $linha) {
            if ((string) $linha['D007_Id'] === $origem) {
                continue;
            }
            $empresa = trim((string) ($linha['C004_Nome_Abreviado'] ?? ''));
            $saida[(string) $linha['D007_Id']] = trim((string) $linha['D007_Nome_Banco']) . ($empresa !== '' ? ' (' . $empresa . ')' : '');
        }
        return $saida;
    }

    public static function lancar(Contexto $contexto, string $conta, array $dados): array
    {
        $erros = array();
        $valor = Apoio::numero((string) ($dados['valor'] ?? ''));
        if ($valor === null || $valor <= 0) {
            $erros['valor'] = Apoio::VALOR;
        }
        $tipo = (string) ($dados['tipo'] ?? '');
        if (!in_array($tipo, array('C', 'D'), true)) {
            $erros['tipo'] = 'Escolha entrada ou saída.';
        }
        $data = Apoio::dataIso((string) ($dados['data'] ?? ''));
        if (!Apoio::dataValida($data)) {
            $erros['data'] = Apoio::DATA;
        }
        $descricao = trim((string) ($dados['descricao'] ?? ''));
        if ($descricao === '') {
            $erros['descricao'] = 'Diga a que se refere o lançamento.';
        }
        $plano = trim((string) ($dados['plano'] ?? ''));
        if ($plano === '' || !isset(self::contasDoPlano($contexto)[$plano])) {
            $erros['plano'] = 'Escolha a conta do plano.';
        }
        if ($erros !== array()) {
            return array('ok' => false, 'erros' => $erros);
        }
        $quanto = number_format(($tipo === 'D' ? -1 : 1) * $valor, 2, '.', '');
        $db = $contexto->banco;
        if ($db === null || !$db->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        if (!self::inserir($db, $conta, $contexto->empresa, $data, $descricao, $quanto, $tipo === 'D' ? '0' : '1', $plano, (string) ($dados['observacao'] ?? '')) || !$db->confirmar()) {
            return self::desfazer($db);
        }
        return array('ok' => true, 'chave' => $conta, 'mensagem' => 'Lançamento incluído.');
    }

    /** FIN003::incluirTransferencia: sai negativo da origem e entra positivo no destino, na empresa dele. */
    public static function transferir(Contexto $contexto, string $origem, array $dados): array
    {
        $erros = array();
        $destino = trim((string) ($dados['destino'] ?? ''));
        if ($destino === '' || !isset(self::destinos($contexto, $origem)[$destino])) {
            $erros['destino'] = 'Escolha a conta de destino.';
        }
        $valor = Apoio::numero((string) ($dados['valor'] ?? ''));
        if ($valor === null || $valor <= 0) {
            $erros['valor'] = Apoio::VALOR;
        }
        $data = Apoio::dataIso((string) ($dados['data'] ?? ''));
        if (!Apoio::dataValida($data)) {
            $erros['data'] = Apoio::DATA;
        }
        $descricao = trim((string) ($dados['descricao'] ?? ''));
        if ($descricao === '') {
            $erros['descricao'] = 'Diga a que se refere a transferência.';
        }
        $plano = trim((string) ($dados['plano'] ?? ''));
        if ($plano !== '' && !isset(self::contasDoPlano($contexto)[$plano])) {
            $erros['plano'] = 'Conta do plano inválida.';
        }
        if ($erros !== array()) {
            return array('ok' => false, 'erros' => $erros);
        }
        $db = $contexto->banco;
        if ($db === null || !$db->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $empresa = $db->consultar('SELECT D007_C004_Id FROM D007 WHERE D007_Id = ?', array($destino));
        $empresaDestino = (int) (is_array($empresa) ? ($empresa[0]['D007_C004_Id'] ?? 0) : 0);
        $observacao = (string) ($dados['observacao'] ?? '');
        $quanto = number_format($valor, 2, '.', '');
        if ($empresaDestino <= 0
            || !self::inserir($db, $origem, $contexto->empresa, $data, $descricao, '-' . $quanto, '0', $plano, $observacao)
            || !self::inserir($db, $destino, $empresaDestino, $data, $descricao, $quanto, '1', $plano, $observacao)
            || !$db->confirmar()) {
            return self::desfazer($db);
        }
        return array('ok' => true, 'chave' => $origem, 'mensagem' => 'Transferência feita.');
    }

    /** fin003/grid_func-ajax.php:33: refaz o saldo corrido da T019 e o saldo da conta. */
    public static function atualizarSaldo(Contexto $contexto, string $conta): array
    {
        if (Contas::lancamentos($contexto, $conta) === 0) {
            return array('ok' => false, 'geral' => 'A conta não tem lançamentos; o saldo guardado fica como está.');
        }
        $db = $contexto->banco;
        if ($db === null || !$db->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $passos = array(
            array('SET @fx_saldo := 0', array()),
            array("UPDATE T019 SET T019_Saldo = (@fx_saldo := @fx_saldo + T019_Valor_Lancamento) WHERE T019_D007_Id = ? AND IFNULL(T019_Flag_Excluido, 'N') <> 'S' ORDER BY T019_Data_Lancamento, T019_Id", array($conta)),
            array("UPDATE T019 SET T019_Saldo = 0 WHERE T019_D007_Id = ? AND T019_Flag_Excluido = 'S'", array($conta)),
            array("UPDATE D007 SET D007_Valor_Saldo = (SELECT IFNULL(SUM(T019_Valor_Lancamento), 0) FROM T019 WHERE T019_D007_Id = ? AND IFNULL(T019_Flag_Excluido, 'N') <> 'S') WHERE D007_Id = ?", array($conta, $conta)),
        );
        foreach ($passos as [$sql, $valores]) {
            if ($db->executar($sql, $valores) === false) {
                error_log('[fx financeiro] o banco recusou: ' . $db->erro() . ' | ' . $sql);
                return self::desfazer($db);
            }
        }
        if (!$db->confirmar()) {
            return self::desfazer($db);
        }
        return array('ok' => true, 'chave' => $conta, 'mensagem' => 'Saldo atualizado.');
    }

    private static function inserir(Conexao $db, string $conta, int $empresa, string $data, string $descricao, string $valor, string $flag, string $plano, string $observacao): bool
    {
        $ok = $db->executar(
            'INSERT INTO T019 (T019_D007_Id, T019_C004_Id, T019_D014_Id, T019_Data_Lancamento, T019_Referente, T019_Complemento, T019_Valor_Lancamento, T019_Flag_Deb_Crd, T019_Observacao)'
            . " VALUES (?, ?, ?, ?, ?, '', ?, ?, ?)",
            array($conta, $empresa, $plano === '' ? null : $plano, $data, Apoio::cabido($descricao, 100), $valor, $flag, Apoio::cabido(trim($observacao), 2000)),
        ) !== false;
        if (!$ok) {
            error_log('[fx financeiro] o banco recusou o lançamento: ' . $db->erro());
        }
        return $ok;
    }

    private static function desfazer(Conexao $db): array
    {
        $db->desfazer();
        return array('ok' => false, 'geral' => self::FALHA);
    }
}
