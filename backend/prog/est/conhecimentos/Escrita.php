<?php

namespace Fx\Prog\Est\Conhecimentos;

use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Auditoria;
use Fx\Framework\Literal;

/**
 * Gerar o pagar (EST005.php:96), cancelar (EST005.php:55) e excluir (EST005.php:13).
 */
final class Escrita
{
    public const SEM_VALOR = 'Não é possível gerar contas a pagar para conhecimento com valor zerado ou negativo.';
    public const SEM_CENTRO = 'Não foi definido nenhum Centro de custo!';
    public const SEM_PESSOA = 'Não foi possível incluir a conta a pagar, verifique se a transportadora está cadastrada na opção Cliente/Fornecedor';
    public const SEM_VENCIMENTO = 'Não foi definida a data de vencimento do conhecimento';
    public const FALHA_TITULO = 'Houve um erro ao inclui a conta a pagar, por favor contate o suporte técnico';
    public const JA_CANCELADO = 'Este conhecimento já foi cancelado!';
    public const COM_TITULO = 'Existem contas a pagar referente a este conhecimento. Cancele-os para depois cancelar este conhecimento!';
    public const COM_NOTA = 'Existem notas fiscais referente a este conhecimento. Cancele as notas fiscais para cancelar este conhecimento!';
    public const ABERTO = 'Este conhecimento não foi finalizado ainda, utilize a opção excluir';
    public const COM_BANCO = 'Titulo não pode ser excluido pois possui lançamentos bancários. Favor verificar.';
    public const NAO_ENCONTRADO = 'Não encontrei o T084_Id';

