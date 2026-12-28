<?php

namespace Fx\Prog\Est\Comprasemergencia;

use Fx\Framework\Contexto;
use Fx\Prog\Est\Cotacaoprodutos\Itens;
use Fx\Prog\Est\Cotacoes\Gerar;
use Fx\Prog\Est\Emergencia\Escrita;
use Fx\Prog\Est\Ordemprodutos\Itens as ItensDaOrdem;

/**
 * O botão Gerar O.C. da aba Comprar (src/hardness3/prog/est/est009/grid.php:2178 e 2239): uma OC por
 * fornecedor com os itens marcados (grid_func-ajax.php:876-1043) ou os itens numa OC que já existe
 * (grid_func-ajax.php:1212 e EST015::adicionarProdutosOrdemCompra, EST015.php:9686).
 *
 * A primeira cotação do fornecedor vira OC por Cotacoes\Gerar; as outras entram nela, na mesma transação.
 * Como lá, ficam de fora o snapshot T225A (EST015.php:9900) e o reprocessaOCPedidos (10007): a
 * T006_Quantidade_OC do pedido só muda no processo automático do Hardness.
 */
final class Ordem
{
    public const NENHUM = 'Nenhum produto foi selecionado';
    public const SEM_FORNECEDOR = 'Existe um produto sem fornecedor.';
    public const SEM_FORNECEDORES = 'Existem %d produtos sem fornecedor.';
    public const FORNECEDORES = 'Foram selecionados produtos de fornecedores diferentes';
    public const OUTRO_FORNECEDOR = 'O fornecedor da ordem de compra informada é diferente do fornecedor dos produtos cotados';
    public const NAO_PENDENTE = 'A ordem de compra informada deve estar pendente para adicionar novos produtos';
    public const NAO_ACHADA = 'A ordem de compra informada não foi encontrada';
    public const QUANTIDADE = 'Atenção, os itens abaixo estão com a quantidade na cotação MAIOR que a quantidade necessária para o pedido:';

    /** As colunas que a T225 copia da T219 com o mesmo nome (EST015.php:9738-9893). */
    private const IGUAIS = array(
        'Codigo_Substituto', 'Item', 'D037_Id', 'D005_Id', 'D006_Id', 'D009_Id', 'Codigo_Produto', 'Marca', 'Descricao_Produto', 'Quantidade',
        'Valor_Preco_Bruto', 'Valor_Custo_Unitario', 'Valor_Preco_Unitario', 'Valor_Preco_Original_Bruto', 'Percentual_Desconto_Bruto', 'IPV',
        'C004_Id', 'Numero_Pedido_Compra', 'Item_Pedido_Compra', 'Aliquota_IPI', 'Aliquota_ICMS', 'Percentual_Reducao_ICMS',
        'Percentual_Reducao_ICMS_ST', 'ST_VA', 'Flag_ST', 'Flag_Situacao_Tributaria', 'ICMS_Inter_Estadual', 'ST_ICMS_Interno',
        'Flag_Isento_PIS', 'Aliquota_PIS', 'Situacao_Tributaria_PIS', 'Flag_Isento_COFINS', 'Aliquota_COFINS', 'Flag_Preco_Especial',
        'Situacao_Tributaria_COFINS', 'Situacao_Tributaria_IPI', 'D059_Id', 'Percentual_Desconto', 'Liberou_Alcada_Saldo_Futuro', 'T075_Id',
        'T206_Id', 'Cubagem_Unitaria', 'Total_Cubagem', 'Peso_Bruto', 'Peso_Bruto_Total', 'Peso_Unitario', 'Peso_Total',
        'Valor_Trib_Transparencia', 'Percentual_Trib_Transparencia', 'Flag_Pre_Cadastro', 'D144_Id', 'Observacao_Entrega', 'Observacao',
        'Flag_Origem_Produto', 'Valor_Preco_Venda_Negociado', 'Valor_Preco_Venda', 'Percentual_Frete', 'Percentual_Financeiro',
        'D006_Id_Info', 'D005_Id_Info', 'Percentual_ST',
    );

