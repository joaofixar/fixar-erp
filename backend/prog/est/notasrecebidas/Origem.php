<?php

namespace Fx\Prog\Est\Notasrecebidas;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Auditoria;
use Fx\Framework\Literal;

/**
 * Itens puxados de OC, OS e de outra nota, e o vínculo do produto já lançado.
 * A ficha abre est004GridImportarOC (content.php:440), não a grade Nova.
 *
 * shortcut: est004AlterarQuantidadeRecebidaOC (EST004.php:6059) grava a T086 da grade antiga
 * (grid.php:1929). A grade aberta edita T225A_Quantidade_Recebida (grid.php:1061) e o concluir
 * lê essa coluna (EST004.php:5307). Gravar a T086 não chega no concluir.
 * shortcut: CAD002::definirCodigoFornecedor (EST004.php:4901) fica para o cadastro do fornecedor.
 * shortcut: a checagem de outra empresa da OS (EST004.php:6635) ignora o filtro da grade e recusa
 * se existir qualquer T129 de outra empresa. Aqui a recusa vale para o item desta nota.
 */
final class Origem
{
    /** est004ConcluirInclusaoItens (EST004.php:5248). */
    public const FINALIZADA = 'ESSA NOTA JA FOI FINALIZADA!';

    /** est004ConcluirInclusaoItens (EST004.php:5341). */
    public const NENHUM = ' * * * * Nenhum item foi selecionado * * * *';

    /** est004IncluirItensNF (EST004.php:6115). */
    public const NENHUM_NF = 'Nenhum item foi selecionado!';

    /** est004AlterarQuantidadeRecebidaOC (EST004.php:6073). */
    public const SALDO_OC = 'Quantidade Recebida não pode ser maior que o saldo da OC';

    /** est004AlterarQuantidadeRecebidaNF (EST004.php:6034). */
    public const SALDO_NF = 'Quantidade Recebida não pode ser maior que o saldo da nota de origem';

    /** est004AlterarQuantidadeRecebidaOC (EST004.php:6078). */
    public const NAO_CADASTRADO = 'Item não cadastrado!<br />Para efetuar o lançamento deste item o mesmo deve estar cadastrado';

    /** est004ConcluirInclusaoItensOS (EST004.php:6644). */
    public const OUTRA_EMPRESA = 'EXISTEM ITENS QUE SAO DE OUTRAS EMPRESAS NESTA(S) O.C.(S)!';

    /** associarProduto (EST004.php:4863). */
    public const PRODUTO_FINALIZADA = 'Não é possível alterar o produto, nota fiscal já finalizada.';

    /** associarProduto (EST004.php:4879). */
    public const PRODUTO_AUSENTE = 'Erro: O produto não foi encontrado.';

    /** associarProdutoT008 (EST004.php:4797). */
    public const JA_VINCULADO = 'O item da nota fiscal recebida já está vinculado a um produto, desvincule o produto e tente novamente.';

    public const ORIGEM_AUSENTE = 'Item da nota de origem não encontrado.';
    public const OC_AUSENTE = 'O item da OC não é deste produto e fornecedor.';

    /** est004DesvincularItemNota (grid_func-ajax.php:505). */
    public const NAO_DESVINCULOU = 'Não foi possível desvincular este item da nota fiscal';

    /** @return array{ok: bool, geral?: string} */
    public static function definirOc(Contexto $contexto, string $nota): array
    {
        $cab = self::cabecalho($contexto, $nota);
        if (is_string($cab)) {
            return self::erro($cab);
        }
        $itens = self::linhas($contexto, "SELECT 'fx_definir_oc' AS fx_origem, T225_Id, T225A_Id" . self::filtroOc($contexto, $cab));
        return self::transacao($contexto, static function (Conexao $banco) use ($itens): array|string {
            $auditorias = array();
            foreach ($itens as $item) {
                $id = (string) ($item['T225_Id'] ?? '');
                $extensao = (string) ($item['T225A_Id'] ?? '');
                if (!ctype_digit($id)) {
                    continue;
                }
                if (!ctype_digit($extensao)) {
                    $gerado = $banco->executar('INSERT INTO T225A (T225A_T225_Id) VALUES (' . Literal::texto($id) . ')');
                    if ($gerado === false || $gerado === '') {
                        return Nota::FALHA;
                    }
                    $extensao = (string) $gerado;
                }
                $sql = 'UPDATE T225A SET T225A_Quantidade_Recebida = T225_Quantidade_Pendente_3(' . Literal::texto($id) . ') WHERE T225A_Id = ' . Literal::texto($extensao);
                if ($banco->executar($sql) === false) {
                    return Nota::FALHA;
                }
                $auditorias[] = array('U', 'T225A', $extensao, array('T225A_Quantidade_Recebida' => array(null, 'T225_Quantidade_Pendente_3')));
            }
            return $auditorias;
        });
    }

    /** @return array{ok: bool, geral?: string} */
    public static function limparOc(Contexto $contexto, string $nota): array
    {
        $cab = self::cabecalho($contexto, $nota);
        if (is_string($cab)) {
            return self::erro($cab);
        }
        $itens = self::linhas($contexto, "SELECT 'fx_limpar_oc' AS fx_origem, T225A_Id" . self::filtroOc($contexto, $cab));
        return self::transacao($contexto, static function (Conexao $banco) use ($itens): array|string {
            foreach ($itens as $item) {
                $extensao = (string) ($item['T225A_Id'] ?? '');
                if (!ctype_digit($extensao)) {
                    continue;
                }
                if ($banco->executar('UPDATE T225A SET T225A_Quantidade_Recebida = 0 WHERE T225A_Id = ' . Literal::texto($extensao)) === false) {
                    return Nota::FALHA;
                }
            }
            return array();
        });
    }