    /** @return array{ok: bool, geral?: string} */
    public static function pagar(Contexto $contexto, string $id): array
    {
        $cte = self::cabecalho($contexto, $id);
        if ($cte === null) {
            return array('ok' => false, 'geral' => self::NAO_ENCONTRADO);
        }
        if ((float) ($cte['T084_Valor_Conhecimento'] ?? 0) <= 0) {
            return array('ok' => false, 'geral' => self::SEM_VALOR);
        }
        $banco = $contexto->banco;
        $titulos = $banco->consultar(
            "SELECT 'fx_cte_titulo' AS fx_origem, T015_Id FROM T015 WHERE T015_T084_Id = " . $id . " AND T015_Flag_Cancelada != 'S'"
        );
        if (is_array($titulos) && $titulos !== array()) {
            return array('ok' => false, 'geral' => 'Já foi gerado o título a pagar Nº ' . $cte['T084_Numero_Conhecimento'] . ' para este conhecimento!');
        }
        if ((int) ($cte['T084_D073_Id'] ?? 0) <= 0) {
            return array('ok' => false, 'geral' => self::SEM_CENTRO);
        }
        $gera = (string) ($cte['D006_Flag_Gera_Contas'] ?? '');
        if (($gera === 'P' || $gera === 'R') && (int) ($cte['D006_D014_Id'] ?? 0) <= 0 && (int) ($cte['T084A_D014_Id'] ?? 0) <= 0) {
            $tipo = $gera === 'P' ? 'pagar' : 'receber';
            return array('ok' => false, 'geral' => "A CFOP gera contas a {$tipo} e está sem uma conta definida! Verifique o cadastro da CFOP.");
        }
        $conta = (int) ($cte['T084A_D014_Id'] ?? 0) > 0 ? (string) $cte['T084A_D014_Id'] : (string) ($cte['D006_D014_Id'] ?? '');
        $pessoa = $banco->consultar(
            "SELECT 'fx_cte_pessoa' AS fx_origem, D024_Id FROM D024 WHERE D024_Cnpj = " . Literal::texto((string) ($cte['D022_Cnpj'] ?? ''))
            . " AND D024_Flag_Ativo != 'N'"
        );
        $fornecedor = is_array($pessoa) ? (string) ($pessoa[0]['D024_Id'] ?? '') : '';
        if ($fornecedor === '') {
            return array('ok' => false, 'geral' => self::SEM_PESSOA);
        }
        $vencimento = (string) ($cte['T084_Data_Vencimento'] ?? '');
        if ($vencimento === '' || $vencimento === '0000-00-00') {
            return array('ok' => false, 'geral' => self::SEM_VENCIMENTO);
        }
        if (!$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA_TITULO);
        }
        $campos = array(
            'T015_D024_Id' => $fornecedor,
            'T015_Numero_Documento' => (string) $cte['T084_Numero_Conhecimento'],
            'T015_Numero_Duplicata' => (string) $cte['T084_Numero_Conhecimento'],
            'T015_Valor_Duplicata' => (string) $cte['T084_Valor_Conhecimento'],
            'T015_Valor_Total' => (string) $cte['T084_Valor_Conhecimento'],
            'T015_Observacao' => 'Conhecimento de Transporte ' . $cte['T084_Numero_Conhecimento'],
            'T015_C004_Id' => (string) $contexto->empresa,
            'T015_T084_Id' => $id,
            'T015_D014_Id' => $conta,
            'T015_D032_Id' => (string) ($cte['D014_D032_Id'] ?? ''),
            'T015_D073_Id' => (string) $cte['T084_D073_Id'],
            'T015_Data_Vencimento' => $vencimento,
        );
        $gravado = self::inserir($banco, 'T015', $campos);
        if ($gravado === false || !$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::FALHA_TITULO);
        }
        self::auditar($contexto, 'I', 'T015', $gravado, 'pagar conhecimento ' . $id);
        return array('ok' => true);
    }

    /** @return array{ok: bool, geral?: string} */
    public static function cancelar(Contexto $contexto, string $id): array
    {
        $cte = self::cabecalho($contexto, $id);
        if ($cte === null) {
            return array('ok' => false, 'geral' => self::NAO_ENCONTRADO);
        }
        if (($cte['T084_Flag_Cancelado'] ?? '') === 'S') {
            return array('ok' => false, 'geral' => self::JA_CANCELADO);
        }
        $banco = $contexto->banco;
        $titulos = $banco->consultar(
            "SELECT 'fx_cte_titulo' AS fx_origem, T015_Id FROM T015 WHERE T015_T084_Id = " . $id . " AND T015_Flag_Cancelada != 'S'"
        );
        if (is_array($titulos) && $titulos !== array()) {
            return array('ok' => false, 'geral' => self::COM_TITULO);
        }
        $notas = $banco->consultar(
            "SELECT 'fx_cte_notas' AS fx_origem, T013_Id FROM T084 LEFT JOIN T085 ON T085_T084_Id = T084_Id"
            . " LEFT JOIN T013 ON T013_Id = T085_T013_Id WHERE T084_Id = " . $id . " AND T013_Flag_Cancelada != 'S'"
        );
        if (is_array($notas) && $notas !== array()) {
            return array('ok' => false, 'geral' => self::COM_NOTA);
        }
        if (($cte['T084_Flag_Fechado'] ?? '') === 'N') {
            return array('ok' => false, 'geral' => self::ABERTO);
        }
        if (!$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA_TITULO);
        }
        $ok = $banco->executar("UPDATE T084 SET T084_Flag_Cancelado = 'S' WHERE T084_Id = " . $id . ' AND T084_C004_Id = ' . $contexto->empresa);
        $titulosOk = $banco->executar(
            "UPDATE T015 SET T015_Flag_Cancelada = 'S', T015_Data_Pagamento = current_date(), T015_Valor_Duplicata = 0,"
            . ' T015_Valor_Total = 0, T015_Valor_Saldo = 0 WHERE T015_T084_Id = ' . $id
        );
        if ($ok === false || $titulosOk === false || !$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::FALHA_TITULO);
        }
        self::auditar($contexto, 'U', 'T084', $id, 'cancelar conhecimento');
        return array('ok' => true);
    }

    /** @return array{ok: bool, geral?: string} */
    public static function excluir(Contexto $contexto, string $id): array
    {
        if ($contexto->banco === null || !(new Regras())->pertence($contexto, $id)) {
            return array('ok' => false, 'geral' => self::NAO_ENCONTRADO);
        }
        $banco = $contexto->banco;
        $banco_ = $banco->consultar(
            "SELECT 'fx_cte_banco' AS fx_origem, T019_Id FROM T015 LEFT JOIN T019 ON T019_T015_Id = T015_Id WHERE T015_T084_Id = " . $id
        );
        if (is_array($banco_) && (int) ($banco_[0]['T019_Id'] ?? 0) > 0) {
            return array('ok' => false, 'geral' => self::COM_BANCO);
        }
        if (!$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA_TITULO);
        }
        $passos = array(
            "UPDATE T015 SET T015_Flag_Cancelada = 'S', T015_Data_Pagamento = current_date(), T015_Observacao_2 = '*** CTE Excluido ***',"
            . ' T015_Valor_Duplicata = 0, T015_Valor_Total = 0 WHERE T015_T084_Id = ' . $id,
            'DELETE FROM T085 WHERE T085_T084_Id = ' . $id,
            'DELETE FROM T084 WHERE T084_Id = ' . $id,
        );
        foreach ($passos as $sql) {
            if ($banco->executar($sql) === false) {
                $banco->desfazer();
                return array('ok' => false, 'geral' => self::FALHA_TITULO);
            }
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::FALHA_TITULO);
        }
        self::auditar($contexto, 'D', 'T084', $id, 'excluir conhecimento');
        return array('ok' => true);
    }

    /** @return array<string, mixed>|null */
    private static function cabecalho(Contexto $contexto, string $id): ?array
    {
        if ($contexto->banco === null || !ctype_digit($id) || !(new Regras())->pertence($contexto, $id)) {
            return null;
        }
        $linhas = $contexto->banco->consultar(
            "SELECT 'fx_cte_cab' AS fx_origem, T084_Id, T084_Numero_Conhecimento, T084_Valor_Conhecimento, T084_D073_Id,"
            . ' D006_Flag_Gera_Contas, D006_D014_Id, T084A_D014_Id, D014_D032_Id, D022_Cnpj, T084_Data_Vencimento,'
            . ' T084_Flag_Cancelado, T084_Flag_Fechado FROM T084'
            . ' LEFT JOIN D006 ON D006_Id = T084_D006_Id LEFT JOIN D022 ON D022_Id = T084_D022_Id'
            . ' LEFT JOIN T084A ON T084_Id = T084A_T084_Id'
            // EST005.php:144-148: a conta do conhecimento vale antes da conta da CFOP, com o grupo (D032) dela.
            . ' LEFT JOIN D014 ON D014_Id = IF(T084A_D014_Id > 0, T084A_D014_Id, D006_D014_Id)'
            . ' WHERE T084_Id = ' . $id . ' AND T084_C004_Id = ' . $contexto->empresa
        );
        return is_array($linhas) && isset($linhas[0]) ? $linhas[0] : null;
    }

    /** @param array<string, string> $campos */
    private static function inserir(\Fx\Framework\Banco\Conexao $banco, string $tabela, array $campos): string|false
    {
        $colunas = array();
        $valores = array();
        foreach ($campos as $coluna => $valor) {
            $colunas[] = $coluna;
            $valores[] = Literal::texto($valor);
        }
        $id = $banco->executar('INSERT INTO ' . $tabela . ' (' . implode(', ', $colunas) . ') VALUES (' . implode(', ', $valores) . ')');
        return $id === false ? false : (string) $id;
    }

    private static function auditar(Contexto $contexto, string $acao, string $tabela, string $id, string $query): void
    {
        $registro = Auditoria::sql($acao, $tabela, $id, array(), $query, $contexto->usuario, $contexto->ip);
        if ($registro !== '' && $contexto->banco !== null) {
            $contexto->banco->executar($registro);
        }
    }
}
