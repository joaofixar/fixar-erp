<?php

namespace Fx\Prog\Est\Cotacoes;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Prog\Est\Cotacaoprodutos\Itens;
use Fx\Prog\Est\Ordemprodutos\Itens as ItensDaOrdem;

/**
 * Gerar a OC a partir dos itens marcados da cotação. A verificação é a do botão Gerar O.C.
 * (est015/grid_func-ajax.php:42-124) e a geração é a de EST015::gerarPedido (EST015.php:1268-2153),
 * para uma cotação. O item que já tem T225 fica de fora: é o "não comprar duas vezes".
 * Ficam de fora o snapshot T225A, processos, materiais, o veículo T231, os documentos e o
 * reprocessaOCPedidos (EST015.php:1512, 1607, 1868, 2114 e 2159).
 */
final class Gerar
{
    public const NENHUM = 'Não foi selecionado nenhum item para comprar.';
    public const PRE = 'Não é possível gerar OC para itens em pré-cadastro';
    public const CNPJ = 'CNPJ da empresa em branco';
    public const CPF = 'Cpf do cliente em branco';
    public const ORCAMENTO = 'A cotação está vinculada a um orçamento, é necessário a geração do pedido para gerar a ordem de compra';

    /** @return array{ok: bool, geral?: string, confirmar?: string, chave?: string, abrir?: array{chave: string, titulo: string, rota: string}} */
    public static function executar(Contexto $contexto, string $cotacao, array $dados): array
    {
        $ver = self::verificar($contexto, $cotacao);
        if (($ver['ok'] ?? false) !== true) {
            return $ver;
        }
        if (($dados['confirmado'] ?? '') !== 'S') {
            return array('ok' => false, 'confirmar' => (string) $ver['texto']);
        }
        $trava = self::trava($contexto, $cotacao);
        if ($trava !== null) {
            return array('ok' => false, 'geral' => $trava);
        }
        return self::gravar($contexto, $cotacao);
    }

