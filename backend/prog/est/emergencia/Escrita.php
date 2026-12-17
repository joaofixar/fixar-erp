<?php

namespace Fx\Prog\Est\Emergencia;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;

/**
 * Cotação de emergência, manual e automática, a transferência, o estoque da loja e a ordem de
 * produção (est009/grid_func-ajax.php:418, 574, 623, 687, 751, 844 e 859; EST015.php:8836 e 9050;
 * EST009.php:55; est017/grid_func-ajax.php:12 e EST017.php:15).
 *
 * shortcut: o GET_LOCK do grupo, a CFOP, as alíquotas, o CAD002 e os processos T262 da OP ficam de
 * fora. A transferência grava o cabeçalho e o item (EST016.php:5511 e 5650), sem o loop de alíquota.
 */
final class Escrita
{
    public const NENHUM_COTAR = 'Não foi selecionado nenhum item para cotar.';
    public const NENHUM = 'Nenhum produto foi selecionado';
    public const NENHUM_ITEM = 'Não foi selecionado nenhum item.';
    public const NENHUM_OP = 'Nenhum produto foi selecionado, por favor verifique!';
    public const SEM_COTACAO = 'Não foi possível localizar a cotação informada, verifique o número da cotação!';
    public const SEM_FORNECEDOR = 'Existe um produto sem fornecedor.';
    public const SEM_FORNECEDORES = 'Existem %d produtos sem fornecedor.';
    public const SEM_ENGENHARIA = 'Há um item produzido sem engenharia';
    public const SEM_ENGENHARIAS = 'Existem produtos produzidos sem engenharia!';
    public const SEM_QUANTIDADE = 'Não exitem itens marcados com quantidade para comprar';
    public const LOJA_OK = 'Transferência realizada com sucesso.';
    public const OP_OK = 'Ordem de produção gerada com sucesso';

    /** @param list<string> $ids @return array{ok: bool, geral?: string} */
    public static function marcar(Contexto $contexto, string $tabela, string $campo, string $valor, array $ids): array
    {
        $ids = self::ids($ids);
        $valor = $valor === 'S' ? 'S' : 'N';
        $comprador = $valor === 'S' ? (string) $contexto->usuario : '0';
        if ($ids === array() || $contexto->banco === null) {
            return array('ok' => false, 'geral' => self::NENHUM_COTAR);
        }
        $lista = implode(', ', $ids);
        if ($tabela === 'T004') {
            $sql = "UPDATE T004 SET T004_Flag_Gerar_Cotacao = '" . $valor . "', T004_C007_Id_Comprador = " . $comprador
                . ' WHERE T004_Id IN (' . $lista . ')';
        } elseif ($campo === 'producao') {
            $sql = "UPDATE T006 SET T006_Flag_Gerar_Producao = '" . $valor . "', T006_C007_Id_Comprador = " . $comprador
                . ' WHERE T006_Id IN (' . $lista . ')';
        } else {
            $sql = "UPDATE T006 SET T006_Flag_Gerar_Cotacao = '" . $valor . "', T006_C007_Id_Comprador = " . $comprador
                . ' WHERE T006_Id IN (' . $lista . ')';
        }
        if ($contexto->banco->executar($sql) === false) {
            return array('ok' => false, 'geral' => self::NENHUM_COTAR);
        }
        return array('ok' => true);
    }

    /** @return array{ok: bool, geral?: string, confirmar?: string, chave?: string} */
    public static function manual(Contexto $contexto, string $origem, string $confirmado, string $cotacao): array
    {
        $conta = self::conta($contexto, $origem);
        if (isset($conta['geral'])) {
            return array('ok' => false, 'geral' => $conta['geral']);
        }
        if ($confirmado !== 'S') {
            return array('ok' => false, 'confirmar' => 'Deseja iniciar uma cotação dos ' . $conta['total'] . ' itens selecionados?');
        }
        if ($contexto->banco === null || !ctype_digit($cotacao)) {
            return array('ok' => false, 'geral' => self::SEM_COTACAO);
        }
        $existe = $contexto->banco->consultar("SELECT 'fx_emerg_existe' AS fx_origem, T218_Id FROM T218 WHERE T218_Id = " . $cotacao);
        if (!is_array($existe) || !isset($existe[0]['T218_Id'])) {
            return array('ok' => false, 'geral' => self::SEM_COTACAO);
        }
        $linhas = self::linhas($contexto, $origem, 'fx_emerg_manual');
        if ($linhas === array()) {
            return array('ok' => false, 'geral' => self::NENHUM_COTAR);
        }
        if (!$contexto->banco->iniciar()) {
            return array('ok' => false, 'geral' => self::NENHUM_COTAR);
        }
        if (!self::itens($contexto, $cotacao, $origem, $linhas)) {
            $contexto->banco->desfazer();
            return array('ok' => false, 'geral' => self::NENHUM_COTAR);
        }
        if (!$contexto->banco->confirmar()) {
            $contexto->banco->desfazer();
            return array('ok' => false, 'geral' => self::NENHUM_COTAR);
        }
        return array('ok' => true, 'chave' => $cotacao);
    }