    /** @return array{ok: bool, geral?: string, confirmar?: string, chave?: string, abrir?: array{chave: string, titulo: string, rota: string}} */
    public static function executar(Contexto $contexto, string $confirmado, string $ordem = ''): array
    {
        $ordem = trim($ordem);
        $linhas = $contexto->banco?->consultar(Escrita::comColunas(
            Grade::comprar($contexto),
            "'fx_oc_itens' AS fx_origem, T006_Id, T219_Id, T218_Id, T218_D024_Id AS D024_Id,"
            . ' (SELECT Escolhido.D024_Nome_Empresa FROM D024 AS Escolhido WHERE Escolhido.D024_Id = T218_D024_Id) AS D024_Nome_Empresa,'
            . ' T219_Quantidade, ' . Escrita::FALTA . ' AS Falta, T006_T005_Id, T006_Codigo_Produto, T006_Descricao_Produto',
            "T006_T219_Id > 0 AND T219_Flag_Comprar = 'S'"
        )) ?? false;
        if ($linhas === false) {
            return self::erro(Escrita::LEITURA);
        }
        if ($linhas === array()) {
            return self::erro(self::NENHUM);
        }
        $fornecedores = array();
        $sem = 0;
        foreach ($linhas as $linha) {
            $id = (int) ($linha['D024_Id'] ?? 0);
            $sem += $id <= 0 ? 1 : 0;
            $fornecedores[$id]['nome'] = (string) ($linha['D024_Nome_Empresa'] ?? '');
            $fornecedores[$id]['total'] = ($fornecedores[$id]['total'] ?? 0) + 1;
            $fornecedores[$id]['cotacoes'][(int) $linha['T218_Id']] = (int) $linha['T218_Id'];
            $fornecedores[$id]['itens'][(int) $linha['T219_Id']] = (int) $linha['T219_Id'];
        }
        if ($sem > 0) {
            return self::erro($sem === 1 ? self::SEM_FORNECEDOR : sprintf(self::SEM_FORNECEDORES, $sem));
        }
        if ($ordem !== '' && count($fornecedores) > 1) {
            return self::erro(self::FORNECEDORES);
        }
        if ($ordem !== '' && !ctype_digit($ordem)) {
            return self::erro(self::NAO_ACHADA);
        }
        if ($confirmado !== 'S') {
            return array('ok' => false, 'confirmar' => self::pergunta($fornecedores, $ordem) . self::quantidade($contexto, $linhas));
        }
        if (!$contexto->banco->iniciar()) {
            return self::erro(Itens::FALHA);
        }
        $resposta = $ordem === '' ? self::gerar($contexto, $fornecedores) : self::adicionar($contexto, $ordem, $fornecedores);
        if ($resposta['ok'] && !$contexto->banco->confirmar()) {
            $resposta = self::erro(Itens::FALHA);
        }
        if (!$resposta['ok']) {
            $contexto->banco->desfazer();
        }
        return $resposta;
    }

    /** @param array<int, array{nome: string, total: int, cotacoes: array<int, int>, itens: array<int, int>}> $fornecedores */
    private static function gerar(Contexto $contexto, array $fornecedores): array
    {
        $dentro = clone $contexto;
        $dentro->banco = new DentroDaTransacao($contexto->banco);
        $ordens = array();
        foreach ($fornecedores as $fornecedor) {
            $cotacoes = array_values($fornecedor['cotacoes']);
            $resposta = Gerar::executar($dentro, (string) array_shift($cotacoes), array('confirmado' => 'S'));
            if (($resposta['ok'] ?? false) !== true) {
                return self::erro((string) ($resposta['geral'] ?? Itens::FALHA));
            }
            $ordem = (string) ($resposta['abrir']['chave'] ?? '');
            $erro = $cotacoes === array() ? null : self::juntar($contexto, $ordem, implode(', ', $cotacoes));
            // As OCs de uma geração têm o mesmo grupo (est009/grid_func-ajax.php:1028).
            if ($erro === null && $ordens !== array() && $contexto->banco->executar(
                'UPDATE T224 AS nova JOIN T224 AS primeira ON primeira.T224_Id = ' . (int) $ordens[0]
                . ' SET nova.T224_Grupo = primeira.T224_Grupo WHERE nova.T224_Id = ' . (int) $ordem
            ) === false) {
                $erro = Itens::FALHA;
            }
            if ($erro !== null) {
                return self::erro($erro);
            }
            $ordens[] = $ordem;
        }
        return self::aberta($ordens[0], count($ordens) > 1 ? 'Ordens de compra geradas com sucesso: ' . implode(', ', $ordens) : '');
    }