    /** @return array{ok: bool, geral?: string} */
    public static function alterarOc(Contexto $contexto, string $nota, string $item, string $quantidade): array
    {
        $cab = self::cabecalho($contexto, $nota);
        if (is_string($cab)) {
            return self::erro($cab);
        }
        if (!ctype_digit($item) || $contexto->banco === null) {
            return self::erro(Nota::NAO_ENCONTRADA);
        }
        $linhas = self::linhas($contexto, "SELECT 'fx_alterar_oc' AS fx_origem, T225_Id, T225_D009_Id, T225A_Id, T225_Quantidade_Pendente_3(T225_Id) AS T225_Quantidade_Pendente"
            . ' FROM T225 LEFT JOIN T224 ON T224_Id = T225_T224_Id LEFT JOIN T225A ON T225A_T225_Id = T225_Id'
            . ' WHERE T225_Id = ' . $item . ' AND T224_C004_Id = ' . $contexto->empresa . ' AND T224_D024_Id = ' . $cab['fornecedor']);
        $linha = $linhas[0] ?? null;
        if (!is_array($linha)) {
            return self::erro(Nota::NAO_ENCONTRADA);
        }
        $recebida = self::numero($quantidade);
        $extensao = (string) ($linha['T225A_Id'] ?? '');
        if ($recebida > (float) ($linha['T225_Quantidade_Pendente'] ?? 0)) {
            if (ctype_digit($extensao)) {
                $contexto->banco->executar('UPDATE T225A SET T225A_Quantidade_Recebida = 0 WHERE T225A_Id = ' . Literal::texto($extensao));
            }
            return self::erro(self::SALDO_OC);
        }
        if ((string) ($linha['T225_D009_Id'] ?? '') === '') {
            return self::erro(self::NAO_CADASTRADO);
        }
        $valor = self::gravarNumero($quantidade);
        return self::transacao($contexto, static function (Conexao $banco) use ($item, $extensao, $valor): array|string {
            if (ctype_digit($extensao)) {
                $sql = 'UPDATE T225A SET T225A_Quantidade_Recebida = ' . Literal::texto($valor) . ' WHERE T225A_Id = ' . Literal::texto($extensao);
                $id = $extensao;
            } else {
                $sql = 'INSERT INTO T225A (T225A_T225_Id, T225A_Quantidade_Recebida) VALUES (' . Literal::texto($item) . ', ' . Literal::texto($valor) . ')';
                $id = '';
            }
            $gerado = $banco->executar($sql);
            if ($gerado === false) {
                return Nota::FALHA;
            }
            return array(array('U', 'T225A', $id !== '' ? $id : (string) $gerado, array('T225A_Quantidade_Recebida' => array(null, $valor))));
        });
    }

    /** @return array{ok: bool, geral?: string} */
    public static function concluirOc(Contexto $contexto, string $nota): array
    {
        $cab = self::cabecalho($contexto, $nota);
        if (is_string($cab)) {
            return self::erro($cab);
        }
        $itens = self::linhas($contexto, "SELECT 'fx_itens_oc' AS fx_origem, T225_Id, T225A_Id, T224_Id, T224_C004_Id, T225_D009_Id,"
            . ' D001_Codigo_Produto, D083_Codigo_Produto_Fornecedor, D001_Descricao_Produto, T225A_Quantidade_Recebida,'
            . ' T225_Valor_Preco_Unitario, D005_Classificacao_Fiscal'
            . ' FROM T225 LEFT JOIN T224 ON T224_Id = T225_T224_Id'
            . ' LEFT JOIN D009 ON D009_Id = T225_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id'
            . ' LEFT JOIN D001 ON D001_Id = D049_D001_Id'
            . ' LEFT JOIN D083 ON D083_D049_Id = D049_Id AND D083_D024_Id = ' . $cab['fornecedor']
            . ' LEFT JOIN D005 ON D005_Id = D009_D005_Id(T225_D009_Id)'
            . ' LEFT JOIN T225A ON T225A_T225_Id = T225_Id LEFT JOIN T014 ON T014_T225_Id = T225_Id'
            . self::whereOc($contexto, $cab) . ' AND T225A_Quantidade_Recebida > 0');
        if ($itens === array()) {
            return self::erro(self::NENHUM);
        }
        return self::transacao($contexto, static function (Conexao $banco) use ($contexto, $nota, $cab, $itens): array|string {
            return self::lancarOc($banco, $contexto, $nota, $cab, $itens);
        });
    }

    /** @return array{ok: bool, geral?: string} */
    public static function definirOs(Contexto $contexto, string $nota): array
    {
        $cab = self::cabecalho($contexto, $nota);
        if (is_string($cab)) {
            return self::erro($cab);
        }
        $itens = self::linhas($contexto, "SELECT 'fx_definir_os' AS fx_origem, T129_Id" . self::filtroOs($contexto, $cab));
        return self::transacao($contexto, static function (Conexao $banco) use ($itens): array|string {
            foreach ($itens as $item) {
                $id = (string) ($item['T129_Id'] ?? '');
                if (!ctype_digit($id)) {
                    continue;
                }
                $sql = 'UPDATE T129 SET T129_Quantidade_Recebida = T129_Quantidade_Pendente_3(' . Literal::texto($id) . ') WHERE T129_Id = ' . Literal::texto($id);
                if ($banco->executar($sql) === false) {
                    return Nota::FALHA;
                }
            }
            return array();
        });
    }

    /** @return array{ok: bool, geral?: string} */
    public static function limparOs(Contexto $contexto, string $nota): array
    {
        $cab = self::cabecalho($contexto, $nota);
        if (is_string($cab)) {
            return self::erro($cab);
        }
        $itens = self::linhas($contexto, "SELECT 'fx_limpar_os' AS fx_origem, T129_Id" . self::filtroOs($contexto, $cab));
        return self::transacao($contexto, static function (Conexao $banco) use ($itens): array|string {
            foreach ($itens as $item) {
                $id = (string) ($item['T129_Id'] ?? '');
                if (!ctype_digit($id)) {
                    continue;
                }
                if ($banco->executar('UPDATE T129 SET T129_Quantidade_Recebida = 0 WHERE T129_Id = ' . Literal::texto($id)) === false) {
                    return Nota::FALHA;
                }
            }
            return array();
        });
    }

