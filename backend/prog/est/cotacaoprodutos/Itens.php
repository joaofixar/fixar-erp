<?php

namespace Fx\Prog\Est\Cotacaoprodutos;

use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Auditoria;

/** O SQL e as leituras dos itens da cotação, que as Regras e a exclusão em massa usam. */
final class Itens
{
    public const NAO_ACHADO = 'Item não encontrado.';
    public const COM_OC = 'Há item marcado que já está em ordem de compra.';
    public const FALHA = 'Não foi possível gravar na base local.';
    public const FATURADA = 'Esta cotação já foi faturada, não é permitido mudar a CFOP.';

    /** O item, se é de uma cotação da empresa da sessão. */
    public static function daEmpresa(Contexto $contexto, string $id): ?array
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return null;
        }
        $linhas = $contexto->banco->consultar('SELECT T219_Id, T219_T218_Id, T219_T004_Id, T219_T006_Id FROM T219'
            . ' JOIN T218 ON T218_Id = T219_T218_Id WHERE T219_Id = ' . $id . ' AND T218_C004_Id = ' . $contexto->empresa);
        return is_array($linhas) && isset($linhas[0]) ? $linhas[0] : null;
    }

    public static function cotacaoDoItem(Contexto $contexto, string $id): string
    {
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar('SELECT T219_T218_Id FROM T219 WHERE T219_Id = ' . $id) : null;
        return is_array($linhas) ? (string) ($linhas[0]['T219_T218_Id'] ?? '') : '';
    }

    /** T219.php:47-52 e 75-80. */
    public static function precos(string $id): string
    {
        return 'UPDATE T219 SET T219_Valor_Preco_Sem_Desconto_Unitario = T219_Valor_Preco_Unitario,'
            . ' T219_Valor_Preco_Original = T219_Valor_Preco_Unitario,'
            . ' T219_Valor_Desconto_Unitario = ((T219_Valor_Preco_Original*(T219_Valor_Preco_Unitario/100))),'
            . ' T219_Percentual_Desconto = ((1-(T219_Valor_Preco_Unitario/T219_Valor_Preco_Original))*100)'
            . ' WHERE T219_Id = ' . $id;
    }

    /** A totalização da cotação e a renumeração dos itens (grid.php:383-388, na ordem do item). */
    public static function refazerCotacao(string $cotacao): array
    {
        if (!ctype_digit($cotacao)) {
            return array();
        }
        return array(
            "CALL T218_Gravar_Totalizacao_3('" . $cotacao . "')",
            'SET @fx_item := 0',
            'UPDATE T219 SET T219_Item = (@fx_item := @fx_item + 1) WHERE T219_T218_Id = ' . $cotacao . ' ORDER BY T219_Item, T219_Id',
        );
    }

    /** ETC017::inserirRegistroTarefa, caso T218 (ETC017.php:55-74): a tarefa de cada venda ligada ganha a cotação. */
    public static function tarefa(Contexto $contexto, string $cotacao): array
    {
        if (!ctype_digit($cotacao)) {
            return array();
        }
        return array('INSERT INTO D085 (D085_T259_Id, D085_C007_Id, D085_Data, D085_Hora, D085_Id_Entidade, D085_Entidade, D085_Mensagem)'
            . " SELECT DISTINCT Venda.D085_T259_Id, " . $contexto->usuario . ", CURRENT_DATE(), CURRENT_TIME(), T218_Grupo, 'T218', CONCAT('Cot ', T218_Grupo)"
            . ' FROM T219 JOIN T218 ON T218_Id = T219_T218_Id LEFT JOIN T006 ON T006_Id = T219_T006_Id LEFT JOIN T004 ON T004_Id = T219_T004_Id'
            . ' JOIN D085 AS Venda ON (Venda.D085_T005_Id = T006_T005_Id AND IFNULL(Venda.D085_T005_Id, 0) > 0)'
            . ' OR (Venda.D085_T003_Id = T004_T003_Id AND IFNULL(Venda.D085_T003_Id, 0) > 0)'
            . ' WHERE T219_T218_Id = ' . $cotacao
            . " AND NOT EXISTS (SELECT 1 FROM D085 AS Feita WHERE Feita.D085_T259_Id = Venda.D085_T259_Id AND Feita.D085_Id_Entidade = T218_Grupo AND Feita.D085_Entidade = 'T218')");
    }

    /** T219.php:87-94: com preço, o produto fica homologado para o fornecedor. */
    public static function homologar(string $id): array
    {
        $doItem = ' FROM T219 JOIN T218 ON T218_Id = T219_T218_Id JOIN D009 ON D009_Id = T219_D009_Id JOIN D049 ON D049_Id = D009_D049_Id'
            . ' WHERE T219_Id = ' . $id . ' AND T219_Valor_Preco_Unitario > 0';
        return array(
            "UPDATE T241 JOIN (SELECT T218_D024_Id, D049_D001_Id" . $doItem . ") AS Item ON T241_D024_Id = Item.T218_D024_Id AND T241_D001_Id = Item.D049_D001_Id SET T241_Flag_Homologado = 'S'",
            "INSERT INTO T241 (T241_D024_Id, T241_D001_Id, T241_Data, T241_Flag_Homologado) SELECT T218_D024_Id, D049_D001_Id, CURDATE(), 'S'" . $doItem
            . ' AND NOT EXISTS (SELECT 1 FROM T241 WHERE T241_D024_Id = T218_D024_Id AND T241_D001_Id = D049_D001_Id)',
        );
    }

    /**
     * CAD002::definirCodigoFornecedor com Cliente = true (CAD002.php:5288-5376): a D083 do produto e do
     * fornecedor recebe o código digitado e a marca de cliente; sem linha, nasce só com código.
     */
    public static function codigoNoFornecedor(string $id): array
    {
        $doItem = ' FROM T219 JOIN T218 ON T218_Id = T219_T218_Id JOIN D009 ON D009_Id = T219_D009_Id JOIN D049 ON D049_Id = D009_D049_Id WHERE T219_Id = ' . $id;
        return array(
            "UPDATE D083 JOIN (SELECT T218_D024_Id, D049_D001_Id, T219_Codigo_Substituto" . $doItem . ") AS Item"
            . ' ON D083_D001_Id = Item.D049_D001_Id AND D083_D024_Id = Item.T218_D024_Id'
            . " SET D083_Codigo_Produto_Fornecedor = IF(IFNULL(Item.T219_Codigo_Substituto, '') != '', Item.T219_Codigo_Substituto, D083_Codigo_Produto_Fornecedor), D083_Flag_Cliente = 'S'",
            'INSERT INTO D083 (D083_D049_Id, D083_D001_Id, D083_D024_Id, D083_Data_Cadastro, D083_Flag_Cliente, D083_Flag_Fornecedor, D083_Codigo_Produto_Fornecedor, D083_Codigo_Barras)'
            . " SELECT D049_Id, D049_D001_Id, T218_D024_Id, CURDATE(), 'S', 'N', T219_Codigo_Substituto, ''" . $doItem
            . " AND IFNULL(T219_Codigo_Substituto, '') != '' AND NOT EXISTS (SELECT 1 FROM D083 WHERE D083_D001_Id = D049_D001_Id AND D083_D024_Id = T218_D024_Id)",
        );
    }

    /**
     * O que o est015CampoProcuraProduto.js preenche ao escolher o produto (form_func-ajax.php:91-250):
     * a unidade e o NCM do produto, trocados pelos da última cotação do fornecedor e depois pelos
     * da tabela do fornecedor (D069), quando houver.
     */
    public static function doProduto(Contexto $contexto, string $produto, string $cotacao): array
    {
        $banco = $contexto->banco;
        if ($banco === null || !ctype_digit($produto)) {
            return array();
        }
        $fornecedor = '0';
        $destino = '';
        if (ctype_digit($cotacao)) {
            $cab = $banco->consultar('SELECT T218_D024_Id, T218_Flag_Destino_Produto FROM T218 WHERE T218_Id = ' . $cotacao . ' AND T218_C004_Id = ' . $contexto->empresa);
            $fornecedor = (string) (int) ($cab[0]['T218_D024_Id'] ?? 0);
            $destino = (string) ($cab[0]['T218_Flag_Destino_Produto'] ?? '');
        }
        $linhas = $banco->consultar('SELECT D001_Codigo_Produto, D001_Descricao_Produto, D082_Marca, D001_D037_Id, D001_D005_Id,'
            . ' D083_Codigo_Produto_Fornecedor, D049_Origem_Mercadoria, D005_Flag_Ativo, D009_Quantidade_Estoque_Liquido,'
            . ' D009_Quantidade_Estoque_Loja, D009_Quantidade_OC, D009_Quantidade_Estoque_Fora FROM D009'
            . ' LEFT JOIN D049 ON D049_Id=D009_D049_Id LEFT JOIN D001 ON D001_Id=D049_D001_Id LEFT JOIN D005 ON D005_Id=D001_D005_Id'
            . ' LEFT JOIN D082 ON D082_Id=D049_D082_Id LEFT JOIN D083 ON D083_D001_Id=D001_Id AND D083_D024_Id=' . $fornecedor
            . ' WHERE D009_Id = ' . $produto . ' AND D009_C004_Id = ' . $contexto->empresa);
        $p = is_array($linhas) ? ($linhas[0] ?? null) : null;
        if ($p === null) {
            return array();
        }
        $unidade = (string) ($p['D001_D037_Id'] ?? '');
        $ncm = (string) ($p['D001_D005_Id'] ?? '');
        $aviso = ($p['D005_Flag_Ativo'] ?? '') === 'N' ? 'NCM do cadastro do produto está inativa.' : '';
        // form_func-ajax.php:154-176: a última cotação deste produto com o fornecedor.
        $ultima = $banco->consultar('SELECT T219_D037_Id, T219_D005_Id, D005_Flag_Ativo FROM T219 LEFT JOIN T218 ON T218_Id=T219_T218_Id'
            . ' LEFT JOIN D005 ON D005_Id=T219_D005_Id WHERE T219_D009_Id = ' . $produto . ' AND T218_D024_Id = ' . $fornecedor . ' ORDER BY T218_Id DESC LIMIT 1');
        if (is_array($ultima) && isset($ultima[0])) {
            $u = $ultima[0];
            $unidade = (string) ($u['T219_D037_Id'] ?? '') !== '' && (string) $u['T219_D037_Id'] !== '0' ? (string) $u['T219_D037_Id'] : $unidade;
            $temNcm = (string) ($u['T219_D005_Id'] ?? '') !== '' && (string) $u['T219_D005_Id'] !== '0';
            $aviso = $temNcm && ($u['D005_Flag_Ativo'] ?? '') === 'N' ? 'NCM da cotação de compra está inativa.' : '';
            $ncm = $temNcm && ($u['D005_Flag_Ativo'] ?? '') === 'S' ? (string) $u['T219_D005_Id'] : $ncm;
        }
        // form_func-ajax.php:181-207: a tabela do fornecedor.
        $tabela = $banco->consultar("SELECT D037_Id, D005_Id, D005_Flag_Ativo FROM D069 LEFT JOIN D009 ON D009_Id = D069_D009_Id"
            . ' LEFT JOIN D049 ON D049_Id=D009_D049_Id LEFT JOIN D001 ON D001_Id=D049_D001_Id LEFT JOIN D070 ON D070_Id=D069_D070_Id'
            . " LEFT JOIN D037 ON D037_Unidade = D069_Unidade LEFT JOIN D005 ON IF(D069_NCM != '', D005_Id = D069_D005_Id, D005_Id=D001_D005_Id)"
            . ' WHERE D069_D009_Id = ' . $produto . ' AND D070_D024_Id = ' . $fornecedor . ' ORDER BY D069_Id DESC LIMIT 1');
        if (is_array($tabela) && isset($tabela[0])) {
            $t = $tabela[0];
            $unidade = !empty($t['D037_Id']) ? (string) $t['D037_Id'] : $unidade;
            $ncm = !empty($t['D005_Id']) ? (string) $t['D005_Id'] : $ncm;
            $aviso = ($t['D005_Flag_Ativo'] ?? '') === 'N' ? 'NCM do cadastro do produto na tabela fornecedor está inativa.' : '';
        }
        $numero = static fn (mixed $valor): string => number_format((float) $valor, 2, ',', '.');
        $saida = array('valores' => array(
            'T219_Codigo_Produto' => (string) ($p['D001_Codigo_Produto'] ?? ''),
            'T219_Descricao_Produto' => (string) ($p['D001_Descricao_Produto'] ?? ''),
            'fx_Marca' => (string) ($p['D082_Marca'] ?? ''),
            'T219_D037_Id' => $unidade,
            'T219_D005_Id' => $ncm,
            'T219_Codigo_Substituto' => (string) ($p['D083_Codigo_Produto_Fornecedor'] ?? ''),
            'T219_Flag_Origem_Produto' => (string) ($p['D049_Origem_Mercadoria'] ?? ''),
            'T219_Flag_Destino_Produto' => $destino,
            // form_func-ajax.php:239: o CFOP pela regra, só com fornecedor e produto.
            'T219_D006_Id' => Cfop::doItem($contexto, $fornecedor, $produto, '', ''),
            'T219_Valor_Preco_Unitario' => '0,0000',
            'fx_estoqueLiquido' => $numero($p['D009_Quantidade_Estoque_Liquido'] ?? 0),
            'fx_estoqueLoja' => $numero($p['D009_Quantidade_Estoque_Loja'] ?? 0),
            'fx_estoqueTotal' => $numero((float) ($p['D009_Quantidade_Estoque_Liquido'] ?? 0) + (float) ($p['D009_Quantidade_Estoque_Loja'] ?? 0)),
            'fx_ordemCompra' => $numero($p['D009_Quantidade_OC'] ?? 0),
            'fx_estoqueFora' => $numero($p['D009_Quantidade_Estoque_Fora'] ?? 0),
        ));
        if ($aviso !== '') {
            $saida['aviso'] = $aviso;
        }
        return $saida;
    }

    /**
     * A totalização do item. A rotina do Hardness acaba sempre no erro 1054: a parte da Reforma, a última, cita a
     * coluna do ICMS desonerado, que a T219 não tem. O Hardness ignora o erro e fica com o que a rotina já gravou; aqui, sem o
     * bloco, nenhum item da cotação grava. Só esse erro passa.
     * shortcut: o T219A_Valor_IBS e o T219A_Valor_Total_Reforma ficam sem cálculo, como lá, até a coluna existir no banco.
     */
    public static function totalizar(string $id): string
    {
        return "BEGIN NOT ATOMIC DECLARE CONTINUE HANDLER FOR 1054 BEGIN END; CALL T219_Gravar_Totalizacao('" . (int) $id . "'); END";
    }

    /**
     * O CFOP pela regra e as alíquotas dos itens marcados: est015atualizarCFOP (EST015.php:7493-7529) e o
     * laço do atualizarAliquota (form_func-ajax.php:366-520), que recusa a cotação com item em OC. Um item
     * com erro desfaz todos (o legado grava os outros); a lista de erros volta inteira.
     */
    public static function recalcular(Contexto $contexto, mixed $chaves): array
    {
        $banco = $contexto->banco;
        $ids = is_array($chaves) ? array_values(array_filter($chaves, static fn ($id): bool => is_string($id) && ctype_digit($id))) : array();
        if ($banco === null || $ids === array() || count($ids) !== count($chaves)) {
            return array('ok' => false, 'geral' => self::NAO_ACHADO);
        }
        $lista = implode(', ', $ids);
        $itens = $banco->consultar('SELECT T219_Id, T219_T218_Id, T219_D009_Id, T219_Flag_Origem_Produto, T219_Flag_Destino_Produto, T218_D024_Id'
            . ' FROM T219 JOIN T218 ON T218_Id = T219_T218_Id WHERE T219_Id IN (' . $lista . ') AND T218_C004_Id = ' . $contexto->empresa);
        if (!is_array($itens) || count($itens) !== count($ids)) {
            return array('ok' => false, 'geral' => self::NAO_ACHADO);
        }
        $cotacoes = array_values(array_unique(array_map('strval', array_column($itens, 'T219_T218_Id'))));
        $faturada = $banco->consultar('SELECT 1 FROM T219 JOIN T225 ON T225_T219_Id = T219_Id WHERE T219_T218_Id IN (' . implode(', ', $cotacoes) . ') LIMIT 1');
        if (is_array($faturada) && $faturada !== array()) {
            return array('ok' => false, 'geral' => self::FATURADA);
        }
        $passos = array();
        $erros = array();
        foreach ($itens as $item) {
            $id = (string) $item['T219_Id'];
            $cfop = Cfop::doItem($contexto, (string) $item['T218_D024_Id'], (string) $item['T219_D009_Id'], (string) $item['T219_Flag_Origem_Produto'], (string) $item['T219_Flag_Destino_Produto']);
            $passos[] = 'UPDATE T219 LEFT JOIN D009 ON D009_Id=T219_D009_Id LEFT JOIN D049 ON D049_Id=D009_D049_Id LEFT JOIN D001 ON D001_Id=D049_D001_Id'
                . ' SET T219_D006_Id = ' . ($cfop === '' ? '0' : $cfop) . ', T219_Flag_Pre_Cadastro = D001_Flag_Pre_Cadastro WHERE T219_Id = ' . $id;
            $aliquotas = Aliquotas::doItem($contexto, $id, $cfop);
            if ($aliquotas['erro'] !== '') {
                $erros[] = $aliquotas['erro'];
            }
            array_push($passos, ...$aliquotas['passos']);
        }
        if ($erros !== array()) {
            return array('ok' => false, 'geral' => implode(' ', $erros));
        }
        foreach ($cotacoes as $cotacao) {
            array_push($passos, ...self::refazerCotacao($cotacao));
        }
        $antes = $banco->consultar('SELECT * FROM T219 WHERE T219_Id IN (' . $lista . ')');
        if (!$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        foreach ($passos as $sql) {
            if ($banco->executar($sql) === false) {
                $banco->desfazer();
                return array('ok' => false, 'geral' => self::FALHA);
            }
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $depois = $banco->consultar('SELECT * FROM T219 WHERE T219_Id IN (' . $lista . ')');
        $anteriores = is_array($antes) ? array_column($antes, null, 'T219_Id') : array();
        foreach (is_array($depois) ? $depois : array() as $linha) {
            if (!isset($linha['T219_Id'])) {
                continue;
            }
            $auditoria = Auditoria::sql('U', 'T219', (string) $linha['T219_Id'], Auditoria::alterados($anteriores[$linha['T219_Id']] ?? array(), $linha), implode('; ', $passos), $contexto->usuario, $contexto->ip);
            if ($auditoria !== '') {
                $banco->executar($auditoria);
            }
        }
        return array('ok' => true, 'chave' => '');
    }

    /** O excluirItensMarcados (form_func-ajax.php:1219-1230), numa transação, com a T162 por item. */
    public static function excluir(Contexto $contexto, mixed $chaves, bool $confirmado): array
    {
        $banco = $contexto->banco;
        $ids = is_array($chaves) ? array_values(array_filter($chaves, static fn ($id): bool => is_string($id) && ctype_digit($id))) : array();
        if ($banco === null || $ids === array() || count($ids) !== count($chaves)) {
            return array('ok' => false, 'geral' => self::NAO_ACHADO);
        }
        $lista = implode(', ', $ids);
        $linhas = $banco->consultar('SELECT * FROM T219 WHERE T219_Id IN (' . $lista . ')');
        if (!is_array($linhas) || count($linhas) !== count($ids)) {
            return array('ok' => false, 'geral' => self::NAO_ACHADO);
        }
        // Como a exclusão de um item (Servico\Exclusao): o que já está numa OC fica.
        $emOc = $banco->consultar('SELECT 1 FROM T225 WHERE T225_T219_Id IN (' . $lista . ') LIMIT 1');
        if (is_array($emOc) && $emOc !== array()) {
            return array('ok' => false, 'geral' => self::COM_OC);
        }
        if (!$confirmado) {
            return array('ok' => false, 'confirmar' => 'Excluir ' . count($ids) . (count($ids) === 1 ? ' item' : ' itens') . ' da cotação? Não dá para desfazer.');
        }
        $passos = array('DELETE FROM T219A WHERE T219A_T219_Id IN (' . $lista . ')', 'DELETE FROM T219 WHERE T219_Id IN (' . $lista . ')');
        foreach (array_unique(array_column($linhas, 'T219_T218_Id')) as $cotacao) {
            array_push($passos, ...self::refazerCotacao((string) $cotacao));
        }
        if (!$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        foreach ($passos as $sql) {
            if ($banco->executar($sql) === false) {
                $banco->desfazer();
                return array('ok' => false, 'geral' => self::FALHA);
            }
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::FALHA);
        }
        foreach ($linhas as $linha) {
            $auditoria = Auditoria::sql('D', 'T219', (string) $linha['T219_Id'], array_map(static fn ($valor): array => array($valor, null), $linha), $passos[1], $contexto->usuario, $contexto->ip);
            if ($auditoria !== '') {
                $banco->executar($auditoria);
            }
        }
        return array('ok' => true, 'chave' => '');
    }
}