    /** As outras cotações do fornecedor na OC da primeira (EST015.php:1477-1500, 1978, 2085 e 2137). */
    private static function juntar(Contexto $contexto, string $ordem, string $cotacoes): ?string
    {
        return self::incluir($contexto, $ordem, 'T219_T218_Id IN (' . $cotacoes . ')', true, array(
            "UPDATE T218 SET T218_Flag_Perdido = 'F' WHERE T218_Id IN (" . $cotacoes . ')',
            'INSERT INTO T226 (T226_T224_Id, T226_D031_Id, T226_Numero_Parcela, T226_Prazos_Dias, T226_Data_Vencimento, T226_Valor_Parcela)'
                . ' SELECT ' . $ordem . ', T220_D031_Id, T220_Numero_Parcela, T220_Prazos_Dias, T220_Data_Vencimento, T220_Valor_Parcela'
                . ' FROM T220 WHERE T220_T218_Id IN (' . $cotacoes . ')',
            "UPDATE T224 SET T224_Prazos_Pagamentos = (SELECT GROUP_CONCAT(T226_Prazos_Dias ORDER BY T226_Id SEPARATOR '/') FROM T226 WHERE T226_T224_Id = " . $ordem . ')'
                . ' WHERE T224_Id = ' . $ordem . ' AND EXISTS (SELECT 1 FROM T226 WHERE T226_T224_Id = ' . $ordem . ')',
            'INSERT INTO T230 (T230_T224_Id, T230_T223_Id, T230_D110_Id, T230_D112_Id, T230_Titulo, T230_Descricao, T230_Tempo_Estimado, T230_Quantidade,'
                . ' T230_Valor_Unitario, T230_Valor_Total, T230_Hora_Inicio, T230_Hora_Fim, T230_Status, T230_T225_Id, T230_D116_Id)'
                . ' SELECT ' . $ordem . ', T223_Id, T223_D110_Id, T223_D112_Id, T223_Titulo, T223_Descricao, T223_Tempo_Estimado, 1, T223_Valor_Unitario,'
                . " T223_Valor_Unitario, T223_Hora_Inicio, T223_Hora_Fim, 'P', T225_Id, T223_D116_Id"
                . ' FROM T223 JOIN T225 ON T225_T219_Id = T223_T219_Id AND T225_T224_Id = ' . $ordem . ' WHERE T223_T218_Id IN (' . $cotacoes . ')',
            'INSERT INTO T204 (T204_T225_Id, T204_Descricao, T204_Observacao, T204_Valor_Unitario)'
                . ' SELECT T225_Id, T202_Descricao, T202_Observacao, T202_Valor_Unitario FROM T202 JOIN T219 ON T219_Id = T202_T219_Id'
                . ' JOIN T225 ON T225_T219_Id = T219_Id AND T225_T224_Id = ' . $ordem . ' WHERE T219_T218_Id IN (' . $cotacoes . ')',
            'UPDATE T222 SET T222_T224_Id = ' . $ordem . ' WHERE T222_T218_Id IN (' . $cotacoes . ')',
        ));
    }

    /** @param array<int, array{itens: array<int, int>}> $fornecedores */
    private static function adicionar(Contexto $contexto, string $ordem, array $fornecedores): array
    {
        $existente = $contexto->banco->consultar(
            "SELECT 'fx_oc_existente' AS fx_origem, T224_Flag_Status, T224_D024_Id FROM T224 WHERE T224_Id = ? AND T224_C004_Id = ? FOR UPDATE",
            array($ordem, $contexto->empresa)
        );
        if ($existente === false) {
            return self::erro(Escrita::LEITURA);
        }
        if ($existente === array()) {
            return self::erro(self::NAO_ACHADA);
        }
        if (!in_array((string) ($existente[0]['T224_Flag_Status'] ?? ''), array('', '0', '2'), true)) {
            return self::erro(self::NAO_PENDENTE);
        }
        if ((int) ($existente[0]['T224_D024_Id'] ?? 0) !== array_key_first($fornecedores)) {
            return self::erro(self::OUTRO_FORNECEDOR);
        }
        $itens = implode(', ', current($fornecedores)['itens']);
        $erro = self::incluir($contexto, $ordem, 'T219_Id IN (' . $itens . ')', false);
        return $erro === null ? self::aberta($ordem, 'Produto(s) incluido(s) com sucesso') : self::erro($erro);
    }