    /**
     * A célula Recebido da grade (grid.php:2430) grava T129_Quantidade_Recebida direto.
     *
     * @return array{ok: bool, geral?: string}
     */
    public static function alterarOs(Contexto $contexto, string $nota, string $item, string $quantidade): array
    {
        $cab = self::cabecalho($contexto, $nota);
        if (is_string($cab)) {
            return self::erro($cab);
        }
        if (!ctype_digit($item)) {
            return self::erro(Nota::NAO_ENCONTRADA);
        }
        $linhas = self::linhas($contexto, "SELECT 'fx_alterar_os' AS fx_origem, T129_Id FROM T129"
            . ' LEFT JOIN T128 ON T128_Id = T129_T128_Id WHERE T129_Id = ' . $item
            . ' AND T128_C004_Id = ' . $contexto->empresa . ' AND T128_D024_Id = ' . $cab['fornecedor']);
        if ($linhas === array()) {
            return self::erro(Nota::NAO_ENCONTRADA);
        }
        $valor = self::gravarNumero($quantidade);
        return self::transacao($contexto, static function (Conexao $banco) use ($item, $valor): array|string {
            $sql = 'UPDATE T129 SET T129_Quantidade_Recebida = ' . Literal::texto($valor) . ' WHERE T129_Id = ' . Literal::texto($item);
            return $banco->executar($sql) === false ? Nota::FALHA : array();
        });
    }

    /** @return array{ok: bool, geral?: string} */
    public static function concluirOs(Contexto $contexto, string $nota): array
    {
        $cab = self::cabecalho($contexto, $nota);
        if (is_string($cab)) {
            return self::erro($cab);
        }
        $outras = self::linhas($contexto, "SELECT 'fx_os_outra' AS fx_origem, T129_Id FROM T129"
            . ' LEFT JOIN T128 ON T128_Id = T129_T128_Id WHERE T128_D024_Id = ' . $cab['fornecedor']
            . ' AND T129_Quantidade_Recebida > 0 AND T128_C004_Id != ' . $contexto->empresa . ' LIMIT 1');
        if ($outras !== array()) {
            return self::erro(self::OUTRA_EMPRESA);
        }
        $itens = self::linhas($contexto, "SELECT 'fx_itens_os' AS fx_origem, T129_Id, T128_Id, T128_C004_Id, T129_D009_Id,"
            . ' D001_Codigo_Produto, D083_Codigo_Produto_Fornecedor, D001_Descricao_Produto, T129_Quantidade_Recebida,'
            . ' T129_Valor_Custo_Unitario, T129_Aliquota_IPI, T129_Aliquota_ICMS, D005_Classificacao_Fiscal'
            . ' FROM T129 LEFT JOIN T128 ON T128_Id = T129_T128_Id'
            . ' LEFT JOIN D009 ON D009_Id = T129_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id'
            . ' LEFT JOIN D001 ON D001_Id = D049_D001_Id'
            . ' LEFT JOIN D083 ON D083_D049_Id = D049_Id AND D083_D024_Id = ' . $cab['fornecedor']
            . ' LEFT JOIN D005 ON D005_Id = D009_D005_Id(T129_D009_Id)'
            . self::whereOs($contexto, $cab) . ' AND T129_Quantidade_Recebida > 0');
        if ($itens === array()) {
            return self::erro(self::NENHUM);
        }
        return self::transacao($contexto, static function (Conexao $banco) use ($contexto, $nota, $cab, $itens): array|string {
            return self::lancarOs($banco, $contexto, $nota, $cab, $itens);
        });
    }

    /** @return array{ok: bool, geral?: string} */
    public static function alterarNf(Contexto $contexto, string $nota, string $item, string $quantidade): array
    {
        $cab = self::cabecalho($contexto, $nota);
        if (is_string($cab)) {
            return self::erro($cab);
        }
        if (!ctype_digit($item) || $contexto->banco === null) {
            return self::erro(Nota::NAO_ENCONTRADA);
        }
        $linhas = self::linhas($contexto, "SELECT 'fx_alterar_nf' AS fx_origem, T008_Id, T008_D009_Id, T008_C004_Id, T086_Id,"
            . ' T008_Quantidade_Falta_Lancar(T008_Id) AS T008_Quantidade FROM T008'
            . ' LEFT JOIN T086 ON T086_T008_Id = T008_Id AND T086_T013_Id = ' . $nota
            . ' WHERE T008_Id = ' . $item . ' AND T008_C004_Id = ' . $contexto->empresa);
        $linha = $linhas[0] ?? null;
        if (!is_array($linha)) {
            return self::erro(Nota::NAO_ENCONTRADA);
        }
        if (self::numero($quantidade) == 0.0) {
            $contexto->banco->executar('DELETE FROM T086 WHERE T086_T013_Id = ' . Literal::texto($nota) . ' AND T086_T008_Id = ' . Literal::texto($item));
            return array('ok' => true);
        }
        $marca = (string) ($linha['T086_Id'] ?? '');
        if (self::numero($quantidade) > (float) ($linha['T008_Quantidade'] ?? 0)) {
            if (ctype_digit($marca)) {
                $contexto->banco->executar('UPDATE T086 SET T086_Quantidade = ' . Literal::texto('') . ' WHERE T086_Id = ' . Literal::texto($marca));
            }
            return self::erro(self::SALDO_NF);
        }
        if ((string) ($linha['T008_D009_Id'] ?? '') === '') {
            return self::erro(self::NAO_CADASTRADO);
        }
        $valor = self::gravarNumero($quantidade);
        $empresaItem = (string) ($linha['T008_C004_Id'] ?? $contexto->empresa);
        return self::transacao($contexto, static function (Conexao $banco) use ($nota, $item, $marca, $valor, $empresaItem): array|string {
            if (ctype_digit($marca)) {
                $sql = 'UPDATE T086 SET T086_Quantidade = ' . Literal::texto($valor) . ' WHERE T086_Id = ' . Literal::texto($marca);
            } else {
                $sql = 'INSERT INTO T086 (T086_T013_Id, T086_T008_Id, T086_C004_Id, T086_Quantidade) VALUES ('
                    . Literal::texto($nota) . ', ' . Literal::texto($item) . ', ' . Literal::texto($empresaItem) . ', ' . Literal::texto($valor) . ')';
            }
            return $banco->executar($sql) === false ? Nota::FALHA : array();
        });
    }

