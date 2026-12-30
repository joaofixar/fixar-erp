<?php

namespace Fx\Prog\Est\Emergencia;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Grade\Sql;
use Fx\Framework\Literal;
use Fx\Prog\Est\Comprasemergencia\Grade as Cotar;
use Fx\Prog\Est\Cotacaoemergencia\Grade as Orcamento;

/**
 * Cotação de emergência, manual e automática, a transferência, o estoque da loja e a ordem de
 * produção (est009/grid_func-ajax.php:418, 574, 623, 687, 751, 844 e 859; EST015.php:8836 e 9050;
 * EST009.php:55; est017/grid_func-ajax.php:12 e EST017.php:15).
 *
 * A CFOP, as alíquotas e o total vêm depois de gerar (Fiscal).
 *
 * shortcut: o GET_LOCK do grupo, o CAD002 e os processos T262 da OP ficam de fora: depois de recuperar
 * a loja ou gerar a OP, o saldo só muda no processo automático do Hardness.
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
    public const LEITURA = 'Não foi possível ler os itens marcados.';
    public const SEM_ORIGEM = 'A empresa de origem não foi encontrada, está inativa ou é a empresa atual.';
    public const LOJA_OK = 'Transferência realizada com sucesso.';
    public const OP_OK = 'Ordem de produção gerada com sucesso';

    /** O que falta comprar do item do pedido (est009/grid.php:1500; est009/grid_func-ajax.php:950). */
    public const FALTA = '(T006_Quantidade-if(T006_Quantidade_Estoque>0,T006_Quantidade_Estoque,0)-T006_Quantidade_OC)';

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
        $existe = $contexto->banco->consultar("SELECT 'fx_emerg_existe' AS fx_origem, T218_Id, T218_D024_Id FROM T218 WHERE T218_Id = " . $cotacao . ' AND T218_C004_Id = ' . $contexto->empresa);
        if ($existe === false) {
            return array('ok' => false, 'geral' => self::LEITURA);
        }
        if (!isset($existe[0]['T218_Id'])) {
            return array('ok' => false, 'geral' => self::SEM_COTACAO);
        }
        $fornecedor = (int) ($existe[0]['T218_D024_Id'] ?? 0);
        $linhas = self::linhas($contexto, $origem, 'fx_emerg_manual', $fornecedor);
        if ($linhas === false) {
            return array('ok' => false, 'geral' => self::LEITURA);
        }
        if ($linhas === array()) {
            return array('ok' => false, 'geral' => self::NENHUM_COTAR);
        }
        if (!$contexto->banco->iniciar()) {
            return array('ok' => false, 'geral' => self::NENHUM_COTAR);
        }
        $novos = array();
        $erro = self::itens($contexto, $cotacao, $origem, $linhas, $fornecedor, true, $novos);
        if ($erro !== null) {
            $contexto->banco->desfazer();
            return array('ok' => false, 'geral' => $erro);
        }
        if (!$contexto->banco->confirmar()) {
            $contexto->banco->desfazer();
            return array('ok' => false, 'geral' => self::NENHUM_COTAR);
        }
        return self::gerado($cotacao, Fiscal::daCotacao($contexto, array($cotacao => $novos)));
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
        // O item de dois fornecedores (T241) entra nas duas cotações: depois do primeiro INSERT a grade
        // já não o mostraria.
        $linhas = array();
        foreach ($numero === false ? array() : $grupos as $indice => $grupo) {
            $linhas[$indice] = self::linhas($contexto, $origem, 'fx_emerg_linhas', (int) $grupo['id'], $grupo['ids']);
        }
        if ($numero === false || in_array(false, $linhas, true) || in_array(array(), $linhas, true)) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::LEITURA);
        }
        $grupoNumero = max(1, (int) ($numero[0]['proximo'] ?? 1));
        $st = $contexto->configuracao('comprasCalcularST') === 'S' ? 'S' : 'N';
        $ipi = $contexto->configuracao('comprasCalcularIPI') === 'S' ? 'S' : 'N';
        $icms = $contexto->configuracao('comprasCalcularICMS') === 'S' ? 'S' : 'N';
        $primeira = '';
        $geradas = array();
        foreach ($grupos as $indice => $grupo) {
            $contato = self::contato($contexto, (int) $grupo['id']);
            if ($contato === false) {
                $banco->desfazer();
                return array('ok' => false, 'geral' => self::LEITURA);
            }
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
            $geradas[$cotacao] = array();
            $erro = self::itens($contexto, $cotacao, $origem, $linhas[$indice], (int) $grupo['id'], false, $geradas[$cotacao]);
            if ($erro !== null) {
                $banco->desfazer();
                return array('ok' => false, 'geral' => $erro);
            }
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::NENHUM);
        }
        return self::gerado($primeira, Fiscal::daCotacao($contexto, $geradas));
    }

    /** @return array{ok: true, chave: string, mensagem?: string} */
    public static function gerado(string $chave, string $aviso): array
    {
        return array('ok' => true, 'chave' => $chave) + ($aviso === '' ? array() : array('mensagem' => $aviso));
    }

    /** @return array{ok: bool, geral?: string, confirmar?: string, chave?: string, abrir?: array{chave: string, titulo: string, rota: string}} */
    public static function transferencia(Contexto $contexto, string $confirmado, string $empresa): array
    {
        if ($contexto->banco === null) {
            return array('ok' => false, 'geral' => self::NENHUM_ITEM);
        }
        $conta = $contexto->banco->consultar(
            "SELECT 'fx_ot_conta' AS fx_origem, COUNT(*) AS total FROM (" . self::marcados($contexto, 'pedido', 'T006_Id') . ') AS marcados'
        );
        if ($conta === false) {
            return array('ok' => false, 'geral' => self::LEITURA);
        }
        $total = (int) ($conta[0]['total'] ?? 0);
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
        $linhas = $contexto->banco->consultar(self::marcados(
            $contexto,
            'pedido',
            "'fx_ot_linhas' AS fx_origem, T006_Id, D049_Id, D009_Id, D001_Codigo_Produto, " . self::FALTA . ' AS Falta',
            self::FALTA . ' > 0'
        ));
        if ($linhas === false) {
            return array('ok' => false, 'geral' => self::LEITURA);
        }
        if ($linhas === array()) {
            return array('ok' => false, 'geral' => self::SEM_QUANTIDADE);
        }
        return self::ordemDeTransferencia($contexto, $linhas, $empresa);
    }

    /**
     * EST016::gerarOT (EST016.php:5404-5770), da empresa de origem para a da sessão.
     *
     * @param non-empty-list<array<string, mixed>> $linhas D049_Id, D001_Codigo_Produto, Falta e, do pedido, T006_Id
     * @return array{ok: bool, geral?: string, chave?: string, mensagem?: string, abrir?: array{chave: string, titulo: string, rota: string}}
     */
    public static function ordemDeTransferencia(Contexto $contexto, array $linhas, string $empresa): array
    {
        if ($contexto->banco === null || !ctype_digit($empresa)) {
            return array('ok' => false, 'geral' => self::SEM_ORIGEM);
        }
        $faltas = array();
        foreach ($linhas as $linha) {
            $estoque = $contexto->banco->consultar(
                "SELECT 'fx_ot_estoque' AS fx_origem, D009_Quantidade_Estoque_Liquido FROM D009 WHERE D009_D049_Id = "
                . (int) ($linha['D049_Id'] ?? 0) . ' AND D009_C004_Id = ' . $empresa
            );
            if ($estoque === false) {
                return array('ok' => false, 'geral' => self::LEITURA);
            }
            $disponivel = max(0, (float) ($estoque[0]['D009_Quantidade_Estoque_Liquido'] ?? 0));
            if ($estoque === array()) {
                return array('ok' => false, 'geral' => 'O item ' . (string) ($linha['D049_Id'] ?? '') . ' não foi encontrado na empresa ' . $empresa . '. Por favor, contate o suporte.');
            }
            if ((float) ($linha['Falta'] ?? 0) > $disponivel) {
                $faltas[] = 'O produto ' . (string) ($linha['D001_Codigo_Produto'] ?? '') . ' não possui estoque suficiente, requerido: '
                    . (string) ($linha['Falta'] ?? '') . ' - disponível: ' . $disponivel;
            }
        }
        if ($faltas !== array()) {
            return array('ok' => false, 'geral' => implode('<br/>', $faltas));
        }
        $origem = $contexto->banco->consultar(
            "SELECT 'fx_ot_empresa' AS fx_origem, C004_D024_Id, D024_Flag_Revenda_Consumidor FROM C004"
            // As origens que o legado oferece (est016/form.php:4889).
            . ' LEFT JOIN D024 ON D024_Id = C004_D024_Id WHERE C004_Id = ' . $empresa
            . " AND C004_Flag_Ativo = 'S' AND C004_Id <> " . $contexto->empresa
        );
        if ($origem === false) {
            return array('ok' => false, 'geral' => self::LEITURA);
        }
        $fornecedor = (string) ($origem[0]['C004_D024_Id'] ?? '');
        if ($fornecedor === '') {
            return array('ok' => false, 'geral' => self::SEM_ORIGEM);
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
        $novos = array();
        foreach ($linhas as $linha) {
            $local = $contexto->banco->consultar(
                "SELECT 'fx_ot_local' AS fx_origem, D009_Id, D001_Codigo_Produto, D001_Descricao_Produto, D001_D037_Id,"
                . ' D009_Origem_Mercadoria, D049_Origem_Mercadoria FROM D049'
                . ' LEFT JOIN D009 ON D009_D049_Id = D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id'
                . ' WHERE D049_Id = ' . (int) ($linha['D049_Id'] ?? 0) . ' AND D009_C004_Id = ' . $contexto->empresa
            );
            $pedido = $linha['T006_Id'] ?? null;
            $produto = $local[0] ?? array();
            if ($produto === array() || ($pedido !== null && !ctype_digit((string) $pedido))) {
                $contexto->banco->desfazer();
                return array('ok' => false, 'geral' => $local === array()
                    ? 'O item ' . (string) ($linha['D049_Id'] ?? '') . ' não foi encontrado na empresa ' . $contexto->empresa . '. Por favor, contate o suporte.'
                    : self::LEITURA);
            }
            $origemDoProduto = (string) ($produto['D009_Origem_Mercadoria'] ?? '');
            $item = self::inserir($contexto->banco, 'T225', array(
                'T225_T224_Id' => $ordem,
                'T225_C004_Id' => (string) $contexto->empresa,
                'T225_D009_Id' => (string) ($produto['D009_Id'] ?? ''),
                'T225_D037_Id' => (string) ($produto['D001_D037_Id'] ?? '0'),
                'T225_Codigo_Produto' => (string) ($produto['D001_Codigo_Produto'] ?? ''),
                'T225_Descricao_Produto' => (string) ($produto['D001_Descricao_Produto'] ?? ''),
                'T225_Quantidade' => (string) ($linha['Falta'] ?? ''),
                'T225_Flag_Origem_Produto' => $origemDoProduto !== '' ? $origemDoProduto : (string) ($produto['D049_Origem_Mercadoria'] ?? ''),
            ));
            // O pedido é que aponta para o item da OC (EST016.php:5740); a T225 não guarda o pedido.
            // O legado ainda grava D009_D001_Id em T225_D005_Id (5654), que não é NCM: aqui não vai.
            if ($item === false || $pedido !== null && $contexto->banco->executar(
                'UPDATE T006 SET T006_T225_Id = ' . (int) $item . ", T006_Flag_Gerar_Cotacao = 'N' WHERE T006_Id = " . $pedido
            ) === false || $contexto->banco->executar(
                "UPDATE D009 SET D009_Flag_Cotar = 'N', D009_C007_Id_Comprar = 0, D009_Quantidade_Comprar = 0 WHERE D009_Id = " . (int) ($produto['D009_Id'] ?? 0)
            ) === false) {
                $contexto->banco->desfazer();
                return array('ok' => false, 'geral' => self::SEM_QUANTIDADE);
            }
            $novos[] = $item;
        }
        if (!$contexto->banco->confirmar()) {
            $contexto->banco->desfazer();
            return array('ok' => false, 'geral' => self::SEM_QUANTIDADE);
        }
        return self::gerado($ordem, Fiscal::daOrdem($contexto, array($ordem => $novos))) + array(
            'abrir' => array('chave' => $ordem, 'titulo' => 'Ordem de compra', 'rota' => '/fx/est/ordens/'),
        );
    }

    /** @return array{ok: bool, geral?: string} */
    public static function loja(Contexto $contexto): array
    {
        if ($contexto->banco === null) {
            return array('ok' => false, 'geral' => self::NENHUM);
        }
        // O legado não filtra pelo comprador aqui (est009/grid_func-ajax.php:850). O destino é o getD004 da
        // locação do pedido (EST009.php:238).
        $linhas = $contexto->banco->consultar(self::marcados(
            $contexto,
            'pedido',
            "'fx_loja_linhas' AS fx_origem, T006_Id, T006_D024_Id, T006_D009_Id, T006_T066_Id, T006_C004_Id, T006_Codigo_Produto, "
            . self::FALTA . ' AS Falta, D009_Quantidade_Estoque_Loja, T006_Valor_Preco_Unitario, T006_Valor_Custo_Unitario,'
            . ' (SELECT T066_D004_Id FROM T066 WHERE T066_Id = T006_T066_Id) AS D004_Destino',
            meus: false
        ));
        if ($linhas === false) {
            return array('ok' => false, 'geral' => self::LEITURA);
        }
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
            if ($local === false) {
                return array('ok' => false, 'geral' => self::LEITURA);
            }
            $locais[$indice] = $local[0] ?? array();
            $t066 = (string) ($locais[$indice]['T066_Id'] ?? '');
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
            $entrada = $saida !== false ? self::movimento($contexto, $linha, (string) ($linha['T006_T066_Id'] ?? '0'), (string) ($linha['D004_Destino'] ?? '0'), 'E') : false;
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
        $linhas = $contexto->banco->consultar(self::comColunas(
            Faltas::producao($contexto),
            "'fx_op_linhas' AS fx_origem, T006_Id, D009_Id, D001_Id, " . Faltas::FALTA_PRODUZIR . ' AS Saldo, T006_Codigo_Produto, D001_Descricao_Produto, D037_Unidade',
            "T006_Flag_Gerar_Producao = 'S' AND T006_C007_Id_Comprador = " . $contexto->usuario
        ));
        if ($linhas === false) {
            return array('ok' => false, 'geral' => self::LEITURA);
        }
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
            if ($ja === false) {
                $contexto->banco->desfazer();
                return array('ok' => false, 'geral' => self::LEITURA);
            }
            if (isset($ja[0]['T261_Id'])) {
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
        // Produzido (PD ou IN) sem engenharia não se cota (est009/grid_func-ajax.php:578).
        $sem = $origem === 'pedido'
            ? "IFNULL(D049_Flag_Tipo, 'CP') IN ('PD', 'IN') AND NOT EXISTS (SELECT 1 FROM D074 WHERE D074_D001_Id = D001_Id)"
            : '0';
        $linhas = $contexto->banco->consultar(
            "SELECT 'fx_emerg_conta' AS fx_origem, COUNT(*) AS total, SUM(sem_engenharia) AS sem FROM ("
            . self::marcados($contexto, $origem, $sem . ' AS sem_engenharia') . ') AS marcados'
        );
        if ($linhas === false) {
            return array('geral' => self::LEITURA);
        }
        $total = (int) ($linhas[0]['total'] ?? 0);
        $sem = (int) ($linhas[0]['sem'] ?? 0);
        if ($total > 0 && $sem > 0) {
            return array('geral' => $sem === 1 ? self::SEM_ENGENHARIA : self::SEM_ENGENHARIAS);
        }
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
        $linhas = $contexto->banco->consultar(self::marcados(
            $contexto,
            $origem,
            "'fx_emerg_grupo' AS fx_origem, Fornecedor.D024_Id, Fornecedor.D024_Nome_Empresa, GROUP_CONCAT(DISTINCT " . $tabela . '_Id) AS ids, COUNT(DISTINCT ' . $tabela . '_Id) AS total',
            agrupar: 'Fornecedor.D024_Id'
        ));
        if ($linhas === false) {
            return array('geral' => self::LEITURA);
        }
        if ($linhas === array()) {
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
                'ids' => (string) ($linha['ids'] ?? ''),
            );
        }
        if ($sem > 0) {
            return array('geral' => $sem === 1 ? self::SEM_FORNECEDOR : sprintf(self::SEM_FORNECEDORES, $sem));
        }
        return $grupos === array() ? array('geral' => self::NENHUM) : $grupos;
    }

    /** @return list<array<string, string>>|false */
    private static function linhas(Contexto $contexto, string $origem, string $marca, int $fornecedor, string $ids = ''): array|false
    {
        $tabela = $origem === 'pedido' ? 'T006' : 'T004';
        $lista = self::ids(array_map('trim', explode(',', $ids)));
        $colunas = $origem === 'pedido'
            ? 'T006_Id, D001_Codigo_Produto, D001_Descricao_Produto, ' . self::FALTA . ' AS Qtde_Comprar, D009_Id, T006_Valor_Preco_Sem_Desconto_Unitario,'
                . ' D009_C004_Id, T006_D005_Id AS D005_Id, D037_Id, D049_Flag_Tipo, D001_Id'
            : 'T004_Id, D001_Codigo_Produto, D001_Descricao_Produto, IF(T004_Quantidade>D009_Quantidade_Estoque_Liquido,'
                . ' T004_Quantidade-if(D009_Quantidade_Estoque_Liquido>0,D009_Quantidade_Estoque_Liquido,0), T004_Quantidade) AS quantidade,'
                . ' D009_Id, T004_Valor_Preco_Sem_Desconto_Unitario, D009_C004_Id, T004_D005_Id AS D005_Id, D037_Id, D049_Origem_Mercadoria';
        return $contexto->banco?->consultar(self::marcados(
            $contexto,
            $origem,
            "'" . $marca . "' AS fx_origem, " . $colunas
            . ', (SELECT D083_Codigo_Produto_Fornecedor FROM D083 WHERE D083_D001_Id = D001_Id AND D083_D024_Id = ' . $fornecedor . ' LIMIT 1) AS D083_Codigo_Produto_Fornecedor',
            $lista === array() ? '' : $tabela . '_Id IN (' . implode(', ', $lista) . ')'
        )) ?? false;
    }

    /**
     * O SELECT dos itens que a pessoa marcou: os JOINs e o WHERE da grade de onde o comando sai, mais a
     * marca e o comprador, como o gInsertExtraWhere do legado (est009/grid_func-ajax.php:425 e 576).
     * A grade só traz o que ainda não tem cotação, então o mesmo item não é cotado duas vezes.
     */
    private static function marcados(Contexto $contexto, string $origem, string $colunas, string $onde = '', string $agrupar = '', bool $meus = true): string
    {
        $tabela = $origem === 'pedido' ? 'T006' : 'T004';
        $grade = $origem === 'pedido' ? (new Cotar())->definicao($contexto) : (new Orcamento())->definicao($contexto);
        if ($agrupar !== '') {
            $grade->extra = str_replace('GROUP BY ' . $tabela . '_Id', 'GROUP BY ' . $agrupar, $grade->extra);
        }
        return self::comColunas($grade, $colunas, $tabela . "_Flag_Gerar_Cotacao = 'S'"
            . ($meus ? ' AND ' . $tabela . '_C007_Id_Comprador = ' . $contexto->usuario : '')
            . ($onde === '' ? '' : ' AND ' . $onde));
    }

    /** O SELECT da grade com outras colunas e mais uma condição. */
    public static function comColunas(Definicao $grade, string $colunas, string $onde): string
    {
        $grade->colunas = array(array('colunaValor' => $colunas));
        return Sql::montar($grade, $onde);
    }

    /** O contato da última cotação, se ativo; senão, o primeiro ativo do fornecedor (EST015.php:8886-8903). */
    private static function contato(Contexto $contexto, int $fornecedor): string|false
    {
        $ultimo = $contexto->banco->consultar(
            "SELECT 'fx_emerg_d013' AS fx_origem, T218_D013_Id, D013_Flag_Ativo FROM T218 LEFT JOIN D013 ON D013_Id = T218_D013_Id"
            . ' WHERE T218_C007_Id_Vendedor_Interno = ' . $contexto->usuario
            . ' AND T218_D024_Id = ' . $fornecedor . ' AND T218_D013_Id > 0 ORDER BY T218_Id DESC LIMIT 1'
        );
        if ($ultimo === false) {
            return false;
        }
        if (($ultimo[0]['D013_Flag_Ativo'] ?? '') === 'S') {
            return (string) $ultimo[0]['T218_D013_Id'];
        }
        $ativo = $contexto->banco->consultar(
            "SELECT 'fx_emerg_ativo' AS fx_origem, D013_Id FROM D013 WHERE D013_D024_Id = " . $fornecedor . " AND D013_Flag_Ativo = 'S' LIMIT 1"
        );
        return $ativo === false ? false : (string) ($ativo[0]['D013_Id'] ?? '0');
    }

    /**
     * @param list<array<string, string>> $linhas
     * @param list<string> $novos recebe os itens gravados
     * @return string|null null quando gravou; a mensagem quando não
     */
    private static function itens(Contexto $contexto, string $cotacao, string $origem, array $linhas, int $fornecedor, bool $manual, array &$novos): ?string
    {
        $banco = $contexto->banco;
        $falha = $manual ? self::NENHUM_COTAR : self::NENHUM;
        $item = 1;
        foreach ($linhas as $linha) {
            $produzido = $origem === 'pedido' && in_array((string) ($linha['D049_Flag_Tipo'] ?? 'CP'), array('PD', 'IN'), true);
            if ($produzido) {
                // Só a manual restringe ao componente comprado (EST015.php:8545 e 9226).
                $componentes = $banco->consultar(
                    "SELECT 'fx_ped_comp' AS fx_origem, D009_Id, D009_C004_Id, D037_Id, D005_Id, D083_Codigo_Produto_Fornecedor,"
                    . ' D001_Codigo_Produto, D001_Descricao_Produto, D074_Quantidade FROM D074'
                    . ' LEFT JOIN D001 ON D001_Id = D074_D001_Id_Composicao LEFT JOIN D049 ON D049_D001_Id = D001_Id'
                    . ' LEFT JOIN D009 ON D009_D049_Id = D049_Id LEFT JOIN D037 ON D037_Id = D001_D037_Id LEFT JOIN D005 ON D005_Id = D001_D005_Id'
                    . ' LEFT JOIN D083 ON D083_D001_Id = D001_Id AND D083_D024_Id = ' . $fornecedor
                    . ' WHERE D074_D001_Id = ' . (int) ($linha['D001_Id'] ?? 0) . ' AND D009_C004_Id = ' . $contexto->empresa
                    . ($manual ? " AND D049_Flag_Tipo = 'CP'" : '')
                );
                if ($componentes === false) {
                    return self::LEITURA;
                }
                // Sem componente nesta empresa, o item ficaria marcado e a cotação, vazia.
                if ($componentes === array()) {
                    return self::SEM_ENGENHARIA;
                }
                foreach ($componentes as $componente) {
                    $quantidade = (float) ($linha['Qtde_Comprar'] ?? 0) * (float) ($componente['D074_Quantidade'] ?? 0);
                    $novo = self::item($banco, $cotacao, $origem, $componente, (string) $quantidade, (string) ($linha['T006_Id'] ?? ''), $item);
                    if ($novo === false) {
                        return $falha;
                    }
                    $novos[] = $novo;
                    $item++;
                }
                continue;
            }
            $quantidade = $origem === 'pedido' ? (string) ($linha['Qtde_Comprar'] ?? '') : (string) ($linha['quantidade'] ?? '');
            $ligacao = $origem === 'pedido' ? (string) ($linha['T006_Id'] ?? '') : (string) ($linha['T004_Id'] ?? '');
            $novo = self::item($banco, $cotacao, $origem, $linha, $quantidade, $ligacao, $item);
            if ($novo === false) {
                return $falha;
            }
            $novos[] = $novo;
            $item++;
        }
        return null;
    }

    /** @param array<string, string> $linha */
    private static function item(\Fx\Framework\Banco\Conexao $banco, string $cotacao, string $origem, array $linha, string $quantidade, string $ligacao, int $item): string|false
    {
        $custo = $origem === 'pedido' && !isset($linha['T006_Valor_Preco_Sem_Desconto_Unitario']) && isset($linha['D074_Quantidade'])
            ? '0'
            : (string) ($linha['T004_Valor_Preco_Sem_Desconto_Unitario'] ?? $linha['T006_Valor_Preco_Sem_Desconto_Unitario'] ?? '0');
        $campos = array(
            'T219_T218_Id' => $cotacao,
            'T219_C004_Id' => (string) ($linha['D009_C004_Id'] ?? '0'),
            'T219_Codigo_Produto' => (string) ($linha['D001_Codigo_Produto'] ?? ''),
            // A D083 guarda 30 caracteres e a T219, 25.
            'T219_Codigo_Substituto' => mb_substr((string) ($linha['D083_Codigo_Produto_Fornecedor'] ?? ''), 0, 25),
            'T219_Descricao_Produto' => (string) ($linha['D001_Descricao_Produto'] ?? ''),
            'T219_Quantidade' => $quantidade,
            'T219_Valor_Custo_Unitario' => $custo,
            'T219_D009_Id' => (string) ($linha['D009_Id'] ?? ''),
            'T219_Item' => (string) $item,
            'T219_D037_Id' => (string) ($linha['D037_Id'] ?? '0'),
            'T219_D005_Id' => (string) ($linha['D005_Id'] ?? '0'),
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
            'T001_D024_Id_Cliente' => (string) ($linha['T006_D024_Id'] ?? '0'),
            'T001_D024_Id' => (string) ($linha['T006_D024_Id'] ?? '0'),
            'T001_D009_Id' => (string) ($linha['T006_D009_Id'] ?? '0'),
            'T001_T066_Id' => $locacao,
            'T001_C004_Id' => (string) ($linha['T006_C004_Id'] ?? '0'),
            'T001_Codigo_Produto' => (string) ($linha['T006_Codigo_Produto'] ?? ''),
            'T001_Data_Lancamento' => 'CURDATE()',
            'T001_Descricao_Operacao' => 'Transferência loja',
            'T001_Quantidade' => (string) ($linha['Falta'] ?? ''),
            'T001_Flag_Operacao' => $operacao,
            'T001_Valor_Preco_Unitario' => (string) ($linha['T006_Valor_Preco_Unitario'] ?? '0'),
            'T001_Valor_Custo_Unitario' => (string) ($linha['T006_Valor_Custo_Unitario'] ?? '0'),
            'T001_Flag_Atualiza_Custo' => 'N',
            'T001_Numero_Controle' => '',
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
