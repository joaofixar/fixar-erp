<?php

namespace Fx\Prog\Ven\Crm;

use Fx\Dominio\Vendas\CodigoDoCliente;
use Fx\Framework\Contexto;
use Fx\Framework\Literal;

/**
 * O item do orçamento (T004) e do pedido Pendente (T006). Quantidade e preço maiores que
 * zero vêm de configuracoes/T004.php:32-40 (a chave permitirPrecoZeradoOrcamento libera o
 * zero). O total da linha e os totais do cabeçalho gravam juntos. Preço bruto usa as
 * colunas que a grade troca (ven001/grid.php:302 e 408).
 */
final class Itens
{
    public static function procurar(Contexto $contexto, array $dados): ?array
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return array('erro' => Documentos::FALHA);
        }
        $texto = trim((string) ($dados['q'] ?? ''));
        if ($texto === '') {
            return array('opcoes' => array());
        }
        $como = Literal::contem($texto);
        $linhas = $banco->consultar(
            // Preço 1 sempre (decisão do Jhon, 17/12/2026): sem lista do cliente nem tabela por cliente.
            'SELECT D009_Id, D009_C004_Id, D001_Codigo_Produto, D001_Descricao_Produto, D037_Unidade,'
            . ' D009_Preco_1, D009_Quantidade_Estoque_Liquido, D001_Qte_Embalagem'
            . ' FROM D009'
            . ' INNER JOIN D049 ON D049_Id = D009_D049_Id'
            . ' INNER JOIN D001 ON D001_Id = D049_D001_Id'
            . ' LEFT JOIN D037 ON D037_Id = D001_D037_Id'
            . ' WHERE D009_C004_Id = ' . $contexto->empresa
            . ' AND (D001_Codigo_Produto LIKE ' . $como . ' OR D001_Descricao_Produto LIKE ' . $como . ')'
            . ' ORDER BY D001_Codigo_Produto LIMIT 20'
        );
        if ($linhas === false) {
            return array('erro' => Documentos::FALHA);
        }
        $opcoes = array();
        foreach ($linhas as $linha) {
            if ((string) ($linha['D009_C004_Id'] ?? '') !== (string) $contexto->empresa) {
                continue;
            }
            $opcoes[] = array(
                'valor' => (string) ($linha['D009_Id'] ?? ''),
                'rotulo' => trim((string) ($linha['D001_Codigo_Produto'] ?? '') . ' ' . (string) ($linha['D001_Descricao_Produto'] ?? '')),
                'unidade' => (string) ($linha['D037_Unidade'] ?? ''),
                'preco' => self::numero($linha['D009_Preco_1'] ?? 0, 2),
                'estoque' => self::numero($linha['D009_Quantidade_Estoque_Liquido'] ?? 0, -1),
                'embalagem' => (float) ($linha['D001_Qte_Embalagem'] ?? 0) > 0 ? self::numero($linha['D001_Qte_Embalagem'], -1) : '',
                'semEstoque' => (float) ($linha['D009_Quantidade_Estoque_Liquido'] ?? 0) <= 0,
            );
        }
        return array('opcoes' => $opcoes);
    }

    public static function comando(Contexto $contexto, array $dados): array
    {
        $acao = (string) ($dados['acao'] ?? '');
        if ($acao === 'remover') {
            return self::remover($contexto, $dados);
        }
        if ($acao === 'incluir' || $acao === 'alterar') {
            return self::gravar($contexto, $dados, $acao === 'alterar');
        }
        if ($acao === 'confirmar') {
            return self::confirmar($contexto, $dados);
        }
        return Apoio::geral(Apoio::NAO_ACHADO);
    }

    public const SEM_MARCADOS = 'Marque ao menos um item.';

    /**
     * Confirmar (ou tirar a confirmação de) os itens marcados do orçamento: a quantidade
     * confirmada passa a ser a do item, ou zero. É o confirmarTudo/zerarTudo do ven001
     * (form_func-ajax.php:679-760) só nas linhas marcadas; o Gerar Pedido leva as confirmadas.
     *
     * @param array<string, mixed> $dados itens: ids da T004 separados por vírgula; valor: S ou N.
     */
    private static function confirmar(Contexto $contexto, array $dados): array
    {
        if ($contexto->banco === null) {
            return Apoio::geral(Apoio::FALHA);
        }
        $chave = Apoio::id($dados['chave'] ?? '');
        $documento = self::orcamento($contexto, $chave);
        if (is_string($documento)) {
            return Apoio::geral($documento);
        }
        $ids = array();
        foreach (explode(',', (string) ($dados['itens'] ?? '')) as $id) {
            $id = Apoio::id(trim($id));
            if ($id !== '') {
                $ids[$id] = $id;
            }
        }
        if ($ids === array()) {
            return Apoio::geral(self::SEM_MARCADOS);
        }
        $confirma = ($dados['valor'] ?? 'S') !== 'N';
        $lista = implode(', ', $ids);
        $banco = $contexto->banco;
        $banco->iniciar();
        $passos = array(
            'UPDATE T004 SET T004_Quantidade_Confirmada = ' . ($confirma ? 'T004_Quantidade' : '0')
                . ' WHERE T004_T003_Id = ' . $chave . ' AND T004_Id IN (' . $lista . ')',
            // Com conversão de unidade, a quantidade comercial acompanha (form_func-ajax.php:687-697).
            'UPDATE T004A INNER JOIN T004 ON T004_Id = T004A_T004_Id'
                . ' INNER JOIN T003A ON T003A_T003_Id = T004_T003_Id AND T003A_Flag_Conversao_Unidade = ' . "'S'"
                . ' SET T004A_Quantidade_Comercial_Confirmada = ' . ($confirma ? 'T004A_Quantidade_Comercial' : '0')
                . ' WHERE T004_T003_Id = ' . $chave . ' AND T004_Id IN (' . $lista . ')',
        );
        foreach ($passos as $sql) {
            if ($banco->executar($sql) === false) {
                $banco->desfazer();
                return Apoio::geral(Apoio::FALHA);
            }
        }
        $banco->confirmar();
        return array('ok' => true, 'chave' => $chave);
    }

    /** @param array<string, mixed> $dados */
    private static function gravar(Contexto $contexto, array $dados, bool $alterar): array
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return Apoio::geral(Apoio::FALHA);
        }
        $tipo = ($dados['tipo'] ?? '') === 'pedido' ? 'pedido' : 'orcamento';
        if ($tipo === 'pedido') {
            return self::gravarPedido($contexto, $dados, $alterar);
        }
        $chave = Apoio::id($dados['chave'] ?? '');
        $documento = self::orcamento($contexto, $chave);
        if (is_string($documento)) {
            return Apoio::geral($documento);
        }
        $trava = self::travaDeIncluir($contexto, $chave);
        if ($trava !== null) {
            return Apoio::geral($trava);
        }

        $quantidade = self::quantidade((string) ($dados['quantidade'] ?? ''));
        if (is_string($quantidade)) {
            return Apoio::erros(array('quantidade' => $quantidade));
        }
        $preco = Apoio::decimal((string) ($dados['preco'] ?? ''));
        if ($preco === null) {
            return Apoio::erros(array('preco' => 'Tem que ser um número.'));
        }
        // configuracoes/T004.php:33. Chave ausente não é 'S': o zero recusa.
        if ((float) $preco <= 0 && $contexto->configuracao('permitirPrecoZeradoOrcamento') !== 'S') {
            return Apoio::erros(array('preco' => 'Tem que ser um número maior que zero.'));
        }
        $desconto = self::percentual((string) ($dados['desconto'] ?? ''));
        if ($desconto === null) {
            return Apoio::erros(array('desconto' => 'Tem que ser um número.'));
        }

        $produtoId = Apoio::id((string) ($dados['produto'] ?? ''));
        $produto = $produtoId === '' ? null : self::produto($contexto, $produtoId);
        if ($alterar && $produto === null) {
            $produto = array();
        }
        if (!$alterar && $produto === null) {
            return Apoio::erros(array('produto' => 'O produto não foi encontrado.'));
        }
        if (is_string($produto)) {
            return Apoio::erros(array('produto' => $produto));
        }
        $descricao = trim((string) ($dados['descricao'] ?? ($produto['D001_Descricao_Produto'] ?? '')));
        $unidadeId = Apoio::id((string) ($produto['D037_Id'] ?? ''));
        if ($descricao === '') {
            return Apoio::erros(array('produto' => 'Não pode ser vazio.'));
        }
        if ($unidadeId === '' && !$alterar) {
            return Apoio::erros(array('unidade' => 'Selecione um valor.'));
        }
        $destino = $alterar
            ? self::destinoGravado($contexto, 'T004', Apoio::id($dados['item'] ?? ''))
            : trim((string) ($documento['T003_Flag_Destino_Produto'] ?? ''));
        $cfopItem = self::cfopDoItem($contexto, (string) ($documento['T003_D024_Id'] ?? ''), $produtoId, $descricao, $destino, trim((string) ($documento['ufEntrega'] ?? '')));
        if (is_string($cfopItem) && !ctype_digit($cfopItem)) {
            return Apoio::geral($cfopItem);
        }

        $tabela = self::tabela((float) $preco, (float) $desconto);
        $totalLinha = number_format(round($quantidade * (float) $preco, 2), 2, '.', '');
        $bruto = $contexto->configuracao('precopadraoVendaProduto') === 'bruto';
        $itemId = Apoio::id($dados['item'] ?? '');
        if ($alterar && $itemId === '') {
            return Apoio::geral(Apoio::NAO_ACHADO);
        }
        if ($alterar) {
            $travaItem = self::travaDoItem($contexto, $itemId);
            if ($travaItem !== null) {
                return Apoio::geral($travaItem);
            }
        }

        $valores = array(
            'T004_Quantidade' => number_format($quantidade, 3, '.', ''),
            'T004_Quantidade_Confirmada' => number_format($quantidade, 3, '.', ''),
            'T004_Percentual_Desconto' => number_format((float) $desconto, 1, '.', ''),
            'T004_Valor_Preco_Tabela' => number_format($tabela, 2, '.', ''),
            // O preço de tabela também é o original e o sem desconto (VEN001.php:4534-4536): o cálculo
            // do desconto da alçada (calculaPercentualDescontoOrcamento) parte dele.
            'T004_Valor_Preco_Sem_Desconto_Unitario' => number_format($tabela, 2, '.', ''),
            'T004_Valor_Preco_Original' => number_format($tabela, 2, '.', ''),
            'T004_Valor_Preco_Unitario' => $preco,
            'T004_Valor_Total_Preco' => $totalLinha,
        );
        if ($bruto) {
            $valores['T004_Valor_Preco_Original_Bruto'] = number_format($tabela, 2, '.', '');
            $valores['T004_Percentual_Desconto_Bruto'] = number_format((float) $desconto, 1, '.', '');
            $valores['T004_Valor_Preco_Bruto'] = $preco;
        }
        if ($produtoId !== '') {
            $valores['T004_D009_Id'] = $produtoId;
            // O item novo nasce com o código que o cliente usa para o produto (CodigoDoCliente).
            if (!$alterar) {
                $lembrado = CodigoDoCliente::lembrado($banco, (string) ($documento['T003_D024_Id'] ?? ''), $produtoId);
                if ($lembrado !== '') {
                    $valores['T004_Codigo_Substituto'] = Literal::texto($lembrado);
                }
            }
            $valores['T004_Codigo_Produto'] = Literal::texto((string) ($produto['D001_Codigo_Produto'] ?? ''));
            $valores['T004_Descricao_Produto'] = Literal::texto($descricao);
            if ($unidadeId !== '') {
                $valores['T004_D037_Id'] = $unidadeId;
            }
            $ncm = Apoio::id((string) ($produto['D001_D005_Id'] ?? ''));
            if ($ncm !== '') {
                $valores['T004_D005_Id'] = $ncm;
            }
            // T004_Flag_Origem_Produto é enum de 0 a 8: outro valor faria o INSERT falhar no modo estrito.
            if (preg_match('/^[0-8]$/', trim((string) ($produto['D001_Flag_Origem_Produto'] ?? ''))) === 1) {
                $valores['T004_Flag_Origem_Produto'] = Literal::texto(trim((string) $produto['D001_Flag_Origem_Produto']));
            }
        }
        if (is_string($cfopItem) && $cfopItem !== '') {
            $valores['T004_D006_Id'] = $cfopItem;
        }
        // O item novo leva o destino do cabeçalho (ven001/form_func-js.php:36), que a regra de CFOP usou.
        if (!$alterar && $destino !== '') {
            $valores['T004_Flag_Destino_Produto'] = Literal::texto($destino);
        }

        $existentes = self::linhas($contexto, 'T004', 'T004_T003_Id', $chave);
        if ($existentes === null) {
            return Apoio::geral(Apoio::FALHA);
        }
        if ($alterar) {
            $sets = array();
            foreach ($valores as $coluna => $valor) {
                $sets[] = $coluna . ' = ' . $valor;
            }
            $passos = array('UPDATE T004 SET ' . implode(', ', $sets) . ' WHERE T004_Id = ' . $itemId . ' AND T004_T003_Id = ' . $chave);
            $existentes = array_values(array_filter($existentes, static fn (array $linha): bool => (string) ($linha['T004_Id'] ?? '') !== $itemId));
        } else {
            $proximo = 1;
            foreach ($existentes as $linha) {
                $proximo = max($proximo, ((int) ($linha['T004_Item'] ?? 0)) + 1);
            }
            $valores['T004_T003_Id'] = $chave;
            $valores['T004_Item'] = (string) $proximo;
            $valores['T004_C004_Id'] = (string) $contexto->empresa;
            $passos = array(
                'INSERT INTO T004 (' . implode(', ', array_keys($valores)) . ') VALUES (' . implode(', ', array_values($valores)) . ')',
            );
        }
        $existentes[] = array(
            'T004_Quantidade' => $quantidade,
            'T004_Valor_Preco_Tabela' => $tabela,
            'T004_Valor_Preco_Unitario' => (float) $preco,
            'T004_Valor_Total_Preco' => (float) $totalLinha,
        );
        $passos[] = self::totais('T003', 'T003_Id', $chave, $existentes, 'T004', (float) ($documento['T003_Valor_Frete'] ?? 0));
        [$gerado, $gravou] = Apoio::gravar($banco, $passos);
        if ($gravou === null) {
            return Apoio::geral(Apoio::FALHA);
        }
        return Apoio::ok($alterar ? $itemId : ($gerado !== '' ? $gerado : $chave));
    }

    /** @param array<string, mixed> $dados */
    private static function remover(Contexto $contexto, array $dados): array
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return Apoio::geral(Apoio::FALHA);
        }
        $chave = Apoio::id($dados['chave'] ?? '');
        $itemId = Apoio::id($dados['item'] ?? '');
        if ($chave === '' || $itemId === '') {
            return Apoio::geral(Apoio::NAO_ACHADO);
        }
        $tipo = ($dados['tipo'] ?? '') === 'pedido' ? 'pedido' : 'orcamento';
        if ($tipo === 'pedido') {
            return self::removerPedido($contexto, $chave, $itemId);
        }
        $documento = self::orcamento($contexto, $chave);
        if (is_string($documento)) {
            return Apoio::geral($documento);
        }
        $trava = self::travaDoItem($contexto, $itemId);
        if ($trava !== null) {
            return Apoio::geral($trava);
        }
        $linhas = self::linhas($contexto, 'T004', 'T004_T003_Id', $chave);
        if ($linhas === null) {
            return Apoio::geral(Apoio::FALHA);
        }
        $ficam = array();
        $achou = false;
        foreach ($linhas as $linha) {
            if ((string) ($linha['T004_Id'] ?? '') === $itemId) {
                $achou = true;
                continue;
            }
            $ficam[] = $linha;
        }
        if (!$achou) {
            return Apoio::geral(Apoio::NAO_ACHADO);
        }
        usort($ficam, static fn (array $a, array $b): int => ((int) ($a['T004_Item'] ?? 0)) <=> ((int) ($b['T004_Item'] ?? 0)));
        $passos = array('DELETE FROM T004 WHERE T004_Id = ' . $itemId . ' AND T004_T003_Id = ' . $chave);
        $numero = 1;
        foreach ($ficam as $linha) {
            $id = Apoio::id((string) ($linha['T004_Id'] ?? ''));
            if ($id !== '' && (int) ($linha['T004_Item'] ?? 0) !== $numero) {
                $passos[] = 'UPDATE T004 SET T004_Item = ' . $numero . ' WHERE T004_Id = ' . $id . ' AND T004_T003_Id = ' . $chave;
            }
            $numero++;
        }
        $passos[] = self::totais('T003', 'T003_Id', $chave, $ficam, 'T004', (float) ($documento['T003_Valor_Frete'] ?? 0));
        [, $gravou] = Apoio::gravar($banco, $passos);
        if ($gravou === null) {
            return Apoio::geral(Apoio::FALHA);
        }
        return Apoio::ok($chave);
    }

    /**
     * null = o item não troca de produto, o CFOP fica. A string de dígitos é o D006_Id.
     * O texto é a recusa, citando o produto.
     */
    /** Na alteração, o destino é o gravado no item. Vazio não herda o do cabeçalho. */
    private static function destinoGravado(Contexto $contexto, string $tabela, string $itemId): string
    {
        if ($itemId === '' || $contexto->banco === null) {
            return '';
        }
        $linhas = $contexto->banco->consultar(
            'SELECT ' . $tabela . '_Flag_Destino_Produto AS destino FROM ' . $tabela
            . ' WHERE ' . $tabela . '_Id = ' . $itemId
        );
        if (!is_array($linhas) || !isset($linhas[0])) {
            return '';
        }
        return trim((string) ($linhas[0]['destino'] ?? $linhas[0][$tabela . '_Flag_Destino_Produto'] ?? ''));
    }

    private static function cfopDoItem(Contexto $contexto, string $clienteId, string $produtoId, string $descricao, string $destino = '', string $ufEntrega = ''): ?string
    {
        if ($produtoId === '') {
            return null;
        }
        $cfop = Cfop::doItem($contexto, Apoio::id($clienteId), $produtoId, $destino, $ufEntrega);
        if ($cfop === 0 || $cfop === false || $cfop === '0' || $cfop === '') {
            return Cfop::semRegra($descricao);
        }
        return (string) $cfop;
    }

    /** @return array<string, mixed>|string */
    private static function orcamento(Contexto $contexto, string $id): array|string
    {
        if ($id === '') {
            return Apoio::NAO_ACHADO;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT T003_Id, T003_C004_Id, T003_D024_Id, T003_Data_Emissao, T003_Valor_Frete, T003_D006_Id, T003_Flag_Destino_Produto, D148_D018_Id AS ufEntrega'
            . ' FROM T003 LEFT JOIN D148 ON D148_Id = T003_D148_Id_Entrega WHERE T003_Id = ' . $id
        );
        if ($linhas === false) {
            return Apoio::FALHA;
        }
        if (!isset($linhas[0]) || (string) ($linhas[0]['T003_C004_Id'] ?? '') !== (string) $contexto->empresa) {
            return Apoio::NAO_ACHADO;
        }
        return $linhas[0];
    }

    /** @return array<string, mixed>|string|null null = não pedido */
    /**
     * O código que o cliente usa para o produto do item (CodigoDoCliente). Vale também no pedido já
     * liberado: não muda valor nem imposto, só o que sai no PDF e na NF-e.
     *
     * @param array<string, mixed> $dados
     */
    public static function codigoDoCliente(Contexto $contexto, array $dados): array
    {
        if ($contexto->banco === null) {
            return Apoio::geral(Apoio::FALHA);
        }
        $tipo = ($dados['tipo'] ?? '') === 'pedido' ? 'pedido' : 'orcamento';
        $documento = Apoio::id((string) ($dados['chave'] ?? ''));
        $item = Apoio::id((string) ($dados['item'] ?? ''));
        if ($documento === '' || $item === '') {
            return Apoio::geral(Apoio::NAO_ACHADO);
        }
        $d = $tipo === 'pedido' ? 'T005' : 'T003';
        $daEmpresa = $contexto->banco->consultar('SELECT ' . $d . '_C004_Id FROM ' . $d . ' WHERE ' . $d . '_Id = ' . $documento);
        if (!is_array($daEmpresa) || !isset($daEmpresa[0]) || (string) $daEmpresa[0][$d . '_C004_Id'] !== (string) $contexto->empresa) {
            return Apoio::geral(Apoio::NAO_ACHADO);
        }
        $falha = CodigoDoCliente::gravar($contexto->banco, $tipo, $documento, $item, (string) ($dados['codigo'] ?? ''));
        return $falha === null ? Apoio::ok($documento) : Apoio::erros(array('codigoCliente' => $falha));
    }

    /**
     * A ordem de compra do cliente no item (Num. OC e Item OC do ven001/ven002), que a NF-e leva em
     * xPed/nItemPed e que a Liberação exige com obrigatorioNumOCItemOC. Não mexe em valor nem imposto.
     *
     * @param array<string, mixed> $dados
     */
    public static function ocDoItem(Contexto $contexto, array $dados): array
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return Apoio::geral(Apoio::FALHA);
        }
        $pedido = ($dados['tipo'] ?? '') === 'pedido';
        $d = $pedido ? 'T005' : 'T003';
        $i = $pedido ? 'T006' : 'T004';
        $documento = Apoio::id((string) ($dados['chave'] ?? ''));
        $item = Apoio::id((string) ($dados['item'] ?? ''));
        if ($documento === '' || $item === '') {
            return Apoio::geral(Apoio::NAO_ACHADO);
        }
        $linhas = $banco->consultar(
            'SELECT ' . $i . '_Numero_Pedido_Compra AS oc, ' . $i . '_Item_Pedido_Compra AS itemOc FROM ' . $i
            . ' INNER JOIN ' . $d . ' ON ' . $d . '_Id = ' . $i . '_' . $d . '_Id'
            . ' WHERE ' . $i . '_Id = ? AND ' . $d . '_Id = ? AND ' . $d . '_C004_Id = ?',
            array($item, $documento, $contexto->empresa)
        );
        if (!is_array($linhas)) {
            return Apoio::geral(Apoio::FALHA);
        }
        if (!isset($linhas[0])) {
            return Apoio::geral(Apoio::NAO_ACHADO);
        }
        $oc = array_key_exists('oc', $dados) ? Apoio::cabido((string) $dados['oc'], 15) : trim((string) ($linhas[0]['oc'] ?? ''));
        $itemOc = array_key_exists('itemOc', $dados) ? trim((string) $dados['itemOc']) : trim((string) ($linhas[0]['itemOc'] ?? ''));
        if ($itemOc !== '' && (!ctype_digit($itemOc) || (int) $itemOc > 999999)) {
            return Apoio::erros(array('itemOc' => 'Tem que ser um número inteiro.'));
        }
        $feito = $banco->executar(
            'UPDATE ' . $i . ' SET ' . $i . '_Numero_Pedido_Compra = ?, ' . $i . '_Item_Pedido_Compra = ? WHERE ' . $i . '_Id = ?',
            array($oc === '' ? null : $oc, $itemOc === '' || (int) $itemOc === 0 ? null : (int) $itemOc, $item)
        );
        if ($feito === false) {
            Apoio::registrarFalha($banco, 'OC do item');
            return Apoio::geral(Apoio::FALHA);
        }
        return Apoio::ok($documento);
    }

    /** Número no jeito da tela (1.234,56). casas -1: sem as casas quando é inteiro. */
    private static function numero(mixed $valor, int $casas): string
    {
        $v = (float) $valor;
        if ($casas < 0) {
            $casas = abs($v - round($v)) < 0.0001 ? 0 : 2;
        }
        return number_format($v, $casas, ',', '.');
    }

    private static function produto(Contexto $contexto, string $id): array|string|null
    {
        $linhas = $contexto->banco->consultar(
            'SELECT D009_Id, D009_C004_Id, D001_Codigo_Produto, D001_Descricao_Produto, D037_Id, D037_Unidade, D009_Quantidade_Estoque_Liquido,'
            // A origem da mercadoria é do D009 (a da empresa) ou, vazia, do D049 (CAD002.php:1344);
            // a D001 não tem coluna de origem.
            . " D001_D005_Id, IFNULL(NULLIF(TRIM(D009_Origem_Mercadoria), ''), D049_Origem_Mercadoria) AS D001_Flag_Origem_Produto, D001_Flag_Pre_Cadastro"
            . ' FROM D009'
            . ' INNER JOIN D049 ON D049_Id = D009_D049_Id'
            . ' INNER JOIN D001 ON D001_Id = D049_D001_Id'
            . ' LEFT JOIN D037 ON D037_Id = D001_D037_Id'
            . ' WHERE D009_Id = ' . $id . ' AND D009_C004_Id = ' . $contexto->empresa
        );
        if ($linhas === false) {
            return Apoio::FALHA;
        }
        if (!isset($linhas[0]) || (string) ($linhas[0]['D009_C004_Id'] ?? '') !== (string) $contexto->empresa) {
            return null;
        }
        return $linhas[0];
    }

    /** @return list<array<string, mixed>>|null */
    private static function linhas(Contexto $contexto, string $tabela, string $coluna, string $id): ?array
    {
        $prefixo = $tabela;
        $linhas = $contexto->banco->consultar(
            'SELECT ' . $prefixo . '_Id, ' . $prefixo . '_Item, ' . $prefixo . '_Quantidade, '
            . $prefixo . '_Valor_Preco_Tabela, ' . $prefixo . '_Valor_Preco_Unitario, ' . $prefixo . '_Valor_Total_Preco'
            . ' FROM ' . $tabela . ' WHERE ' . $coluna . ' = ' . $id
            . ' ORDER BY ' . $prefixo . '_Item, ' . $prefixo . '_Id'
        );
        return $linhas === false ? null : $linhas;
    }

    /** @param list<array<string, mixed>> $linhas */
    public static function totais(string $pai, string $colunaId, string $id, array $linhas, string $item, float $frete): string
    {
        $sem = 0.0;
        $com = 0.0;
        foreach ($linhas as $linha) {
            $quantidade = (float) ($linha[$item . '_Quantidade'] ?? 0);
            $tabela = (float) ($linha[$item . '_Valor_Preco_Tabela'] ?? 0);
            $total = (float) ($linha[$item . '_Valor_Total_Preco'] ?? 0);
            $sem += round($tabela * $quantidade, 2);
            $com += round($total, 2);
        }
        $desconto = max(0, round($sem - $com, 2));
        return 'UPDATE ' . $pai . ' SET '
            . $pai . '_Valor_Total_Produtos_Sem_Desconto = ' . number_format($sem, 2, '.', '') . ', '
            . $pai . '_Valor_Desconto = ' . number_format($desconto, 2, '.', '') . ', '
            . $pai . '_Valor_Total_Produtos = ' . number_format($com, 2, '.', '') . ', '
            . $pai . '_Valor_Total = ' . number_format($com + $frete, 2, '.', '')
            . ' WHERE ' . $colunaId . ' = ' . $id;
    }

    private static function tabela(float $preco, float $desconto): float
    {
        if ($desconto > 0 && $desconto < 100) {
            return round($preco / (1 - $desconto / 100), 2);
        }
        return round($preco, 2);
    }

    /** @return float|string */
    private static function quantidade(string $valor): float|string
    {
        $texto = trim($valor);
        if (str_contains($texto, ',')) {
            $texto = str_replace('.', '', $texto);
            $texto = str_replace(',', '.', $texto);
        }
        if (!is_numeric($texto) || (float) $texto <= 0) {
            return 'Tem que ser um número maior que zero.';
        }
        return (float) $texto;
    }

    private static function percentual(string $valor): ?string
    {
        $texto = trim($valor);
        if ($texto === '') {
            return '0.0';
        }
        if (str_contains($texto, ',')) {
            $texto = str_replace('.', '', $texto);
            $texto = str_replace(',', '.', $texto);
        }
        if (!is_numeric($texto)) {
            return null;
        }
        return number_format((float) $texto, 1, '.', '');
    }

    /** configuracoes/T004.php:270. Chave ausente não bloqueia. */
    private static function travaDeIncluir(Contexto $contexto, string $orcamento): ?string
    {
        if ($contexto->configuracao('bloqueioOrcamentoConfirmado') !== 'S') {
            return null;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT T005_Id, T005_Flag_Status FROM T005 WHERE T005_T003_Id = ' . $orcamento . " AND T005_Flag_Status != '8'"
        );
        if ($linhas === false) {
            return Apoio::FALHA;
        }
        foreach ($linhas as $linha) {
            if ((string) ($linha['T005_Flag_Status'] ?? '') !== '8') {
                return Apoio::JA_GEROU;
            }
        }
        return null;
    }

    /** configuracoes/T004.php:263. Pedido cancelado (status 8) não trava o item. */
    private static function travaDoItem(Contexto $contexto, string $item): ?string
    {
        $linhas = $contexto->banco->consultar(
            'SELECT T006_Id, T005_Flag_Status FROM T006'
            . ' INNER JOIN T005 ON T005_Id = T006_T005_Id AND T005_Flag_Status != \'8\''
            . ' WHERE T006_T004_Id = ' . $item
        );
        if ($linhas === false) {
            return Apoio::FALHA;
        }
        foreach ($linhas as $linha) {
            if ((string) ($linha['T005_Flag_Status'] ?? '') !== '8') {
                return Apoio::ITEM_GEROU;
            }
        }
        return null;
    }

    /** @param array<string, mixed> $dados */
    private static function gravarPedido(Contexto $contexto, array $dados, bool $alterar): array
    {
        $banco = $contexto->banco;
        $chave = Apoio::id($dados['chave'] ?? '');
        $documento = Cabecalho::pedidoDaEmpresa($contexto, $chave);
        if (is_string($documento)) {
            return Apoio::geral($documento);
        }
        $quantidade = self::quantidade((string) ($dados['quantidade'] ?? ''));
        if (is_string($quantidade)) {
            return Apoio::erros(array('quantidade' => $quantidade));
        }
        $preco = Apoio::decimal((string) ($dados['preco'] ?? ''));
        if ($preco === null) {
            return Apoio::erros(array('preco' => 'Tem que ser um número.'));
        }
        if ((float) $preco <= 0 && $contexto->configuracao('permitirPrecoZeradoOrcamento') !== 'S') {
            return Apoio::erros(array('preco' => 'Tem que ser um número maior que zero.'));
        }
        $desconto = self::percentual((string) ($dados['desconto'] ?? ''));
        if ($desconto === null) {
            return Apoio::erros(array('desconto' => 'Tem que ser um número.'));
        }
        $produtoId = Apoio::id((string) ($dados['produto'] ?? ''));
        $produto = $produtoId === '' ? null : self::produto($contexto, $produtoId);
        if ($alterar && $produto === null) {
            $produto = array();
        }
        if (!$alterar && $produto === null) {
            return Apoio::erros(array('produto' => 'O produto não foi encontrado.'));
        }
        if (is_string($produto)) {
            return Apoio::erros(array('produto' => $produto));
        }
        $descricao = trim((string) ($dados['descricao'] ?? ($produto['D001_Descricao_Produto'] ?? '')));
        if ($descricao === '') {
            return Apoio::erros(array('produto' => 'Não pode ser vazio.'));
        }
        $destino = $alterar
            ? self::destinoGravado($contexto, 'T006', Apoio::id($dados['item'] ?? ''))
            : trim((string) ($documento['T005_Flag_Destino_Produto'] ?? ''));
        $cfopItem = self::cfopDoItem($contexto, (string) ($documento['T005_D024_Id'] ?? ''), $produtoId, $descricao, $destino, trim((string) ($documento['ufEntrega'] ?? '')));
        if (is_string($cfopItem) && !ctype_digit($cfopItem)) {
            return Apoio::geral($cfopItem);
        }
        $tabela = self::tabela((float) $preco, (float) $desconto);
        $totalLinha = number_format(round($quantidade * (float) $preco, 2), 2, '.', '');
        $itemId = Apoio::id($dados['item'] ?? '');
        if ($alterar && $itemId === '') {
            return Apoio::geral(Apoio::NAO_ACHADO);
        }
        $valores = array(
            'T006_Quantidade' => number_format($quantidade, 3, '.', ''),
            'T006_Percentual_Desconto' => number_format((float) $desconto, 1, '.', ''),
            'T006_Valor_Preco_Tabela' => number_format($tabela, 2, '.', ''),
            // O preço de tabela também é o original e o sem desconto (VEN001.php:4534-4536): o cálculo
            // do desconto da alçada (calculaPercentualDescontoOrcamento) parte dele.
            'T006_Valor_Preco_Sem_Desconto_Unitario' => number_format($tabela, 2, '.', ''),
            'T006_Valor_Preco_Original' => number_format($tabela, 2, '.', ''),
            'T006_Valor_Preco_Unitario' => $preco,
            'T006_Valor_Total_Preco' => $totalLinha,
        );
        if ($contexto->configuracao('precopadraoVendaProduto') === 'bruto') {
            $valores['T006_Valor_Preco_Original_Bruto'] = number_format($tabela, 2, '.', '');
            $valores['T006_Percentual_Desconto_Bruto'] = number_format((float) $desconto, 1, '.', '');
            $valores['T006_Valor_Preco_Bruto'] = $preco;
        }
        if ($produtoId !== '') {
            $valores['T006_D009_Id'] = $produtoId;
            // O item novo nasce com o código que o cliente usa para o produto (CodigoDoCliente).
            if (!$alterar) {
                $lembrado = CodigoDoCliente::lembrado($banco, (string) ($documento['T005_D024_Id'] ?? ''), $produtoId);
                if ($lembrado !== '') {
                    $valores['T006_Codigo_Substituto'] = Literal::texto($lembrado);
                }
            }
            $valores['T006_Codigo_Produto'] = Literal::texto((string) ($produto['D001_Codigo_Produto'] ?? ''));
            $valores['T006_Descricao_Produto'] = Literal::texto($descricao);
            // Unidade, NCM e origem como no item do orçamento: a NF-e lê do item do pedido.
            $unidade = Apoio::id((string) ($produto['D037_Id'] ?? ''));
            if ($unidade !== '') {
                $valores['T006_D037_Id'] = $unidade;
            }
            $ncm = Apoio::id((string) ($produto['D001_D005_Id'] ?? ''));
            if ($ncm !== '') {
                $valores['T006_D005_Id'] = $ncm;
            }
            // O faturar do legado confere o estoque por esta coluna (VEN002.php:2402), lida na inclusão
            // como no Gerar Pedido (VEN001.php:2757).
            if (is_numeric($produto['D009_Quantidade_Estoque_Liquido'] ?? null)) {
                $valores['T006_Quantidade_Estoque'] = (string) $produto['D009_Quantidade_Estoque_Liquido'];
            }
            if (preg_match('/^[0-8]$/', trim((string) ($produto['D001_Flag_Origem_Produto'] ?? ''))) === 1) {
                $valores['T006_Flag_Origem_Produto'] = Literal::texto(trim((string) $produto['D001_Flag_Origem_Produto']));
            }
        }
        if (is_string($cfopItem) && $cfopItem !== '') {
            $valores['T006_D006_Id'] = $cfopItem;
        }
        // O item novo leva o destino do cabeçalho (ven001/form_func-js.php:36), que a regra de CFOP usou.
        if (!$alterar && $destino !== '') {
            $valores['T006_Flag_Destino_Produto'] = Literal::texto($destino);
        }
        $existentes = self::linhas($contexto, 'T006', 'T006_T005_Id', $chave);
        if ($existentes === null) {
            return Apoio::geral(Apoio::FALHA);
        }
        if ($alterar) {
            $sets = array();
            foreach ($valores as $coluna => $valor) {
                $sets[] = $coluna . ' = ' . $valor;
            }
            $passos = array('UPDATE T006 SET ' . implode(', ', $sets) . ' WHERE T006_Id = ' . $itemId . ' AND T006_T005_Id = ' . $chave);
            $existentes = array_values(array_filter($existentes, static fn (array $linha): bool => (string) ($linha['T006_Id'] ?? '') !== $itemId));
        } else {
            $proximo = 1;
            foreach ($existentes as $linha) {
                $proximo = max($proximo, ((int) ($linha['T006_Item'] ?? 0)) + 1);
            }
            $valores['T006_T005_Id'] = $chave;
            $valores['T006_Item'] = (string) $proximo;
            $valores['T006_C004_Id'] = (string) $contexto->empresa;
            $passos = array(
                'INSERT INTO T006 (' . implode(', ', array_keys($valores)) . ') VALUES (' . implode(', ', array_values($valores)) . ')',
            );
        }
        $existentes[] = array(
            'T006_Quantidade' => $quantidade,
            'T006_Valor_Preco_Tabela' => $tabela,
            'T006_Valor_Preco_Unitario' => (float) $preco,
            'T006_Valor_Total_Preco' => (float) $totalLinha,
        );
        $passos[] = self::totais('T005', 'T005_Id', $chave, $existentes, 'T006', (float) ($documento['T005_Valor_Frete'] ?? 0));
        [$gerado, $gravou] = Apoio::gravar($banco, $passos);
        if ($gravou === null) {
            return Apoio::geral(Apoio::FALHA);
        }
        return Apoio::ok($alterar ? $itemId : ($gerado !== '' ? $gerado : $chave));
    }

    private static function removerPedido(Contexto $contexto, string $chave, string $item): array
    {
        $documento = Cabecalho::pedidoDaEmpresa($contexto, $chave);
        if (is_string($documento)) {
            return Apoio::geral($documento);
        }
        $linhas = self::linhas($contexto, 'T006', 'T006_T005_Id', $chave);
        if ($linhas === null) {
            return Apoio::geral(Apoio::FALHA);
        }
        $ficam = array();
        $achou = false;
        foreach ($linhas as $linha) {
            if ((string) ($linha['T006_Id'] ?? '') === $item) {
                $achou = true;
                continue;
            }
            $ficam[] = $linha;
        }
        if (!$achou) {
            return Apoio::geral(Apoio::NAO_ACHADO);
        }
        usort($ficam, static fn (array $a, array $b): int => ((int) ($a['T006_Item'] ?? 0)) <=> ((int) ($b['T006_Item'] ?? 0)));
        $passos = array('DELETE FROM T006 WHERE T006_Id = ' . $item . ' AND T006_T005_Id = ' . $chave);
        $numero = 1;
        foreach ($ficam as $linha) {
            $id = Apoio::id((string) ($linha['T006_Id'] ?? ''));
            if ($id !== '' && (int) ($linha['T006_Item'] ?? 0) !== $numero) {
                $passos[] = 'UPDATE T006 SET T006_Item = ' . $numero . ' WHERE T006_Id = ' . $id . ' AND T006_T005_Id = ' . $chave;
            }
            $numero++;
        }
        $passos[] = self::totais('T005', 'T005_Id', $chave, $ficam, 'T006', (float) ($documento['T005_Valor_Frete'] ?? 0));
        [, $gravou] = Apoio::gravar($contexto->banco, $passos);
        if ($gravou === null) {
            return Apoio::geral(Apoio::FALHA);
        }
        return Apoio::ok($item);
    }
}