    /** @return array{ok: bool, geral?: string} */
    public static function incluirNf(Contexto $contexto, string $nota): array
    {
        $cab = self::cabecalho($contexto, $nota);
        if (is_string($cab)) {
            return self::erro($cab);
        }
        $itens = self::linhas($contexto, "SELECT 'fx_itens_nf' AS fx_origem, T008_Id, T008_D009_Id, T008_C004_Id, T008_D005_Id,"
            . ' T086_Quantidade, T008_Valor_Preco_Unitario, T008_Valor_Despesas_Unitario, T008_Aliquota_IPI,'
            . ' T008_Percentual_Reducao_IPI, T008_Aliquota_ICMS, T008_Percentual_Reducao_ICMS, T008_Descricao_Produto,'
            . ' T008_Codigo_Produto, T008_Classificacao_Fiscal FROM T086 LEFT JOIN T008 ON T008_Id = T086_T008_Id'
            . ' WHERE T086_T013_Id = ' . $nota);
        if ($itens === array()) {
            return self::erro(self::NENHUM_NF);
        }
        return self::transacao($contexto, static function (Conexao $banco) use ($contexto, $nota, $cab, $itens): array|string {
            return self::lancarNf($banco, $contexto, $nota, $cab, $itens);
        });
    }

    /** @return array{ok: bool, geral?: string} */
    public static function associar(Contexto $contexto, string $nota, string $item, string $produto, string $origem, string $oc = ''): array
    {
        $itemNota = self::itemDaNota($contexto, $nota, $item, 'fx_associar');
        if (is_string($itemNota)) {
            return self::erro($itemNota);
        }
        if (($itemNota['T013_Flag_Travar_Nota'] ?? '') === 'S') {
            return self::erro(self::PRODUTO_FINALIZADA);
        }
        if (!ctype_digit($produto)) {
            return self::erro(self::PRODUTO_AUSENTE);
        }
        $produtos = self::linhas($contexto, "SELECT 'fx_produto' AS fx_origem, D009_Id FROM D009 WHERE D009_Id = " . $produto . ' AND D009_C004_Id = ' . $contexto->empresa);
        if ($produtos === array()) {
            return self::erro(self::PRODUTO_AUSENTE);
        }
        $t008 = ctype_digit($origem) ? $origem : '0';
        $recusa = $t008 === '0' ? null : self::recusaOrigem($contexto, $item, $t008);
        $ordem = array();
        if ($recusa === null && trim($oc) !== '') {
            $ordem = self::ordemDoItem($contexto, $itemNota, $produto, $oc);
            $recusa = is_string($ordem) ? $ordem : null;
        }
        if ($recusa !== null) {
            return self::erro($recusa);
        }
        $trocaCfop = $contexto->configuracao('associarCfopOcParaNf') === 'S';
        return self::transacao($contexto, static function (Conexao $banco) use ($contexto, $item, $itemNota, $produto, $t008, $ordem, $trocaCfop): array|string {
            $sql = 'UPDATE T014 SET T014_D009_Id = ' . Literal::texto($produto) . ', T014_T008_Id = ' . Literal::texto($t008)
                . ', T014_C004_Id = ' . $contexto->empresa . ", T014_T066_Id = '0', T014_Codigo_Produto_Fornecedor = T014_Codigo_Produto"
                . ' WHERE T014_Id = ' . Literal::texto($item);
            if ($banco->executar($sql) === false) {
                return Nota::FALHA;
            }
            $alterados = array('T014_D009_Id' => array(null, $produto));
            if ($ordem !== array()) {
                // associarItemNovo (grid_func-ajax.php:445-458): a OC recebe a quantidade do item da nota.
                $oc = (int) $ordem['T225_Id'];
                foreach (array(
                    array("UPDATE T014 SET T014_T225_Id = ?, T014_Flag_Divergencia = 'S' WHERE T014_Id = ?", array($oc, (int) $item)),
                    array('UPDATE T014 SET T014_D006_Id = ? WHERE T014_Id = ?', array((int) $ordem['T225_D006_Id'], (int) $item)),
                    array('UPDATE T225 SET T225_Quantidade_Recebida = ? WHERE T225_Id = ?', array((string) $itemNota['T014_Quantidade'], $oc)),
                    array('CALL T225_Gravar_Totalizacao(?)', array($oc)),
                ) as $i => [$passo, $valores]) {
                    if (($i !== 1 || $trocaCfop) && $banco->executar($passo, $valores) === false) {
                        return Nota::FALHA;
                    }
                }
                $alterados['T014_T225_Id'] = array(null, (string) $oc);
            }
            return array(array('U', 'T014', $item, $alterados));
        });
    }

    /** associarProdutoT008 (EST004.php:4778-4822): já vinculado, preço fora de R$ 0,05 e saldo da nota emitida. */
    private static function recusaOrigem(Contexto $contexto, string $item, string $t008): ?string
    {
        $linhas = Nota::linhas($contexto->banco, "SELECT 'fx_associar_t008' AS fx_origem, T014_T008_Id, T014_Quantidade,"
            . ' ROUND(T014_Valor_Custo_Unitario - (IFNULL(T014_Valor_Total_Desconto, 0) / T014_Quantidade), 8) AS recebido,'
            . ' ROUND(IF(T008A_D184_Id > 0, T008A_Preco_Unitario_Comercial, T008_Valor_Preco_Unitario)'
            . ' - (IFNULL(T008_Valor_Total_Desconto, 0) / IF(T008A_D184_Id > 0, T008A_Quantidade_Comercial, T008_Quantidade)), 8) AS emitido,'
            . ' T008_Quantidade_Falta_Lancar(T008_Id) AS saldo'
            . ' FROM T014 JOIN T008 ON T008_Id = ? LEFT JOIN T008A ON T008A_T008_Id = T008_Id WHERE T014_Id = ?', array((int) $t008, (int) $item));
        if ($linhas === array()) {
            return self::ORIGEM_AUSENTE;
        }
        $linha = $linhas[0];
        if ((int) ($linha['T014_T008_Id'] ?? 0) > 0) {
            return self::JA_VINCULADO;
        }
        $emitido = (float) ($linha['emitido'] ?? 0);
        $recebido = (float) ($linha['recebido'] ?? 0);
        if (round(abs($emitido - $recebido), 8) > 0.05) {
            return 'O preço unitário da nota emitida (' . number_format($emitido, 6, ',', '.') . ') e o da recebida ('
                . number_format($recebido, 6, ',', '.') . ') diferem mais de R$ 0,05.';
        }
        if ((float) ($linha['T014_Quantidade'] ?? 0) > (float) ($linha['saldo'] ?? 0)) {
            return 'A quantidade do produto selecionado é menor que o produto nota fiscal recebida! Saldo disponível: '
                . number_format((float) ($linha['saldo'] ?? 0), 2, ',', '.');
        }
        return null;
    }

