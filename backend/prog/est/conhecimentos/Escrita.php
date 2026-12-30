<?php

namespace Fx\Prog\Est\Conhecimentos;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Auditoria;

/**
 * Gerar o pagar (EST005.php:96), atualizar o PIS e a COFINS (EST005.php:1579), cancelar (EST005.php:55) e excluir (EST005.php:13).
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
    public const FALHA_LEITURA = 'Não foi possível ler a base. Nada foi gravado.';
    public const FALHA_GRAVAR = 'Não foi possível atualizar o PIS e a COFINS.';
    public const NAO_ENCONTRADO = 'Não encontrei o T084_Id';

    /** @return array{ok: bool, geral?: string} */
    public static function pagar(Contexto $contexto, string $id): array
    {
        $banco = $contexto->banco;
        if ($banco === null || !$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA_TITULO);
        }
        $titulo = self::titulo($contexto, $id, date('Y-m-d'));
        if (!$titulo['ok']) {
            $banco->desfazer();
            return $titulo;
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::FALHA_TITULO);
        }
        self::auditar($contexto, 'I', 'T015', (string) $titulo['titulo'], 'pagar conhecimento ' . $id);
        return array('ok' => true);
    }

    /**
     * O título do conhecimento (EST005.php:96-212), dentro da transação de quem chama.
     *
     * @return array{ok: bool, geral?: string, titulo?: string}
     */
    public static function titulo(Contexto $contexto, string $id, string $emissao): array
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
        if ($titulos === false) {
            return array('ok' => false, 'geral' => self::FALHA_LEITURA);
        }
        if ($titulos !== array()) {
            return array('ok' => false, 'geral' => 'Já foi gerado o título a pagar Nº ' . $cte['T084_Numero_Conhecimento'] . ' para este conhecimento!');
        }
        if ((int) ($cte['T084_D073_Id'] ?? 0) <= 0) {
            return array('ok' => false, 'geral' => self::SEM_CENTRO);
        }
        // EST005.php:139: a conta que falta é a da CFOP, mesmo com conta no conhecimento.
        $gera = (string) ($cte['D006_Flag_Gera_Contas'] ?? '');
        if (($gera === 'P' || $gera === 'R') && (int) ($cte['D006_D014_Id'] ?? 0) <= 0) {
            $tipo = $gera === 'P' ? 'pagar' : 'receber';
            return array('ok' => false, 'geral' => "A CFOP gera contas a {$tipo} e está sem uma conta definida! Verifique o cadastro da CFOP.");
        }
        $conta = (int) ($cte['T084A_D014_Id'] ?? 0) > 0 ? (string) $cte['T084A_D014_Id'] : (string) ($cte['D006_D014_Id'] ?? '');
        $pessoa = $banco->consultar(
            "SELECT 'fx_cte_pessoa' AS fx_origem, D024_Id FROM D024 WHERE D024_Cnpj = ? AND D024_Flag_Ativo != 'N'",
            array((string) ($cte['D022_Cnpj'] ?? ''))
        );
        if ($pessoa === false) {
            return array('ok' => false, 'geral' => self::FALHA_LEITURA);
        }
        $fornecedor = (string) ($pessoa[0]['D024_Id'] ?? '');
        if ($fornecedor === '') {
            return array('ok' => false, 'geral' => self::SEM_PESSOA);
        }
        $vencimento = (string) ($cte['T084_Data_Vencimento'] ?? '');
        if ($vencimento === '' || $vencimento === '0000-00-00') {
            return array('ok' => false, 'geral' => self::SEM_VENCIMENTO);
        }
        $numero = (string) $cte['T084_Numero_Conhecimento'];
        $valor = (string) $cte['T084_Valor_Conhecimento'];
        $gravado = self::inserir($banco, 'T015', array(
            'T015_D024_Id' => $fornecedor,
            'T015_Data_Emissao' => $emissao,
            'T015_Data_Vencimento' => $vencimento,
            'T015_Numero_Documento' => $numero,
            'T015_Numero_Duplicata' => $numero,
            'T015_Valor_Duplicata' => $valor,
            'T015_Valor_Juros' => '0',
            'T015_Valor_Desconto' => '0',
            'T015_Valor_Pago' => '0',
            'T015_Valor_Total' => $valor,
            'T015_Observacao' => 'Conhecimento de Transporte ' . $numero,
            'T015_Valor_Original' => $valor,
            'T015_Data_Vencimento_Original' => $vencimento,
            'T015_C004_Id' => (string) $contexto->empresa,
            'T015_Data_Pagamento' => '0000-00-00',
            'T015_Codigo_Barras' => '',
            'T015_T084_Id' => $id,
            'T015_D014_Id' => $conta,
            'T015_D032_Id' => (string) ($cte['D014_D032_Id'] ?? '0'),
            'T015_D073_Id' => (string) ($cte['T084_D073_Id'] ?? '0'),
        ));
        return $gravado === false ? array('ok' => false, 'geral' => self::FALHA_TITULO) : array('ok' => true, 'titulo' => $gravado);
    }

    /**
     * EST005::atualizarAliquotasConhecimento (EST005.php:1579-1640): a alíquota da CFOP, ou a da empresa, zerada na CFOP isenta;
     * a base é o valor do frete, sem o ICMS e com a redução que a CFOP mandar.
     *
     * @return array<string, mixed>
     */
    public static function pisCofins(Contexto $contexto, string $id): array
    {
        $cte = self::cabecalho($contexto, $id);
        if ($cte === null) {
            return array('ok' => false, 'geral' => self::NAO_ENCONTRADO);
        }
        if (($cte['T084_Flag_Cancelado'] ?? '') === 'S') {
            return array('ok' => false, 'geral' => self::JA_CANCELADO);
        }
        $campos = array();
        foreach (array('PIS', 'COFINS') as $i) {
            $base = "(T084_Valor_Conhecimento - IF(D006_Flag_Deduz_ICMS_Base_{$i} = 'S', IFNULL(T084_Valor_ICMS, 0), 0)) * IF(D006_Percentual_Reducao_{$i} > 0, (100 - D006_Percentual_Reducao_{$i}) / 100, 1)";
            $aliquota = "IF(D006_Flag_Isento_{$i} = 'S', 0, IF(D006_Aliquota_{$i} > 0, D006_Aliquota_{$i}, IFNULL(C004_Percentual_{$i}, 0)))";
            array_push($campos, "T084_Valor_Base_{$i} = {$base}", "T084_Aliquota_{$i} = {$aliquota}", "T084_Valor_{$i} = {$base} * {$aliquota} / 100");
        }
        $sql = 'UPDATE T084 LEFT JOIN D006 ON D006_Id = T084_D006_Id LEFT JOIN C004 ON C004_Id = T084_C004_Id SET ' . implode(', ', $campos) . ' WHERE T084_Id = ' . $id;
        if ($contexto->banco->executar($sql) === false) {
            return array('ok' => false, 'geral' => self::FALHA_GRAVAR);
        }
        self::auditar($contexto, 'U', 'T084', $id, $sql);
        return array('ok' => true, 'chave' => $id);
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
        if ($titulos === false) {
            return array('ok' => false, 'geral' => self::FALHA_LEITURA);
        }
        if ($titulos !== array()) {
            return array('ok' => false, 'geral' => self::COM_TITULO);
        }
        $notas = $banco->consultar(
            "SELECT 'fx_cte_notas' AS fx_origem, T013_Id FROM T084 LEFT JOIN T085 ON T085_T084_Id = T084_Id"
            . " LEFT JOIN T013 ON T013_Id = T085_T013_Id WHERE T084_Id = " . $id . " AND T013_Flag_Cancelada != 'S'"
        );
        if ($notas === false) {
            return array('ok' => false, 'geral' => self::FALHA_LEITURA);
        }
        if ($notas !== array()) {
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
        if ($banco_ === false) {
            return array('ok' => false, 'geral' => self::FALHA_LEITURA);
        }
        if ((int) ($banco_[0]['T019_Id'] ?? 0) > 0) {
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

    /** @param array<string, string|null> $campos */
    public static function inserir(Conexao $banco, string $tabela, array $campos): string|false
    {
        return $banco->executar(
            'INSERT INTO ' . $tabela . ' (' . implode(', ', array_keys($campos)) . ') VALUES (' . implode(', ', array_fill(0, count($campos), '?')) . ')',
            array_values($campos)
        );
    }

    private static function auditar(Contexto $contexto, string $acao, string $tabela, string $id, string $query): void
    {
        $registro = Auditoria::sql($acao, $tabela, $id, array(), $query, $contexto->usuario, $contexto->ip);
        if ($registro !== '' && $contexto->banco !== null) {
            $contexto->banco->executar($registro);
        }
    }
}