    /**
     * Confere e põe os itens marcados na OC. O orçamento sem pedido só barra a geração (EST015.php:1291),
     * não a inclusão numa OC que já existe (9686-9735).
     *
     * @param list<string> $passos o que grava depois dos itens e antes de totalizar
     */
    private static function incluir(Contexto $contexto, string $ordem, string $onde, bool $gerando, array $passos = array()): ?string
    {
        $banco = $contexto->banco;
        $onde .= " AND T219_Flag_Comprar = 'S' AND T219_Quantidade > 0 AND NOT EXISTS (SELECT 1 FROM T225 AS ja WHERE ja.T225_T219_Id = T219_Id)";
        $itens = $banco->consultar(
            "SELECT 'fx_oc_incluir' AS fx_origem, T219_Id, T219_T218_Id, T219_Codigo_Produto, T219_D006_Id, T219_D005_Id, T219_Flag_Origem_Produto,"
            . ' D001_Flag_Pre_Cadastro, D009_Quantidade_Estoque_Liquido, T219_T004_Id, T219_T006_Id, T006_T219_Id FROM T219'
            . ' LEFT JOIN T006 ON T006_Id = T219_T006_Id LEFT JOIN D009 ON D009_Id = T219_D009_Id'
            . ' LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id WHERE ' . $onde
        );
        if ($itens === false) {
            return Escrita::LEITURA;
        }
        if ($itens === array()) {
            return self::NENHUM;
        }
        $recusa = self::recusa($contexto, $itens, $gerando);
        if ($recusa !== null) {
            return $recusa;
        }
        $ids = implode(', ', array_map(static fn (array $item): int => (int) $item['T219_Id'], $itens));
        $iguais = static fn (string $tabela): string => implode(', ', array_map(static fn (string $coluna): string => $tabela . '_' . $coluna, self::IGUAIS));
        array_unshift(
            $passos,
            'INSERT INTO T225 (T225_T224_Id, T225_T219_Id, T225_Classificacao_Fiscal, T225_Valor_Preco_Sem_Desconto_Unitario, T225_Valor_Preco_Original,'
                . ' T225_Quantidade_Estoque, T225_Valor_ICMS_Substituicao_Retencao, ' . $iguais('T225') . ')'
                . ' SELECT ' . $ordem . ', T219_Id, D005_Classificacao_Fiscal, T219_Valor_Preco_Unitario,'
                . ' IF(T219_Valor_Preco_Original > 0, T219_Valor_Preco_Original, T219_Valor_Preco_Sem_Desconto_Unitario),'
                . ' ' . ItensDaOrdem::saldo('T219_Id', $itens) . ', T219_Valor_ST, '
                // A T219 guarda 25 caracteres e a T225, 18.
                . str_replace('T219_Codigo_Substituto', 'LEFT(T219_Codigo_Substituto, 18)', $iguais('T219'))
                . ' FROM T219 LEFT JOIN D005 ON D005_Id = T219_D005_Id WHERE T219_Id IN (' . $ids . ')',
            "UPDATE T219 SET T219_Flag_Comprar = 'N' WHERE T219_Id IN (" . $ids . ')'
        );
        foreach ($passos as $sql) {
            if ($banco->executar($sql) === false) {
                return Itens::FALHA;
            }
        }
        $novos = $banco->consultar("SELECT 'fx_oc_novos' AS fx_origem, T225_Id FROM T225 WHERE T225_T224_Id = " . $ordem . ' AND T225_T219_Id IN (' . $ids . ')');
        if ($novos === false || $novos === array()) {
            return Itens::FALHA;
        }
        foreach ($novos as $novo) {
            if ($banco->executar("CALL T225_Gravar_Totalizacao('" . (int) $novo['T225_Id'] . "')") === false) {
                return Itens::FALHA;
            }
        }
        return $banco->executar("CALL T224_Gravar_Totalizacao_3('" . $ordem . "')") === false ? Itens::FALHA : null;
    }