    /**
     * O item da OC que associarItemNovo liga (grid_func-ajax.php:440): do produto, do fornecedor e da empresa da nota.
     *
     * @param array<string, mixed> $itemNota
     * @return array<string, mixed>|string
     */
    private static function ordemDoItem(Contexto $contexto, array $itemNota, string $produto, string $oc): array|string
    {
        $linhas = !ctype_digit($oc) ? array() : Nota::linhas($contexto->banco, "SELECT 'fx_associar_oc' AS fx_origem, T225_Id, T225_D006_Id,"
            . ' T225_Quantidade_Pendente_3(T225_Id) AS pendente FROM T225 JOIN T224 ON T224_Id = T225_T224_Id'
            . " WHERE T225_Id = ? AND T225_D009_Id = ? AND T224_C004_Id = ? AND T225_Flag_Cancelada != 'S'"
            . ' AND T224_D024_Id = (SELECT T013_D024_Id FROM T013 WHERE T013_Id = ?)',
            array((int) $oc, (int) $produto, $contexto->empresa, (int) $itemNota['T014_T013_Id']));
        if ($linhas === array()) {
            return self::OC_AUSENTE;
        }
        $quantidade = (float) ($itemNota['T014_Quantidade'] ?? 0);
        $pendente = (float) ($linhas[0]['pendente'] ?? 0);
        if ($quantidade > $pendente && $contexto->configuracao('vincularProdutoNFRecebidaOCQtdDiferentes') !== 'S') {
            return 'A quantidade da Nota fiscal é maior que o saldo da ordem de compra. NF: ' . $quantidade . ' OC: ' . $pendente;
        }
        return $linhas[0];
    }

    /** @return array{ok: bool, geral?: string} */
    public static function duplicar(Contexto $contexto, string $nota, string $item): array
    {
        $linha = self::itemDaNota($contexto, $nota, $item, 'fx_duplicar');
        if (is_string($linha)) {
            return self::erro($linha);
        }
        if (($linha['T013_Flag_Travar_Nota'] ?? '') === 'S') {
            return self::erro(self::FINALIZADA);
        }
        $idDuplicado = (string) ($linha['T014_Id'] ?? $item);
        if ((string) ($linha['T014_Id_Duplicado'] ?? '') !== '' && (string) ($linha['T014_Id_Duplicado'] ?? '0') !== '0') {
            $idDuplicado = (string) $linha['T014_Id_Duplicado'];
        }
        $campos = array();
        $valores = array();
        foreach ($linha as $coluna => $valor) {
            if (!is_string($coluna) || !str_starts_with($coluna, 'T014_') || in_array($coluna, array('T014_Id', 'T014_T225_Id', 'T014_Id_Duplicado'), true)) {
                continue;
            }
            $campos[] = $coluna;
            $valores[] = Literal::texto($valor === null ? '' : (string) $valor);
        }
        if ($campos === array()) {
            return self::erro(Nota::FALHA);
        }
        $campos[] = 'T014_Id_Duplicado';
        $valores[] = Literal::texto($idDuplicado);
        $sql = 'INSERT INTO T014 (' . implode(', ', $campos) . ') VALUES (' . implode(', ', $valores) . ')';
        return self::transacao($contexto, static function (Conexao $banco) use ($sql, $idDuplicado): array|string {
            $id = $banco->executar($sql);
            if ($id === false) {
                return Nota::FALHA;
            }
            return array(array('I', 'T014', (string) $id, array('T014_Id_Duplicado' => array(null, $idDuplicado))));
        });
    }

    /** @return array{ok: bool, geral?: string} */
    public static function desvincularItem(Contexto $contexto, string $nota, string $item, string $oc): array
    {
        $linha = self::itemDaNota($contexto, $nota, $item, 'fx_desvincular');
        if (is_string($linha)) {
            return self::erro($linha === Nota::NAO_ENCONTRADA ? self::NAO_DESVINCULOU : $linha);
        }
        if (($linha['T013_Flag_Travar_Nota'] ?? '') === 'S') {
            return self::erro(self::FINALIZADA);
        }
        // Só o item de OC ligado a este item perde a quantidade recebida; o id vem do navegador.
        $oc = (string) ($linha['T014_T225_Id'] ?? '') === $oc ? $oc : '';
        return self::transacao($contexto, static function (Conexao $banco) use ($item, $oc): array|string {
            if ($banco->executar('UPDATE T014 SET T014_T225_Id = 0 WHERE T014_Id = ' . Literal::texto($item)) === false) {
                return Nota::FALHA;
            }
            if (ctype_digit($oc) && $banco->executar('UPDATE T225 SET T225_Quantidade_Recebida = 0 WHERE T225_Id = ' . Literal::texto($oc)) === false) {
                return Nota::FALHA;
            }
            return array(array('U', 'T014', $item, array('T014_T225_Id' => array(null, '0'))));
        });
    }

    /** @return array{ok: bool, geral?: string} */
    public static function desvincularProduto(Contexto $contexto, string $nota, string $item): array
    {
        $linha = self::itemDaNota($contexto, $nota, $item, 'fx_desvincular_produto');
        if (is_string($linha)) {
            return self::erro($linha === Nota::NAO_ENCONTRADA ? self::NAO_DESVINCULOU : $linha);
        }
        if (($linha['T013_Flag_Travar_Nota'] ?? '') === 'S') {
            return self::erro(self::FINALIZADA);
        }
        return self::transacao($contexto, static function (Conexao $banco) use ($item): array|string {
            $sql = "UPDATE T014 SET T014_D009_Id = 0, T014_T008_Id = 0 WHERE T014_Id = " . Literal::texto($item);
            if ($banco->executar($sql) === false) {
                return Nota::FALHA;
            }
            return array(array('U', 'T014', $item, array('T014_D009_Id' => array(null, '0'), 'T014_T008_Id' => array(null, '0'))));
        });
    }