    /**
     * est015VerificaGerarOC (grid_func-ajax.php:75-110): conta cotações e itens marcados, da empresa,
     * ainda sem OC. Com a C031 permiteOrdemCompraProdutoPreCadastro em N, recusa o pré-cadastro.
     *
     * @return array{ok: bool, geral?: string, texto?: string}
     */
    private static function verificar(Contexto $contexto, string $cotacao): array
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return array('ok' => false, 'geral' => Itens::FALHA);
        }
        if ($contexto->configuracao('permiteOrdemCompraProdutoPreCadastro') === 'N') {
            $pre = $banco->consultar("SELECT 'fx_pre_cadastro_oc' AS fx_origem, COUNT(DISTINCT T219_Id) AS pre FROM T219"
                . ' LEFT JOIN D009 ON D009_Id = T219_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id'
                . ' LEFT JOIN T225 ON T225_T219_Id = T219_Id'
                . " WHERE T219_T218_Id = ? AND T219_Flag_Comprar = 'S' AND T225_Id IS NULL AND D009_C004_Id = ? AND D001_Flag_Pre_Cadastro = 'S'", array($cotacao, $contexto->empresa));
            if ($pre === false) {
                return array('ok' => false, 'geral' => Itens::FALHA);
            }
            if ((int) ($pre[0]['pre'] ?? 0) > 0) {
                return array('ok' => false, 'geral' => self::PRE);
            }
        }
        $linhas = $banco->consultar("SELECT 'fx_verificar_oc' AS fx_origem, COUNT(DISTINCT T219_Id) AS itens, COUNT(DISTINCT T218_Id) AS ordens,"
            . ' GROUP_CONCAT(DISTINCT C007_Primeiro_Nome) AS compradores FROM T219'
            . ' LEFT JOIN T218 ON T218_Id = T219_T218_Id LEFT JOIN T225 ON T225_T219_Id = T219_Id'
            . ' LEFT JOIN D009 ON D009_Id = T219_D009_Id LEFT JOIN C007 ON C007_Id = T218_C007_Id_Vendedor_Interno'
            . " WHERE T219_T218_Id = ? AND T219_Flag_Comprar = 'S' AND T225_Id IS NULL AND D009_C004_Id = ?", array($cotacao, $contexto->empresa));
        if ($linhas === false) {
            return array('ok' => false, 'geral' => Itens::FALHA);
        }
        $row = $linhas[0] ?? array();
        if ((int) ($row['itens'] ?? 0) <= 0 || (int) ($row['ordens'] ?? 0) <= 0) {
            return array('ok' => false, 'geral' => self::NENHUM);
        }
        $texto = 'Serão geradas ' . (int) $row['ordens'] . ' ordens de compra para ' . (int) $row['itens'] . ' itens, dos compradores: ' . (string) ($row['compradores'] ?? '') . '. Deseja gerar as ordens de compra?';
        return array('ok' => true, 'texto' => $texto);
    }

    /** gerarPedido (EST015.php:1289-1336): orçamento sem pedido, pré-cadastro, CFOP, NCM, origem, CNPJ e CPF. */
    private static function trava(Contexto $contexto, string $cotacao): ?string
    {
        $banco = $contexto->banco;
        $vendas = $banco->consultar("SELECT 'fx_venda_oc' AS fx_origem, T219_Codigo_Produto, T219_T218_Id, IFNULL(T219_T006_Id, 0) AS T219_T006_Id,"
            . ' IFNULL(T219_T004_Id, 0) AS T219_T004_Id, IFNULL(T006_T219_Id, 0) AS T006_T219_Id FROM T219'
            . " LEFT JOIN T006 ON T006_Id = T219_T006_Id WHERE T219_Flag_Comprar = 'S' AND T219_T218_Id = ?", array($cotacao));
        if ($vendas === false) {
            return Itens::FALHA;
        }
        foreach ($vendas as $item) {
            if ((int) ($item['T219_T004_Id'] ?? 0) > 0 && ((int) ($item['T219_T006_Id'] ?? 0) <= 0 || (int) ($item['T006_T219_Id'] ?? 0) <= 0)) {
                return self::ORCAMENTO . ' (Item: ' . (string) ($item['T219_Codigo_Produto'] ?? '') . ' - Cotação: ' . (string) ($item['T219_T218_Id'] ?? '') . ')';
            }
        }
        if ($contexto->configuracao('permiteOrdemCompraProdutoPreCadastro') === 'N') {
            $pre = $banco->consultar("SELECT 'fx_pre_cadastro_oc' AS fx_origem, COUNT(*) AS pre FROM T219"
                . ' LEFT JOIN D009 ON D009_Id = T219_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id'
                . " WHERE T219_Flag_Comprar = 'S' AND D001_Flag_Pre_Cadastro = 'S' AND T219_T218_Id = ?", array($cotacao));
            if ($pre === false) {
                return Itens::FALHA;
            }
            if ((int) ($pre[0]['pre'] ?? 0) > 0) {
                return self::PRE;
            }
        }
        $fiscal = self::fiscal($banco->consultar("SELECT 'fx_fiscal_oc' AS fx_origem, T219_Codigo_Produto, IFNULL(T219_D006_Id, 0) AS T219_D006_Id,"
            . ' IFNULL(T219_D005_Id, 0) AS T219_D005_Id, T219_Flag_Origem_Produto FROM T219'
            . " WHERE T219_T218_Id = ? AND T219_Flag_Comprar = 'S'", array($cotacao)));
        if ($fiscal !== null) {
            return $fiscal;
        }
        $docs = $banco->consultar("SELECT 'fx_documento_oc' AS fx_origem, D024_Flag_Pessoa_Fisica_Juridica, D024_Cnpj, D024_Cpf"
            . ' FROM T218 LEFT JOIN D024 ON D024_Id = T218_D024_Id WHERE T218_Id = ?', array($cotacao));
        if ($docs === false) {
            return Itens::FALHA;
        }
        $doc = $docs[0] ?? array();
        if (($doc['D024_Flag_Pessoa_Fisica_Juridica'] ?? '') === 'J' && trim((string) ($doc['D024_Cnpj'] ?? '')) === '') {
            return self::CNPJ;
        }
        if (($doc['D024_Flag_Pessoa_Fisica_Juridica'] ?? '') === 'F' && trim((string) ($doc['D024_Cpf'] ?? '')) === '') {
            return self::CPF;
        }
        return null;
    }

    /** verificaDadosCotacao (EST015.php:9555-9583). */
    private static function fiscal(array|false $linhas): ?string
    {
        if ($linhas === false) {
            return Itens::FALHA;
        }
        $texto = '';
        foreach ($linhas as $item) {
            if (!isset($item['T219_Codigo_Produto'])) {
                continue;
            }
            $codigo = (string) $item['T219_Codigo_Produto'];
            $parte = '';
            if ((int) ($item['T219_D006_Id'] ?? 0) <= 0) {
                $parte = $codigo . ' está com a CFOP em branco';
            }
            if ((int) ($item['T219_D005_Id'] ?? 0) <= 0) {
                $parte = $parte === '' ? $codigo . ' está com a NCM em branco' : $parte . ', com a NCM em branco';
            }
            $origem = (string) ($item['T219_Flag_Origem_Produto'] ?? '');
            if (!ctype_digit($origem) || (int) $origem > 8) {
                $parte = $parte === '' ? $codigo . ' a origem da mercadoria não é valida' : $parte . ', e a origem da mercadoria não é valida';
            }
            if ($parte !== '') {
                $texto .= $parte . '. ';
            }
        }
        return $texto === '' ? null : trim($texto);
    }

    /** @return array{ok: bool, geral?: string, chave?: string, abrir?: array{chave: string, titulo: string, rota: string}} */
    private static function gravar(Contexto $contexto, string $cotacao): array
    {
        $banco = $contexto->banco;
        if (!$banco->iniciar()) {
            return array('ok' => false, 'geral' => Itens::FALHA);
        }
        $grupos = $banco->consultar('SELECT T224_Grupo FROM T224 ORDER BY T224_Grupo DESC LIMIT 1');
        $saldos = $banco->consultar("SELECT 'fx_saldo_oc' AS fx_origem, T219_Id, D009_Quantidade_Estoque_Liquido FROM T219 JOIN D009 ON D009_Id = T219_D009_Id WHERE T219_T218_Id = ?", array($cotacao));
        if ($grupos === false || $saldos === false) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => Itens::FALHA);
        }
        $grupo = (int) ($grupos[0]['T224_Grupo'] ?? 0) + 1;
        $id = $banco->executar(self::cabecalho($cotacao, $grupo));
        if ($id === false || !ctype_digit((string) $id)) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => Itens::FALHA);
        }
        $ordem = (string) $id;
        $passos = array(
            'INSERT INTO T224A (T224A_T224_Id, T224A_Hora_Emissao) VALUES (' . $ordem . ', CURTIME())',
            'INSERT INTO T228 (T228_T224_Id, T228_C007_Id, T228_Data, T228_Descricao, T228_Observacao) VALUES (' . $ordem . ', ' . $contexto->usuario . ', CURRENT_TIMESTAMP(), ' . Literal::texto('Pedido Gerado') . ", '')",
            "UPDATE T218 SET T218_Flag_Perdido = 'F' WHERE T218_Id = " . $cotacao,
            self::parcelas($ordem, $cotacao),
            'UPDATE T224 SET T224_Prazos_Pagamentos = (SELECT GROUP_CONCAT(T220_Prazos_Dias ORDER BY T220_Numero_Parcela SEPARATOR \'/\') FROM T220 WHERE T220_T218_Id = ' . $cotacao . ') WHERE T224_Id = ' . $ordem . ' AND EXISTS (SELECT 1 FROM T220 WHERE T220_T218_Id = ' . $cotacao . ')',
            self::itens($ordem, $cotacao, ItensDaOrdem::saldo('T219_Id', $saldos)),
            "UPDATE T219 SET T219_Flag_Comprar = 'N' WHERE T219_Id IN (SELECT T225_T219_Id FROM T225 WHERE T225_T224_Id = " . $ordem . ')',
            self::servicos($ordem, $cotacao),
            self::agregados($ordem),
            'UPDATE T222 SET T222_T224_Id = ' . $ordem . ' WHERE T222_T218_Id = ' . $cotacao,
        );
        foreach ($passos as $sql) {
            if ($banco->executar($sql) === false) {
                $banco->desfazer();
                return array('ok' => false, 'geral' => Itens::FALHA);
            }
        }
        $novos = $banco->consultar('SELECT T225_Id FROM T225 WHERE T225_T224_Id = ?', array($ordem));
        if ($novos === false) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => Itens::FALHA);
        }
        foreach ($novos as $item) {
            $itemId = (string) ($item['T225_Id'] ?? '');
            if (ctype_digit($itemId) && $banco->executar("CALL T225_Gravar_Totalizacao('" . $itemId . "')") === false) {
                $banco->desfazer();
                return array('ok' => false, 'geral' => Itens::FALHA);
            }
        }
        if ($banco->executar("CALL T224_Gravar_Totalizacao_3('" . $ordem . "')") === false || !$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => Itens::FALHA);
        }
        return array(
            'ok' => true,
            'chave' => $cotacao,
            'abrir' => array('chave' => $ordem, 'titulo' => 'Ordem de compra', 'rota' => '/fx/est/ordens/'),
        );
    }

    /** EST015.php:1352-1465. O grupo é o maior T224_Grupo mais um (1339-1342). */
    private static function cabecalho(string $cotacao, int $grupo): string
    {
        return 'INSERT INTO T224 (T224_T218_Id, T224_D013_Id, T224_D024_Id, T224_D021_Id, T224_C004_Id, T224_D006_Id,'
            . ' T224_C007_Id_Vendedor_Interno, T224_Observacao, T224_Observacao_Nota_Fiscal, T224_Flag_ACP, T224_Flag_Status,'
            . ' T224_Data_Emissao, T224_Flag_Situacao, T224_Flag_Revenda_Consumidor, T224_D022_Id, T224_D022_Id_Default,'
            . ' T224_Observacao_Pagamento, T224_Pgto_Parcelas, T224_Pgto_Primeiro_Vcto_Tipo, T224_Pgto_Primeiro_Vcto_Valor,'
            . ' T224_Pgto_Dias_Vcto_Tipo, T224_Pgto_Dias_Vcto_Valor, T224_Pgto_Portador, T224_Pgto_Data, T224_Pgto_C007_Id,'
            . ' T224_D116_Id, T224_Liberou_Alcada_C007_Id, T224_Liberou_Alcada_Data, T224_Liberou_Alcada_IPV,'
            . ' T224_Liberou_Alcada_Valor_Total, T224_Liberou_Alcada_Prazo_Medio, T224_Liberou_Alcada_Desconto,'
            . ' T224_ST_ICMS_Interno, T224_ICMS_Inter_Estadual, T224_Flag_Frete, T224_Flag_Lista_Preco, T224_Valor_Frete,'
            . ' T224_Flag_Expedicao, T224_Percentual_Comissao, T224_Valor_Desconto, T224_Valor_Desconto_Manual,'
            . ' T224_Total_Cubagem, T224_Peso_Total, T224_Peso_Bruto_Total, T224_Valor_Total_Trib_Transparencia,'
            . ' T224_Flag_Status_Liberacao, T224_Prazo_Entrega, T224_Prazos_Pagamentos, T224_Grupo,'
            . ' T224_Flag_Calcular_ST, T224_Flag_Calcular_IPI, T224_Flag_Calcular_ICMS,'
            . ' T224_Flag_Almoxarifado, T224_Flag_Destino_Produto)'
            . ' SELECT T218_Id, T218_D013_Id, T218_D024_Id, T218_D021_Id, T218_C004_Id, T218_D006_Id,'
            . ' T218_C007_Id_Vendedor_Interno, T218_Observacao, D006_Observacao, T218_Flag_Acp, ' . Literal::texto('0') . ','
            . ' CURDATE(), ' . Literal::texto('1') . ', D024_Flag_Revenda_Consumidor, T218_D022_Id, D020_D022_Id,'
            . ' T218_Observacao_Pagamento, T218_Pgto_Parcelas, T218_Pgto_Primeiro_Vcto_Tipo, T218_Pgto_Primeiro_Vcto_Valor,'
            . ' T218_Pgto_Dias_Vcto_Tipo, T218_Pgto_Dias_Vcto_Valor, T218_Pgto_Portador, T218_Pgto_Data, T218_Pgto_C007_Id,'
            . ' T218_D116_Id, T218_Liberou_Alcada_C007_Id, T218_Liberou_Alcada_Data, T218_Liberou_Alcada_IPV,'
            . ' T218_Liberou_Alcada_Valor_Total, T218_Liberou_Alcada_Prazo_Medio, T218_Liberou_Alcada_Desconto,'
            . ' T218_ST_ICMS_Interno, T218_ICMS_Inter_Estadual, T218_Flag_Frete, T218_Flag_Lista_Preco, T218_Valor_Frete,'
            . ' T218_Flag_Expedicao, T218_Percentual_Comissao, T218_Valor_Desconto, T218_Valor_Desconto_Manual,'
            . ' T218_Total_Cubagem, T218_Peso_Total, T218_Peso_Bruto_Total, T218_Valor_Total_Trib_Transparencia,'
            . ' T218_Flag_Status_Liberacao, T218_Prazo_Entrega, T218_Forma_Pagamento, ' . $grupo . ','
            . ' T218_Flag_Calcular_ST, T218_Flag_Calcular_IPI, T218_Flag_Calcular_ICMS,'
            . ' ' . Literal::texto('N') . ', T218_Flag_Destino_Produto'
            . ' FROM T218 LEFT JOIN D006 ON D006_Id = T218_D006_Id LEFT JOIN D024 ON D024_Id = T218_D024_Id'
            . ' LEFT JOIN D020 ON D020_Id = D024_D020_Id WHERE T218_Id = ' . $cotacao;
    }

    /** T220 vai para T226 (EST015.php:1482-1490). */
    private static function parcelas(string $ordem, string $cotacao): string
    {
        return 'INSERT INTO T226 (T226_T224_Id, T226_D031_Id, T226_Numero_Parcela, T226_Prazos_Dias, T226_Data_Vencimento, T226_Valor_Parcela)'
            . ' SELECT ' . $ordem . ', T220_D031_Id, T220_Numero_Parcela, T220_Prazos_Dias, T220_Data_Vencimento, T220_Valor_Parcela'
            . ' FROM T220 WHERE T220_T218_Id = ' . $cotacao;
    }

    /** Itens marcados, com quantidade, ainda sem OC (EST015.php:1657-1663 e o T225_Id IS NULL da verificação). */
    private static function itens(string $ordem, string $cotacao, string $saldo): string
    {
        return 'INSERT INTO T225 (T225_T224_Id, T225_T219_Id, T225_Item, T225_D009_Id, T225_D006_Id, T225_D005_Id, T225_D037_Id,'
            . ' T225_Classificacao_Fiscal, T225_Codigo_Produto, T225_Marca, T225_Descricao_Produto, T225_Quantidade,'
            . ' T225_Valor_Preco_Bruto, T225_Valor_Custo_Unitario, T225_Valor_Preco_Unitario, T225_Valor_Preco_Sem_Desconto_Unitario,'
            . ' T225_Valor_Preco_Original_Bruto, T225_Percentual_Desconto_Bruto, T225_IPV, T225_C004_Id,'
            . ' T225_Numero_Pedido_Compra, T225_Item_Pedido_Compra, T225_Aliquota_IPI, T225_Aliquota_ICMS,'
            . ' T225_Percentual_Desconto, T225_Valor_Preco_Original, T225_Quantidade_Estoque, T225_Flag_Origem_Produto,'
            . ' T225_Observacao, T225_Flag_Destino_Produto)'
            . ' SELECT ' . $ordem . ', T219_Id, T219_Item, T219_D009_Id, T219_D006_Id, T219_D005_Id, T219_D037_Id,'
            . ' D005_Classificacao_Fiscal, T219_Codigo_Produto, T219_Marca, T219_Descricao_Produto, T219_Quantidade,'
            . ' T219_Valor_Preco_Bruto, T219_Valor_Custo_Unitario, T219_Valor_Preco_Unitario, T219_Valor_Preco_Unitario,'
            . ' T219_Valor_Preco_Original_Bruto, T219_Percentual_Desconto_Bruto, T219_IPV, T219_C004_Id,'
            . ' T219_Numero_Pedido_Compra, T219_Item_Pedido_Compra, T219_Aliquota_IPI, T219_Aliquota_ICMS,'
            . ' T219_Percentual_Desconto, IF(T219_Valor_Preco_Original > 0, T219_Valor_Preco_Original, T219_Valor_Preco_Sem_Desconto_Unitario),'
            . ' ' . $saldo . ', T219_Flag_Origem_Produto, T219_Observacao, T219_Flag_Destino_Produto'
            . ' FROM T219 LEFT JOIN T225 AS ja ON ja.T225_T219_Id = T219_Id'
            . ' LEFT JOIN D005 ON D005_Id = T219_D005_Id'
            . ' WHERE T219_T218_Id = ' . $cotacao . " AND T219_Flag_Comprar = 'S' AND T219_Quantidade > 0 AND ja.T225_Id IS NULL";
    }

    /** Serviços do item (EST015.php:1978-2018). */
    private static function servicos(string $ordem, string $cotacao): string
    {
        return 'INSERT INTO T230 (T230_T224_Id, T230_T223_Id, T230_D110_Id, T230_D112_Id, T230_Titulo, T230_Descricao, T230_Tempo_Estimado, T230_Quantidade, T230_Valor_Unitario, T230_Valor_Total, T230_Hora_Inicio, T230_Hora_Fim, T230_Status, T230_T225_Id, T230_D116_Id)'
            . ' SELECT ' . $ordem . ', T223_Id, T223_D110_Id, T223_D112_Id, T223_Titulo, T223_Descricao, T223_Tempo_Estimado, 1, T223_Valor_Unitario, T223_Valor_Unitario, T223_Hora_Inicio, T223_Hora_Fim, ' . Literal::texto('P') . ', T225_Id, T223_D116_Id'
            . ' FROM T223 JOIN T225 ON T225_T219_Id = T223_T219_Id AND T225_T224_Id = ' . $ordem . ' WHERE T223_T218_Id = ' . $cotacao;
    }

    /** Agregados do item (EST015.php:2085-2103). */
    private static function agregados(string $ordem): string
    {
        return 'INSERT INTO T204 (T204_T225_Id, T204_Descricao, T204_Observacao, T204_Valor_Unitario)'
            . ' SELECT T225_Id, T202_Descricao, T202_Observacao, T202_Valor_Unitario FROM T202'
            . ' JOIN T225 ON T225_T219_Id = T202_T219_Id AND T225_T224_Id = ' . $ordem;
    }
}