    /**
     * Orçamento sem pedido, pré-cadastro, CFOP, NCM e origem (EST015.php:1289-1324 e verificaDadosCotacao, 9555-9583).
     *
     * @param list<array<string, string>> $itens
     */
    private static function recusa(Contexto $contexto, array $itens, bool $gerando): ?string
    {
        $fiscal = array();
        foreach ($itens as $item) {
            $codigo = (string) ($item['T219_Codigo_Produto'] ?? '');
            if ($gerando && (int) ($item['T219_T004_Id'] ?? 0) > 0 && ((int) ($item['T219_T006_Id'] ?? 0) <= 0 || (int) ($item['T006_T219_Id'] ?? 0) <= 0)) {
                return Gerar::ORCAMENTO . ' (Item: ' . $codigo . ' - Cotação: ' . (string) ($item['T219_T218_Id'] ?? '') . ')';
            }
            if (($item['D001_Flag_Pre_Cadastro'] ?? '') === 'S' && $contexto->configuracao('permiteOrdemCompraProdutoPreCadastro') === 'N') {
                return Gerar::PRE;
            }
            $origem = (string) ($item['T219_Flag_Origem_Produto'] ?? '');
            $faltas = array_keys(array_filter(array(
                'está com a CFOP em branco' => (int) ($item['T219_D006_Id'] ?? 0) <= 0,
                'está com a NCM em branco' => (int) ($item['T219_D005_Id'] ?? 0) <= 0,
                'a origem da mercadoria não é valida' => !ctype_digit($origem) || (int) $origem > 8,
            )));
            if ($faltas !== array()) {
                $fiscal[] = $codigo . ' ' . implode(', ', $faltas) . '.';
            }
        }
        return $fiscal === array() ? null : implode(' ', $fiscal);
    }

    /** @param array<int, array{nome: string, total: int}> $fornecedores */
    private static function pergunta(array $fornecedores, string $ordem): string
    {
        $nomes = implode('; ', array_map(static fn (array $fornecedor): string => $fornecedor['nome'] . ' ' . $fornecedor['total'] . ' produto(s)', $fornecedores));
        if ($ordem !== '') {
            return 'Os produtos marcados serão incluídos na ordem de compra ' . $ordem . ': ' . $nomes;
        }
        return (count($fornecedores) > 1
            ? 'Serão geradas ' . count($fornecedores) . ' ordens de compra para os fornecedores: '
            : 'Será gerada uma ordem de compra para o fornecedor: ') . $nomes;
    }

    /** est009VerificarQuantidade (grid_func-ajax.php:937-990): só avisa, a pessoa pode continuar. */
    private static function quantidade(Contexto $contexto, array $linhas): string
    {
        if ($contexto->configuracao('avisarQtaCompradaMaiorNecessario') !== 'S') {
            return '';
        }
        usort($linhas, static fn (array $a, array $b): int => (int) ($a['T006_T005_Id'] ?? 0) <=> (int) ($b['T006_T005_Id'] ?? 0));
        $numero = static fn (mixed $valor): string => number_format((float) $valor, 2, ',', '.');
        $texto = '';
        foreach ($linhas as $linha) {
            if ((float) ($linha['T219_Quantidade'] ?? 0) > (float) ($linha['Falta'] ?? 0)) {
                $texto .= "\n\nPedido: " . $linha['T006_T005_Id'] . ' | Código ' . $linha['T006_Codigo_Produto'] . ' - ' . $linha['T006_Descricao_Produto']
                    . ":\n- Falta pedido : " . $numero($linha['Falta']) . ' / Quantidade cotação : ' . $numero($linha['T219_Quantidade']);
            }
        }
        return $texto === '' ? '' : "\n\n" . self::QUANTIDADE . $texto;
    }

    private static function aberta(string $ordem, string $geral): array
    {
        return array('ok' => true, 'chave' => $ordem, 'abrir' => array('chave' => $ordem, 'titulo' => 'Ordem de compra', 'rota' => '/fx/est/ordens/'))
            + ($geral === '' ? array() : array('geral' => $geral));
    }

    private static function erro(string $geral): array
    {
        return array('ok' => false, 'geral' => $geral);
    }
}