    /**
     * @param array{fornecedor: string, chave: string, tipo: string, cfop: string} $cab
     * @param list<array<string, mixed>> $itens
     * @return list<array{0: string, 1: string, 2: string, 3: array<string, array{0: mixed, 1: mixed}>}>|string
     */
    private static function lancarOc(Conexao $banco, Contexto $contexto, string $nota, array $cab, array $itens): array|string
    {
        if ($cab['tipo'] === '2' && $banco->executar("UPDATE T013 SET T013_Flag_Calcular = 'N', T013_Flag_Validacoes = 'N' WHERE T013_Id = " . Literal::texto($nota)) === false) {
            return Nota::FALHA;
        }
        $auditorias = array();
        $ordens = array();
        foreach ($itens as $item) {
            $oc = (string) ($item['T225_Id'] ?? '');
            $extensao = (string) ($item['T225A_Id'] ?? '');
            if (!ctype_digit($oc)) {
                continue;
            }
            $ligou = false;
            if ($cab['chave'] !== '') {
                $ja = self::jaNaNota($banco, $contexto, $nota, (string) ($item['T225_D009_Id'] ?? ''), 'T014_T225_Id');
                if (is_string($ja)) {
                    return $ja;
                }
                $restante = (float) ($item['T225A_Quantidade_Recebida'] ?? 0);
                foreach ($ja as $existente) {
                    if ($restante <= 0) {
                        continue;
                    }
                    $sql = 'UPDATE T014 SET T014_T225_Id = ' . Literal::texto($oc) . ", T014_Flag_Divergencia = 'N' WHERE T014_Id = " . Literal::texto((string) $existente['T014_Id']);
                    if ($banco->executar($sql) === false) {
                        return Nota::FALHA;
                    }
                    $restante -= (float) ($existente['T014_Quantidade'] ?? 0);
                    $ligou = true;
                }
            }
            if (!$ligou) {
                $id = self::inserirItem($banco, array(
                    'T014_C004_Id' => (string) ($item['T224_C004_Id'] ?? $contexto->empresa),
                    'T014_T013_Id' => $nota,
                    'T014_D006_Id' => $cab['cfop'],
                    'T014_D009_Id' => (string) ($item['T225_D009_Id'] ?? ''),
                    'T014_T225_Id' => $oc,
                    'T014_Codigo_Produto' => (string) ($item['D001_Codigo_Produto'] ?? ''),
                    'T014_Codigo_Produto_Fornecedor' => (string) ($item['D083_Codigo_Produto_Fornecedor'] ?? ''),
                    'T014_Descricao_Produto' => (string) ($item['D001_Descricao_Produto'] ?? ''),
                    'T014_Quantidade' => (string) ($item['T225A_Quantidade_Recebida'] ?? ''),
                    'T014_Valor_Custo_Unitario' => (string) ($item['T225_Valor_Preco_Unitario'] ?? ''),
                    'T014_Classificacao_Fiscal' => (string) ($item['D005_Classificacao_Fiscal'] ?? ''),
                    'T014_Unidade' => ' ',
                ));
                if ($id === null) {
                    return Nota::FALHA;
                }
                $auditorias[] = array('I', 'T014', $id, array('T014_T225_Id' => array(null, $oc)));
            }
            if (ctype_digit($extensao) && $banco->executar('UPDATE T225A SET T225A_Quantidade_Recebida = 0 WHERE T225A_Id = ' . Literal::texto($extensao)) === false) {
                return Nota::FALHA;
            }
            if ($banco->executar("UPDATE T225 SET T225_Flag_Autorizado = 'S' WHERE T225_Id = " . Literal::texto($oc)) === false) {
                return Nota::FALHA;
            }
            $ordem = (string) ($item['T224_Id'] ?? '');
            if (ctype_digit($ordem)) {
                $ordens[$ordem] = $ordem;
            }
        }
        foreach ($ordens as $ordem) {
            if ($banco->executar('CALL T224_Gravar_Totalizacao_3(' . $ordem . ')') === false) {
                return Nota::FALHA;
            }
        }
        return $auditorias;
    }

    /**
     * @param array{fornecedor: string, chave: string, tipo: string, cfop: string} $cab
     * @param list<array<string, mixed>> $itens
     * @return list<array{0: string, 1: string, 2: string, 3: array<string, array{0: mixed, 1: mixed}>}>|string
     */
    private static function lancarOs(Conexao $banco, Contexto $contexto, string $nota, array $cab, array $itens): array|string
    {
        if ($cab['tipo'] === '2' && $banco->executar("UPDATE T013 SET T013_Flag_Calcular = 'N', T013_Flag_Validacoes = 'N' WHERE T013_Id = " . Literal::texto($nota)) === false) {
            return Nota::FALHA;
        }
        $auditorias = array();
        foreach ($itens as $item) {
            $os = (string) ($item['T129_Id'] ?? '');
            if (!ctype_digit($os)) {
                continue;
            }
            $ligou = false;
            if ($cab['chave'] !== '') {
                $ja = self::jaNaNota($banco, $contexto, $nota, (string) ($item['T129_D009_Id'] ?? ''), 'T014_T129_Id');
                if (is_string($ja)) {
                    return $ja;
                }
                $existente = $ja[0] ?? null;
                if (is_array($existente) && $banco->executar('UPDATE T014 SET T014_T129_Id = ' . Literal::texto($os) . ' WHERE T014_Id = ' . Literal::texto((string) ($existente['T014_Id'] ?? ''))) === false) {
                    return Nota::FALHA;
                }
                $ligou = is_array($existente);
            }
            if (!$ligou) {
                $id = self::inserirItem($banco, array(
                    'T014_C004_Id' => (string) ($item['T128_C004_Id'] ?? $contexto->empresa),
                    'T014_T013_Id' => $nota,
                    'T014_D006_Id' => $cab['cfop'],
                    'T014_D009_Id' => (string) ($item['T129_D009_Id'] ?? ''),
                    'T014_T129_Id' => $os,
                    'T014_Codigo_Produto' => (string) ($item['D001_Codigo_Produto'] ?? ''),
                    'T014_Codigo_Produto_Fornecedor' => (string) ($item['D083_Codigo_Produto_Fornecedor'] ?? ''),
                    'T014_Descricao_Produto' => (string) ($item['D001_Descricao_Produto'] ?? ''),
                    'T014_Quantidade' => (string) ($item['T129_Quantidade_Recebida'] ?? ''),
                    'T014_Valor_Custo_Unitario' => (string) ($item['T129_Valor_Custo_Unitario'] ?? ''),
                    'T014_Aliquota_IPI' => (string) ($item['T129_Aliquota_IPI'] ?? ''),
                    'T014_Aliquota_ICMS' => (string) ($item['T129_Aliquota_ICMS'] ?? ''),
                    'T014_Classificacao_Fiscal' => (string) ($item['D005_Classificacao_Fiscal'] ?? ''),
                    'T014_Unidade' => ' ',
                ));
                if ($id === null) {
                    return Nota::FALHA;
                }
                if ($banco->executar("CALL T014_Gravar_Totalizacao('" . $id . "')") === false) {
                    return Nota::FALHA;
                }
                $auditorias[] = array('I', 'T014', $id, array('T014_T129_Id' => array(null, $os)));
            }
            if ($banco->executar('UPDATE T129 SET T129_Quantidade_Recebida = 0 WHERE T129_Id = ' . Literal::texto($os)) === false) {
                return Nota::FALHA;
            }
            $ordem = (string) ($item['T128_Id'] ?? '');
            if (ctype_digit($ordem) && $banco->executar("CALL T128_Gravar_Totalizacao('" . $ordem . "')") === false) {
                return Nota::FALHA;
            }
        }
        return $auditorias;
    }