    /** @return array{ok: bool, geral?: string, confirmar?: string, chave?: string} */
    public static function automatica(Contexto $contexto, string $origem, string $confirmado): array
    {
        $grupos = self::grupos($contexto, $origem);
        if (isset($grupos['geral'])) {
            return array('ok' => false, 'geral' => (string) $grupos['geral']);
        }
        if ($confirmado !== 'S') {
            $nomes = array();
            foreach ($grupos as $grupo) {
                $nomes[] = $grupo['nome'] . ' ' . $grupo['total'] . ' produtos';
            }
            $quantidade = count($nomes);
            $cabeca = $quantidade > 1
                ? 'Serão geradas ' . $quantidade . ' cotações para os fornecedores: '
                : 'Será gerada uma cotação para o fornecedor: ';
            return array('ok' => false, 'confirmar' => $cabeca . implode('; ', $nomes));
        }
        $banco = $contexto->banco;
        if ($banco === null || !$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::NENHUM);
        }
        $numero = $banco->consultar("SELECT 'fx_emerg_numero' AS fx_origem, COALESCE(MAX(T218_Grupo), 0) + 1 AS proximo FROM T218");
        $grupoNumero = is_array($numero) && isset($numero[0]['proximo']) ? (int) $numero[0]['proximo'] : 1;
        if ($grupoNumero <= 0) {
            $grupoNumero = 1;
        }
        $st = $contexto->configuracao('comprasCalcularST') === 'S' ? 'S' : 'N';
        $ipi = $contexto->configuracao('comprasCalcularIPI') === 'S' ? 'S' : 'N';
        $icms = $contexto->configuracao('comprasCalcularICMS') === 'S' ? 'S' : 'N';
        $primeira = '';
        foreach ($grupos as $grupo) {
            $contatos = $banco->consultar(
                "SELECT 'fx_emerg_contato' AS fx_origem, T218_D013_Id FROM T218 WHERE T218_C007_Id_Vendedor_Interno = " . $contexto->usuario
                . ' AND T218_D024_Id = ' . (int) $grupo['id'] . ' AND T218_D013_Id > 0 ORDER BY T218_Id DESC LIMIT 1'
            );
            $contato = is_array($contatos) && isset($contatos[0]['T218_D013_Id']) ? (string) $contatos[0]['T218_D013_Id'] : '0';
            $cotacao = self::inserir($banco, 'T218', array(
                'T218_D024_Id' => $grupo['id'],
                'T218_C004_Id' => (string) $contexto->empresa,
                'T218_D013_Id' => $contato,
                'T218_C007_Id_Vendedor_Interno' => (string) $contexto->usuario,
                'T218_Data_Emissao' => 'CURDATE()',
                'T218_Flag_Acp' => '6',
                'T218_Grupo' => (string) $grupoNumero,
                'T218_Flag_Calcular_ST' => $st,
                'T218_Flag_Calcular_IPI' => $ipi,
                'T218_Flag_Calcular_ICMS' => $icms,
            ));
            if ($cotacao === false || $banco->executar('INSERT INTO T218A (T218A_T218_Id, T218A_Hora_Emissao) VALUES (' . $cotacao . ', CURTIME())') === false) {
                $banco->desfazer();
                return array('ok' => false, 'geral' => self::NENHUM);
            }
            $primeira = $primeira === '' ? $cotacao : $primeira;
            $linhas = self::linhas($contexto, $origem, 'fx_emerg_linhas', array($grupo['ids']));
            if (!self::itens($contexto, $cotacao, $origem, $linhas)) {
                $banco->desfazer();
                return array('ok' => false, 'geral' => self::NENHUM);
            }
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::NENHUM);
        }
        return array('ok' => true, 'chave' => $primeira);
    }

    /** @return array{ok: bool, geral?: string, confirmar?: string, chave?: string, abrir?: array{chave: string, titulo: string, rota: string}} */
    public static function transferencia(Contexto $contexto, string $confirmado, string $empresa): array
    {
        if ($contexto->banco === null) {
            return array('ok' => false, 'geral' => self::NENHUM_ITEM);
        }
        $conta = $contexto->banco->consultar(
            "SELECT 'fx_ot_conta' AS fx_origem, COUNT(*) AS total FROM T006"
            . " WHERE T006_Flag_Gerar_Cotacao = 'S' AND IFNULL(T219_T218_Id, 0) = 0 AND T006_C007_Id_Comprador = " . $contexto->usuario
        );
        $total = is_array($conta) && isset($conta[0]['total']) ? (int) $conta[0]['total'] : 0;
        if ($total <= 0) {
            return array('ok' => false, 'geral' => self::NENHUM_ITEM);
        }
        if ($confirmado !== 'S') {
            $texto = $total > 1
                ? 'Deseja gerar uma Ordem de Transferência para os ' . $total . ' itens selecionados?'
                : 'Deseja gerar uma Ordem de Transferência para ' . $total . ' item selecionado?';
            return array('ok' => false, 'confirmar' => $texto);
        }
        if (!ctype_digit($empresa)) {
            return array('ok' => false, 'geral' => self::SEM_QUANTIDADE);
        }
        $linhas = $contexto->banco->consultar(
            "SELECT 'fx_ot_linhas' AS fx_origem, T006_Id, D049_Id, D009_Id, D001_Codigo_Produto, Falta FROM T006"
            . " WHERE T006_Flag_Gerar_Cotacao = 'S' AND T006_C007_Id_Comprador = " . $contexto->usuario . ' AND Falta > 0'
        );
        $linhas = is_array($linhas) ? $linhas : array();
        if ($linhas === array()) {
            return array('ok' => false, 'geral' => self::SEM_QUANTIDADE);
        }
        $faltas = array();
        foreach ($linhas as $linha) {
            $estoque = $contexto->banco->consultar(
                "SELECT 'fx_ot_estoque' AS fx_origem, D009_Quantidade_Estoque_Liquido FROM D009 WHERE D009_D049_Id = "
                . (int) ($linha['D049_Id'] ?? 0) . ' AND D009_C004_Id = ' . $empresa
            );
            $disponivel = is_array($estoque) && isset($estoque[0]['D009_Quantidade_Estoque_Liquido'])
                ? (float) $estoque[0]['D009_Quantidade_Estoque_Liquido'] : -1;
            if ($disponivel < 0) {
                return array('ok' => false, 'geral' => 'O item ' . (string) ($linha['D049_Id'] ?? '') . ' não foi encontrado na empresa ' . $empresa . '. Por favor, contate o suporte.');
            }
            if ((float) ($linha['Falta'] ?? 0) > $disponivel) {
                $faltas[] = 'O produto ' . (string) ($linha['D001_Codigo_Produto'] ?? '') . ' não possui estoque suficiente, requerido: '
                    . (string) ($linha['Falta'] ?? '') . ' - disponível: ' . (string) $estoque[0]['D009_Quantidade_Estoque_Liquido'];
            }
        }
        if ($faltas !== array()) {
            return array('ok' => false, 'geral' => implode('<br/>', $faltas));
        }
        $origem = $contexto->banco->consultar(
            "SELECT 'fx_ot_empresa' AS fx_origem, C004_D024_Id, D024_Flag_Revenda_Consumidor FROM C004"
            . ' LEFT JOIN D024 ON D024_Id = C004_D024_Id WHERE C004_Id = ' . $empresa
        );
        $fornecedor = is_array($origem) && isset($origem[0]['C004_D024_Id']) ? (string) $origem[0]['C004_D024_Id'] : '';
        if ($fornecedor === '') {
            return array('ok' => false, 'geral' => self::SEM_QUANTIDADE);
        }
        if (!$contexto->banco->iniciar()) {
            return array('ok' => false, 'geral' => self::SEM_QUANTIDADE);
        }
        $ordem = self::inserir($contexto->banco, 'T224', array(
            'T224_Flag_Tipo' => '2',
            'T224_D024_Id' => $fornecedor,
            'T224_C004_Id' => (string) $contexto->empresa,
            'T224_C007_Id_Vendedor_Interno' => (string) $contexto->usuario,
            'T224_Flag_ACP' => '6',
            'T224_Flag_Status' => '0',
            'T224_Data_Emissao' => 'CURDATE()',
            'T224_Flag_Situacao' => '1',
            'T224_Flag_Revenda_Consumidor' => (string) ($origem[0]['D024_Flag_Revenda_Consumidor'] ?? ''),
        ));
        if ($ordem === false) {
            $contexto->banco->desfazer();
            return array('ok' => false, 'geral' => self::SEM_QUANTIDADE);
        }
        foreach ($linhas as $linha) {
            $local = $contexto->banco->consultar(
                "SELECT 'fx_ot_local' AS fx_origem, D009_Id, D001_Codigo_Produto, D001_Descricao_Produto, D001_D037_Id FROM D049"
                . ' LEFT JOIN D009 ON D009_D049_Id = D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id'
                . ' WHERE D049_Id = ' . (int) ($linha['D049_Id'] ?? 0) . ' AND D009_C004_Id = ' . $contexto->empresa
            );
            $produto = is_array($local) && isset($local[0]) ? $local[0] : array();
            $item = self::inserir($contexto->banco, 'T225', array(
                'T225_T224_Id' => $ordem,
                'T225_C004_Id' => (string) $contexto->empresa,
                'T225_D009_Id' => (string) ($produto['D009_Id'] ?? $linha['D009_Id'] ?? ''),
                'T225_D037_Id' => (string) ($produto['D001_D037_Id'] ?? ''),
                'T225_Codigo_Produto' => (string) ($produto['D001_Codigo_Produto'] ?? $linha['D001_Codigo_Produto'] ?? ''),
                'T225_Descricao_Produto' => (string) ($produto['D001_Descricao_Produto'] ?? ''),
                'T225_Quantidade' => (string) ($linha['Falta'] ?? ''),
                'T225_T006_Id' => (string) ($linha['T006_Id'] ?? ''),
            ));
            $pedido = (string) ($linha['T006_Id'] ?? '');
            if ($item === false || !ctype_digit($pedido) || $contexto->banco->executar(
                "UPDATE T006 SET T006_Flag_Gerar_Cotacao = 'N' WHERE T006_Id = " . $pedido
            ) === false) {
                $contexto->banco->desfazer();
                return array('ok' => false, 'geral' => self::SEM_QUANTIDADE);
            }
        }
        if (!$contexto->banco->confirmar()) {
            $contexto->banco->desfazer();
            return array('ok' => false, 'geral' => self::SEM_QUANTIDADE);
        }
        return array(
            'ok' => true,
            'chave' => $ordem,
            'abrir' => array('chave' => $ordem, 'titulo' => 'Ordem de compra', 'rota' => '/fx/est/ordens/'),
        );
    }

    /** @return array{ok: bool, geral?: string} */
    public static function loja(Contexto $contexto): array
    {
        if ($contexto->banco === null) {
            return array('ok' => false, 'geral' => self::NENHUM);
        }
        $linhas = $contexto->banco->consultar(
            "SELECT 'fx_loja_linhas' AS fx_origem, T006_Id, T006_D024_Id, T006_D009_Id, T006_T066_Id, T006_C004_Id,"
            . ' T006_Codigo_Produto, Falta, D009_Quantidade_Estoque_Loja, T006_Valor_Preco_Unitario, T006_Valor_Custo_Unitario, D004_Id_Destino'
            . " FROM T006 WHERE T006_Flag_Gerar_Cotacao = 'S'"
        );
        $linhas = is_array($linhas) ? $linhas : array();
        if ($linhas === array()) {
            return array('ok' => false, 'geral' => self::NENHUM);
        }
        $semLocal = array();
        $semEstoque = array();
        $locais = array();
        foreach ($linhas as $indice => $linha) {
            $local = $contexto->banco->consultar(
                "SELECT 'fx_loja_local' AS fx_origem, T066_Id, D004_Id FROM T066 LEFT JOIN D004 ON T066_D004_Id = D004_Id"
                . " WHERE D004_Local = 'LOJA' AND T066_D009_Id = " . (int) ($linha['T006_D009_Id'] ?? 0)
            );
            $t066 = is_array($local) && isset($local[0]['T066_Id']) ? (string) $local[0]['T066_Id'] : '';
            $locais[$indice] = is_array($local) && isset($local[0]) ? $local[0] : array();
            if ($t066 === '') {
                $semLocal[] = (string) ($linha['T006_Codigo_Produto'] ?? '');
            } elseif ((float) ($linha['D009_Quantidade_Estoque_Loja'] ?? 0) < (float) ($linha['Falta'] ?? 0)) {
                $semEstoque[] = (string) ($linha['T006_Codigo_Produto'] ?? '');
            }
        }
        if ($semLocal !== array() || $semEstoque !== array()) {
            $mensagem = '';
            if ($semLocal !== array()) {
                $mensagem .= 'Não há locação LOJA vinculada nos itens:<br>' . implode(',', $semLocal) . '<br><br>';
            }
            if ($semEstoque !== array()) {
                $mensagem .= 'Não há quantidade suficiente no estoque loja para suprir o que está em falta nos itens:<br>' . implode(',', $semEstoque) . '<br><br>';
            }
            return array('ok' => false, 'geral' => $mensagem . 'Processo abortado.');
        }
        if (!$contexto->banco->iniciar()) {
            return array('ok' => false, 'geral' => self::NENHUM);
        }
        foreach ($linhas as $indice => $linha) {
            $loja = $locais[$indice];
            $saida = self::movimento($contexto, $linha, (string) ($loja['T066_Id'] ?? ''), (string) ($loja['D004_Id'] ?? ''), 'S');
            $entrada = $saida !== false ? self::movimento($contexto, $linha, (string) ($linha['T006_T066_Id'] ?? ''), (string) ($linha['D004_Id_Destino'] ?? '0'), 'E') : false;
            $pedido = (string) ($linha['T006_Id'] ?? '');
            if ($saida === false || $entrada === false || !ctype_digit($pedido) || $contexto->banco->executar(
                "UPDATE T006 SET T006_Flag_Gerar_Cotacao = 'N' WHERE T006_Id = " . $pedido
            ) === false) {
                $contexto->banco->desfazer();
                return array('ok' => false, 'geral' => self::NENHUM);
            }
        }
        if (!$contexto->banco->confirmar()) {
            $contexto->banco->desfazer();
            return array('ok' => false, 'geral' => self::NENHUM);
        }
        return array('ok' => true, 'geral' => self::LOJA_OK);
    }

    /** @return array{ok: bool, geral?: string, confirmar?: string, chave?: string} */
    public static function producao(Contexto $contexto, string $confirmado): array
    {
        if ($contexto->banco === null) {
            return array('ok' => false, 'geral' => self::NENHUM_OP);
        }
        $linhas = $contexto->banco->consultar(
            "SELECT 'fx_op_linhas' AS fx_origem, T006_Id, D009_Id, D001_Id, Saldo, T006_Codigo_Produto, D001_Descricao_Produto, D037_Unidade"
            . " FROM T006 WHERE T006_Flag_Gerar_Producao = 'S' AND T006_C007_Id_Comprador = " . $contexto->usuario
        );
        $linhas = is_array($linhas) ? $linhas : array();
        if ($linhas === array()) {
            return array('ok' => false, 'geral' => self::NENHUM_OP);
        }
        if ($confirmado !== 'S') {
            $texto = 'Os produtos abaixo serão incluídos na ordem de produção';
            foreach ($linhas as $linha) {
                $texto .= ' ' . (string) ($linha['T006_Codigo_Produto'] ?? '') . ' - ' . (string) ($linha['D001_Descricao_Produto'] ?? '')
                    . ' - ' . (string) ($linha['Saldo'] ?? '') . ' ' . (string) ($linha['D037_Unidade'] ?? '');
            }
            return array('ok' => false, 'confirmar' => $texto);
        }
        if (!$contexto->banco->iniciar()) {
            return array('ok' => false, 'geral' => self::NENHUM_OP);
        }
        $ordem = self::inserir($contexto->banco, 'T255', array(
            'T255_C004_Id' => (string) $contexto->empresa,
            'T255_C007_Id' => (string) $contexto->usuario,
            'T255_Data_Emissao' => 'CURDATE()',
            'T255_Flag_Status' => '0',
        ));
        if ($ordem === false || $contexto->banco->executar('INSERT INTO T255A (T255A_T255_Id) VALUES (' . $ordem . ')') === false) {
            $contexto->banco->desfazer();
            return array('ok' => false, 'geral' => self::NENHUM_OP);
        }
        foreach ($linhas as $linha) {
            $pedido = (string) ($linha['T006_Id'] ?? '');
            $item = self::inserir($contexto->banco, 'T256', array(
                'T256_T255_Id' => $ordem,
                'T256_D009_Id' => (string) ($linha['D009_Id'] ?? ''),
                'T256_Quantidade' => (string) ($linha['Saldo'] ?? ''),
                'T256_Quantidade_Saldo' => (string) ($linha['Saldo'] ?? ''),
                'T256_T006_Id' => $pedido,
            ));
            if ($item === false) {
                $contexto->banco->desfazer();
                return array('ok' => false, 'geral' => self::NENHUM_OP);
            }
            if (ctype_digit($pedido) && (int) $pedido > 0 && $contexto->banco->executar(
                'INSERT INTO T256A (T256A_T256_Id, T256A_T256_Id_Op_Pai, T256A_Data_Inicio) VALUES (' . $item . ', 0, CURDATE())'
            ) === false) {
                $contexto->banco->desfazer();
                return array('ok' => false, 'geral' => self::NENHUM_OP);
            }
            $ja = $contexto->banco->consultar("SELECT 'fx_op_ja' AS fx_origem, T261_Id FROM T261 WHERE T261_T006_Id = " . (int) $pedido);
            if (is_array($ja) && isset($ja[0]['T261_Id'])) {
                foreach ($ja as $composicao) {
                    $id = (string) ($composicao['T261_Id'] ?? '');
                    if (ctype_digit($id) && $contexto->banco->executar('UPDATE T261 SET T261_T256_Id = ' . $item . ' WHERE T261_Id = ' . $id) === false) {
                        $contexto->banco->desfazer();
                        return array('ok' => false, 'geral' => self::NENHUM_OP);
                    }
                }
                continue;
            }
            if ($contexto->banco->executar(
                'INSERT INTO T261 (T261_D001_Id_Composicao, T261_Quantidade, T261_T256_Id, T261_T006_Id)'
                . ' SELECT D074_D001_Id_Composicao, D074_Quantidade, ' . $item . ', ' . (int) $pedido
                . ' FROM D074 LEFT JOIN D001 ON D001_Id = D074_D001_Id_Composicao LEFT JOIN D049 ON D001_Id = D049_D001_Id'
                . ' LEFT JOIN D009 ON D049_Id = D009_D049_Id WHERE D074_D001_Id = ' . (int) ($linha['D001_Id'] ?? 0)
                . ' AND D009_C004_Id = ' . $contexto->empresa
            ) === false) {
                $contexto->banco->desfazer();
                return array('ok' => false, 'geral' => self::NENHUM_OP);
            }
        }
        if (!$contexto->banco->confirmar()) {
            $contexto->banco->desfazer();
            return array('ok' => false, 'geral' => self::NENHUM_OP);
        }
        return array('ok' => true, 'geral' => self::OP_OK, 'chave' => $ordem);
    }

    /** @return array{total: string}|array{geral: string} */
    private static function conta(Contexto $contexto, string $origem): array
    {
        if ($contexto->banco === null) {
            return array('geral' => self::NENHUM_COTAR);
        }
        if ($origem === 'pedido') {
            $engenharia = $contexto->banco->consultar(
                "SELECT 'fx_ped_eng' AS fx_origem, COUNT(*) AS sem FROM T006"
                . " WHERE T006_Flag_Gerar_Cotacao = 'S' AND T006_C007_Id_Comprador = " . $contexto->usuario
                . " AND IFNULL(D049_Flag_Tipo, 'CP') IN ('PD', 'IN') AND D074_Id IS NULL"
            );
            $sem = is_array($engenharia) && isset($engenharia[0]['sem']) ? (int) $engenharia[0]['sem'] : 0;
            if ($sem === 1) {
                return array('geral' => self::SEM_ENGENHARIA);
            }
            if ($sem > 1) {
                return array('geral' => self::SEM_ENGENHARIAS);
            }
        }
        $tabela = $origem === 'pedido' ? 'T006' : 'T004';
        $linhas = $contexto->banco->consultar(
            "SELECT 'fx_emerg_conta' AS fx_origem, COUNT(DISTINCT " . $tabela . "_Id) AS total FROM " . $tabela
            . " WHERE " . $tabela . "_Flag_Gerar_Cotacao = 'S' AND " . $tabela . '_C007_Id_Comprador = ' . $contexto->usuario
        );
        $total = is_array($linhas) && isset($linhas[0]['total']) ? (int) $linhas[0]['total'] : 0;
        return $total > 0 ? array('total' => (string) $total) : array('geral' => self::NENHUM_COTAR);
    }

    /** @return list<array{id: string, nome: string, total: string, ids: string}>|array{geral: string} */
    private static function grupos(Contexto $contexto, string $origem): array
    {
        $falha = self::conta($contexto, $origem);
        if (isset($falha['geral']) && $falha['geral'] !== self::NENHUM_COTAR) {
            return $falha;
        }
        if ($contexto->banco === null) {
            return array('geral' => self::NENHUM);
        }
        $tabela = $origem === 'pedido' ? 'T006' : 'T004';
        $linhas = $contexto->banco->consultar(
            "SELECT 'fx_emerg_grupo' AS fx_origem, Fornecedor.D024_Id, Fornecedor.D024_Nome_Empresa, GROUP_CONCAT(" . $tabela . '_Id) AS ids, COUNT(' . $tabela . '_Id) AS total FROM ' . $tabela
            . ' LEFT JOIN T241 ON T241_D001_Id = D001_Id LEFT JOIN D024 AS Fornecedor ON T241_D024_Id = Fornecedor.D024_Id'
            . " WHERE " . $tabela . "_Flag_Gerar_Cotacao = 'S' AND " . $tabela . '_C007_Id_Comprador = ' . $contexto->usuario
            . ' GROUP BY Fornecedor.D024_Id'
        );
        if (!is_array($linhas) || $linhas === array()) {
            return array('geral' => self::NENHUM);
        }
        $sem = 0;
        $grupos = array();
        foreach ($linhas as $linha) {
            if ((int) ($linha['D024_Id'] ?? 0) <= 0) {
                $sem += (int) ($linha['total'] ?? 0);
                continue;
            }
            $grupos[] = array(
                'id' => (string) $linha['D024_Id'],
                'nome' => (string) ($linha['D024_Nome_Empresa'] ?? ''),
                'total' => (string) ($linha['total'] ?? '0'),
                'ids' => (string) ($linha['D009_Ids'] ?? $linha['ids'] ?? ''),
            );
        }
        if ($sem > 0) {
            return array('geral' => $sem === 1 ? self::SEM_FORNECEDOR : sprintf(self::SEM_FORNECEDORES, $sem));
        }
        return $grupos === array() ? array('geral' => self::NENHUM) : $grupos;
    }

    /** @param list<string> $ids @return list<array<string, string>> */
    private static function linhas(Contexto $contexto, string $origem, string $marca, array $ids = array()): array
    {
        $tabela = $origem === 'pedido' ? 'T006' : 'T004';
        if ($ids === array()) {
            $filtro = $tabela . "_Flag_Gerar_Cotacao = 'S' AND " . $tabela . '_C007_Id_Comprador = ' . $contexto->usuario;
        } else {
            $lista = array();
            foreach ($ids as $parte) {
                foreach (explode(',', (string) $parte) as $id) {
                    if (ctype_digit(trim($id))) {
                        $lista[] = trim($id);
                    }
                }
            }
            $filtro = $lista === array() ? '1 = 0' : $tabela . '_Id IN (' . implode(', ', $lista) . ')';
        }
        $colunas = $origem === 'pedido'
            ? 'T006_Id, D001_Codigo_Produto, D001_Descricao_Produto, Qtde_Comprar, D009_Id, T006_Valor_Preco_Sem_Desconto_Unitario, D009_C004_Id, D005_Id, D037_Id, D083_Codigo_Produto_Fornecedor, D049_Flag_Tipo, D001_Id'
            : 'T004_Id, D001_Codigo_Produto, D001_Descricao_Produto, quantidade, D009_Id, T004_Valor_Preco_Sem_Desconto_Unitario, D009_C004_Id, D005_Id, D037_Id, D049_Origem_Mercadoria, D083_Codigo_Produto_Fornecedor';
        $linhas = $contexto->banco?->consultar("SELECT '" . $marca . "' AS fx_origem, " . $colunas . ' FROM ' . $tabela . ' WHERE ' . $filtro);
        return is_array($linhas) ? $linhas : array();
    }

    /** @param list<array<string, string>> $linhas */
    private static function itens(Contexto $contexto, string $cotacao, string $origem, array $linhas): bool
    {
        $banco = $contexto->banco;
        $item = 1;
        foreach ($linhas as $linha) {
            $produzido = $origem === 'pedido' && in_array((string) ($linha['D049_Flag_Tipo'] ?? 'CP'), array('PD', 'IN'), true);
            if ($produzido) {
                $componentes = $banco->consultar(
                    "SELECT 'fx_ped_comp' AS fx_origem, D009_Id, D009_C004_Id, D037_Id, D005_Id, D083_Codigo_Produto_Fornecedor,"
                    . ' D001_Codigo_Produto, D001_Descricao_Produto, D074_Quantidade FROM D074 WHERE D074_D001_Id = ' . (int) ($linha['D001_Id'] ?? 0)
                    . ' AND D009_C004_Id = ' . $contexto->empresa
                );
                foreach (is_array($componentes) ? $componentes : array() as $componente) {
                    $quantidade = (float) ($linha['Qtde_Comprar'] ?? 0) * (float) ($componente['D074_Quantidade'] ?? 0);
                    if (self::item($banco, $cotacao, $origem, $componente, (string) $quantidade, (string) ($linha['T006_Id'] ?? ''), $item) === false) {
                        return false;
                    }
                    $item++;
                }
                continue;
            }
            $quantidade = $origem === 'pedido' ? (string) ($linha['Qtde_Comprar'] ?? '') : (string) ($linha['quantidade'] ?? '');
            $ligacao = $origem === 'pedido' ? (string) ($linha['T006_Id'] ?? '') : (string) ($linha['T004_Id'] ?? '');
            if (self::item($banco, $cotacao, $origem, $linha, $quantidade, $ligacao, $item) === false) {
                return false;
            }
            $item++;
        }
        return true;
    }

    /** @param array<string, string> $linha */
    private static function item(\Fx\Framework\Banco\Conexao $banco, string $cotacao, string $origem, array $linha, string $quantidade, string $ligacao, int $item): string|false
    {
        $custo = $origem === 'pedido' && !isset($linha['T006_Valor_Preco_Sem_Desconto_Unitario']) && isset($linha['D074_Quantidade'])
            ? '0'
            : (string) ($linha['T004_Valor_Preco_Sem_Desconto_Unitario'] ?? $linha['T006_Valor_Preco_Sem_Desconto_Unitario'] ?? '0');
        $campos = array(
            'T219_T218_Id' => $cotacao,
            'T219_C004_Id' => (string) ($linha['D009_C004_Id'] ?? ''),
            'T219_Codigo_Produto' => (string) ($linha['D001_Codigo_Produto'] ?? ''),
            'T219_Codigo_Substituto' => (string) ($linha['D083_Codigo_Produto_Fornecedor'] ?? ''),
            'T219_Descricao_Produto' => (string) ($linha['D001_Descricao_Produto'] ?? ''),
            'T219_Quantidade' => $quantidade,
            'T219_Valor_Custo_Unitario' => $custo,
            'T219_D009_Id' => (string) ($linha['D009_Id'] ?? ''),
            'T219_Item' => (string) $item,
            'T219_D037_Id' => (string) ($linha['D037_Id'] ?? ''),
            'T219_D005_Id' => (string) ($linha['D005_Id'] ?? ''),
        );
        if ($origem === 'pedido') {
            $campos['T219_T006_Id'] = $ligacao;
        } else {
            $campos['T219_Flag_Origem_Produto'] = (string) ($linha['D049_Origem_Mercadoria'] ?? '');
            $campos['T219_T004_Id'] = $ligacao;
        }
        return self::inserir($banco, 'T219', $campos);
    }

    /** @param array<string, string> $linha */
    private static function movimento(Contexto $contexto, array $linha, string $locacao, string $local, string $operacao): string|false
    {
        $id = self::inserir($contexto->banco, 'T001', array(
            'T001_D024_Id_Cliente' => (string) ($linha['T006_D024_Id'] ?? ''),
            'T001_D024_Id' => (string) ($linha['T006_D024_Id'] ?? ''),
            'T001_D009_Id' => (string) ($linha['T006_D009_Id'] ?? ''),
            'T001_T066_Id' => $locacao,
            'T001_C004_Id' => (string) ($linha['T006_C004_Id'] ?? ''),
            'T001_Codigo_Produto' => (string) ($linha['T006_Codigo_Produto'] ?? ''),
            'T001_Data_Lancamento' => 'CURDATE()',
            'T001_Descricao_Operacao' => 'Transferência loja',
            'T001_Quantidade' => (string) ($linha['Falta'] ?? ''),
            'T001_Flag_Operacao' => $operacao,
            'T001_Valor_Preco_Unitario' => (string) ($linha['T006_Valor_Preco_Unitario'] ?? ''),
            'T001_Valor_Custo_Unitario' => (string) ($linha['T006_Valor_Custo_Unitario'] ?? ''),
            'T001_Flag_Atualiza_Custo' => 'N',
            'T001_D004_Id' => $local,
            'T001_T006_Id' => (string) ($linha['T006_Id'] ?? ''),
        ));
        if ($id === false) {
            return false;
        }
        return self::inserir($contexto->banco, 'T186', array(
            'T186_T066_Id' => $locacao,
            'T186_T001_Id' => $id,
            'T186_Quantidade' => (string) ($linha['Falta'] ?? ''),
        ));
    }

    /** @param list<string> $ids @return list<string> */
    private static function ids(array $ids): array
    {
        $limpos = array();
        foreach ($ids as $id) {
            $id = (string) $id;
            if (ctype_digit($id)) {
                $limpos[] = $id;
            }
        }
        return array_values(array_unique($limpos));
    }

    /** @param array<string, string> $campos */
    private static function inserir(\Fx\Framework\Banco\Conexao $banco, string $tabela, array $campos): string|false
    {
        $colunas = array();
        $valores = array();
        foreach ($campos as $coluna => $valor) {
            $colunas[] = $coluna;
            $valores[] = in_array($valor, array('CURDATE()', 'CURTIME()'), true) ? $valor : Literal::texto($valor);
        }
        $id = $banco->executar('INSERT INTO ' . $tabela . ' (' . implode(', ', $colunas) . ') VALUES (' . implode(', ', $valores) . ')');
        return $id === false ? false : (string) $id;
    }
}