    /**
     * @param array{fornecedor: string, chave: string, tipo: string, cfop: string} $cab
     * @param list<array<string, mixed>> $itens
     * @return list<array{0: string, 1: string, 2: string, 3: array<string, array{0: mixed, 1: mixed}>}>|string
     */
    private static function lancarNf(Conexao $banco, Contexto $contexto, string $nota, array $cab, array $itens): array|string
    {
        if ($cab['tipo'] === '2' && $banco->executar("UPDATE T013 SET T013_Flag_Calcular = 'N', T013_Flag_Validacoes = 'N' WHERE T013_Id = " . Literal::texto($nota)) === false) {
            return Nota::FALHA;
        }
        $auditorias = array();
        foreach ($itens as $item) {
            $origem = (string) ($item['T008_Id'] ?? '');
            if (!ctype_digit($origem)) {
                continue;
            }
            $ncm = (string) ($item['T008_Classificacao_Fiscal'] ?? '');
            if ($ncm === '') {
                $consulta = Nota::linhas($banco, "SELECT 'fx_ncm' AS fx_origem, D005_Classificacao_Fiscal FROM D009"
                    . ' LEFT JOIN D001 ON D001_Id = D009_D001_Id LEFT JOIN D002 ON D002_Id = D001_D002_Id'
                    . ' LEFT JOIN T025 ON T025_D002_Id = D002_Id AND T025_D015_Id = D001_D015_Id'
                    . ' LEFT JOIN D005 ON D005_Id = T025_D005_Id WHERE D009_Id = ' . (int) ($item['T008_D009_Id'] ?? 0));
                $ncm = (string) ($consulta[0]['D005_Classificacao_Fiscal'] ?? '');
            }
            $id = self::inserirItem($banco, array(
                'T014_T013_Id' => $nota,
                'T014_T008_Id' => $origem,
                'T014_D009_Id' => (string) ($item['T008_D009_Id'] ?? ''),
                'T014_C004_Id' => (string) ($item['T008_C004_Id'] ?? $contexto->empresa),
                'T014_D005_Id' => (string) ($item['T008_D005_Id'] ?? ''),
                'T014_D006_Id' => $cab['cfop'],
                'T014_Quantidade' => (string) ($item['T086_Quantidade'] ?? ''),
                'T014_Valor_Custo_Unitario' => (string) ($item['T008_Valor_Preco_Unitario'] ?? ''),
                'T014_Valor_Unitario_Desp_Nota_Origem' => (string) ($item['T008_Valor_Despesas_Unitario'] ?? ''),
                'T014_Aliquota_IPI' => (string) ($item['T008_Aliquota_IPI'] ?? ''),
                'T014_Percentual_Reducao_IPI' => (string) ($item['T008_Percentual_Reducao_IPI'] ?? ''),
                'T014_Aliquota_ICMS' => (string) ($item['T008_Aliquota_ICMS'] ?? ''),
                'T014_Percentual_Reducao_ICMS' => (string) ($item['T008_Percentual_Reducao_ICMS'] ?? ''),
                'T014_Descricao_Produto' => (string) ($item['T008_Descricao_Produto'] ?? ''),
                'T014_Codigo_Produto' => (string) ($item['T008_Codigo_Produto'] ?? ''),
                'T014_Classificacao_Fiscal' => $ncm,
            ));
            if ($id === null || $banco->executar("CALL T014_Gravar_Totalizacao('" . $id . "')") === false) {
                return Nota::FALHA;
            }
            $auditorias[] = array('I', 'T014', $id, array('T014_T008_Id' => array(null, $origem)));
        }
        if ($banco->executar('DELETE FROM T086 WHERE T086_T013_Id = ' . Literal::texto($nota)) === false) {
            return Nota::FALHA;
        }
        return $auditorias;
    }

    /** @param array<string, string> $campos */
    private static function inserirItem(Conexao $banco, array $campos): ?string
    {
        $valores = array();
        foreach ($campos as $valor) {
            $valores[] = Literal::texto($valor);
        }
        $id = $banco->executar('INSERT INTO T014 (' . implode(', ', array_keys($campos)) . ') VALUES (' . implode(', ', $valores) . ')');
        return $id === false || $id === '' ? null : (string) $id;
    }

    /**
     * @return list<array<string, mixed>>|string
     */
    private static function jaNaNota(Conexao $banco, Contexto $contexto, string $nota, string $produto, string $coluna): array|string
    {
        if (!ctype_digit($produto)) {
            return array();
        }
        $linhas = $banco->consultar("SELECT 'fx_itens_ja' AS fx_origem, T014_Id, T014_Quantidade FROM T014"
            . ' WHERE T014_T013_Id = ' . $nota . ' AND T014_D009_Id = ' . $produto
            . ' AND (' . $coluna . ' <= 0 OR ' . $coluna . ' IS NULL) AND T014_C004_Id = ' . $contexto->empresa);
        return is_array($linhas) ? $linhas : Nota::FALHA;
    }

    /**
     * @return array{fornecedor: string, chave: string, tipo: string, cfop: string}|string
     */
    private static function cabecalho(Contexto $contexto, string $nota): array|string
    {
        if (!$contexto->pode(189)) {
            return Nota::SEM_PERMISSAO;
        }
        if ($contexto->banco === null || !ctype_digit($nota)) {
            return Nota::NAO_ENCONTRADA;
        }
        $linhas = $contexto->banco->consultar("SELECT 'fx_itens_cab' AS fx_origem, T013_Flag_Travar_Nota, T013_Flag_Cancelada,"
            . ' T013_Chave_Acesso_Nfe, T013_Tipo, T013_D006_Id, T013_D024_Id FROM T013 WHERE T013_Id = ' . $nota
            . ' AND T013_C004_Id = ' . $contexto->empresa);
        $notaLinha = is_array($linhas) ? ($linhas[0] ?? null) : null;
        if (!is_array($notaLinha)) {
            return Nota::NAO_ENCONTRADA;
        }
        if (($notaLinha['T013_Flag_Cancelada'] ?? '') === 'S') {
            return Nota::CANCELADA;
        }
        if (($notaLinha['T013_Flag_Travar_Nota'] ?? '') === 'S') {
            return self::FINALIZADA;
        }
        $fornecedor = (string) ($notaLinha['T013_D024_Id'] ?? '');
        if (!ctype_digit($fornecedor)) {
            return Nota::NAO_ENCONTRADA;
        }
        return array(
            'fornecedor' => $fornecedor,
            'chave' => trim((string) ($notaLinha['T013_Chave_Acesso_Nfe'] ?? '')),
            'tipo' => (string) ($notaLinha['T013_Tipo'] ?? ''),
            'cfop' => (string) ($notaLinha['T013_D006_Id'] ?? ''),
        );
    }

    /** @return array<string, mixed>|string */
    private static function itemDaNota(Contexto $contexto, string $nota, string $item, string $marca): array|string
    {
        if (!$contexto->pode(189)) {
            return Nota::SEM_PERMISSAO;
        }
        if ($contexto->banco === null || !ctype_digit($item) || !ctype_digit($nota)) {
            return Nota::NAO_ENCONTRADA;
        }
        $linhas = $contexto->banco->consultar("SELECT '" . $marca . "' AS fx_origem, T014.*, T013_Flag_Travar_Nota, T013_Flag_Cancelada"
            . ' FROM T014 JOIN T013 ON T013_Id = T014_T013_Id WHERE T014_Id = ' . $item
            . ' AND T014_T013_Id = ' . $nota . ' AND T013_C004_Id = ' . $contexto->empresa);
        $linha = is_array($linhas) ? ($linhas[0] ?? null) : null;
        if (!is_array($linha)) {
            return Nota::NAO_ENCONTRADA;
        }
        if (($linha['T013_Flag_Cancelada'] ?? '') === 'S') {
            return Nota::CANCELADA;
        }
        return $linha;
    }

    /** @param array{fornecedor: string, chave: string, tipo: string, cfop: string} $cab */
    private static function filtroOc(Contexto $contexto, array $cab): string
    {
        return ' FROM T225 LEFT JOIN T224 ON T224_Id = T225_T224_Id LEFT JOIN T225A ON T225A_T225_Id = T225_Id'
            . ' LEFT JOIN T014 ON T014_T225_Id = T225_Id' . self::whereOc($contexto, $cab);
    }

    /** @param array{fornecedor: string, chave: string, tipo: string, cfop: string} $cab */
    private static function whereOc(Contexto $contexto, array $cab): string
    {
        return ' WHERE T224_C004_Id = ' . $contexto->empresa . " AND T225_Flag_Cancelada != 'S'"
            . ' AND T224_D024_Id = ' . $cab['fornecedor']
            . ' AND IFNULL(T225_Quantidade_Pendente_3(T225_Id),0) > 0'
            . ' AND T224_Data_Emissao >= DATE_SUB(CURRENT_DATE(), INTERVAL 6 MONTH)'
            . " AND (T014_T225_Id IS NULL OR T014_T225_Id = '')";
    }

    /** @param array{fornecedor: string, chave: string, tipo: string, cfop: string} $cab */
    private static function filtroOs(Contexto $contexto, array $cab): string
    {
        return ' FROM T129 LEFT JOIN T128 ON T128_Id = T129_T128_Id' . self::whereOs($contexto, $cab);
    }

    /** @param array{fornecedor: string, chave: string, tipo: string, cfop: string} $cab */
    private static function whereOs(Contexto $contexto, array $cab): string
    {
        return ' WHERE T128_C004_Id = ' . $contexto->empresa . " AND T129_Flag_Cancelada != 'S'"
            . ' AND IFNULL(T129_Quantidade_Pendente_3(T129_Id),0) > 0 AND T128_D024_Id = ' . $cab['fornecedor']
            . ' AND T128_Data_Emissao >= DATE_SUB(CURRENT_DATE(), INTERVAL 6 MONTH)'
            . " AND T128_Flag_Estoque_Processado = 'S'";
    }

    /** @return list<array<string, mixed>> */
    private static function linhas(Contexto $contexto, string $sql): array
    {
        return Nota::linhas($contexto->banco, $sql);
    }

    /**
     * @param callable(Conexao): (list<array{0: string, 1: string, 2: string, 3: array<string, array{0: mixed, 1: mixed}>}>|string) $passos
     * @return array{ok: bool, geral?: string}
     */
    private static function transacao(Contexto $contexto, callable $passos): array
    {
        $banco = $contexto->banco;
        if ($banco === null || !$banco->iniciar()) {
            return self::erro(Nota::FALHA);
        }
        try {
            $auditorias = $passos($banco);
        } catch (\RuntimeException) {
            $auditorias = Nota::LEITURA;
        }
        if (is_string($auditorias)) {
            $banco->desfazer();
            return self::erro($auditorias);
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return self::erro(Nota::FALHA);
        }
        foreach ($auditorias as [$acao, $tabela, $id, $alterados]) {
            $registro = Auditoria::sql($acao, $tabela, $id, $alterados, $acao . ' ' . $tabela, $contexto->usuario, $contexto->ip);
            if ($registro !== '') {
                $banco->executar($registro);
            }
        }
        return array('ok' => true);
    }

    /** @return array{ok: false, geral: string} */
    private static function erro(string $mensagem): array
    {
        return array('ok' => false, 'geral' => $mensagem);
    }

    private static function numero(string $valor): float
    {
        $limpo = str_replace(',', '.', trim($valor));
        return is_numeric($limpo) ? (float) $limpo : 0.0;
    }

    private static function gravarNumero(string $valor): string
    {
        $limpo = str_replace(',', '.', trim($valor));
        return is_numeric($limpo) ? $limpo : '0';
    }
}
