<?php

declare(strict_types=1);

namespace Fx\Prog\Est\Ordens;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Framework\Literal;

/** Dividir, mudar a empresa, transferir, coletar e faturar a ordem. A origem é EST016. */
final class Movimento
{
    /** @return list<array<string, mixed>> */
    public static function daFicha(Contexto $contexto, string $ordem): array
    {
        $banco = $contexto->banco;
        $tipo = $banco === null ? array() : $banco->consultar(
            "SELECT 'fx_movimento_oc' AS fx_origem, T224_Flag_Tipo, T224_Flag_Status FROM T224 WHERE T224_Id = ?",
            array($ordem),
        );
        $linha = is_array($tipo) ? ($tipo[0] ?? array()) : array();
        $flag = (string) ($linha['T224_Flag_Tipo'] ?? '');
        $status = (string) ($linha['T224_Flag_Status'] ?? '');
        $comandos = array(
            array('nome' => 'dividir', 'rotulo' => 'Dividir', 'campos' => array(
                array('id' => 'empresa', 'rotulo' => 'Empresa', 'tipo' => 'numero'),
                array('id' => 'item', 'rotulo' => 'Item', 'tipo' => 'numero'),
                array('id' => 'quantidade', 'rotulo' => 'Quantidade', 'tipo' => 'numero'),
            )),
            array('nome' => 'mudarEmpresa', 'rotulo' => 'Mudar empresa', 'campos' => array(
                array('id' => 'empresa', 'rotulo' => 'Empresa', 'tipo' => 'numero'),
            )),
        );
        // A coleta e a emergência só aparecem na compra (content.php:104, 90-91 e 110-113).
        if ($flag === '1' && !($status > 3 || $status === '1')) {
            $comandos[] = array('nome' => 'coleta', 'rotulo' => 'Solicitar coleta');
        }
        if ($flag === '1' && $contexto->configuracao('permissaoFaturarEmergencia') === 'S' && $contexto->pode(87)) {
            $comandos[] = array('nome' => 'faturarEmergencia', 'rotulo' => 'Faturar emergência', 'campos' => array(
                array('id' => 'observacao', 'rotulo' => 'Observação', 'tipo' => 'texto'),
                array('id' => 'credito', 'rotulo' => 'Liberação de crédito', 'tipo' => 'numero'),
            ));
        }
        if ($flag !== '' && $flag !== '1') {
            $comandos[] = array('nome' => 'pedidoTransferencia', 'rotulo' => 'Pedido de transferência');
        }
        return $comandos;
    }

    /** @return list<array<string, mixed>> */
    public static function daLista(): array
    {
        return array(array(
            'nome' => 'gerarOt', 'rotulo' => 'Gerar OT', 'onde' => 'lista',
            'campos' => array(
                array('id' => 'empresa', 'rotulo' => 'Empresa de origem', 'tipo' => 'numero'),
                array('id' => 'produto', 'rotulo' => 'Produto', 'tipo' => 'numero'),
                array('id' => 'quantidade', 'rotulo' => 'Quantidade', 'tipo' => 'numero'),
                array('id' => 'gerarM5', 'rotulo' => 'Gerar sem estoque', 'tipo' => 'escolha', 'opcoes' => array('N' => 'Não', 'S' => 'Sim'), 'valor' => 'N'),
            ),
        ));
    }

    /** @param array<string, mixed> $post @return array<string, mixed> */
    public static function executar(string $nome, Contexto $contexto, string $ordem, array $post): array
    {
        return match ($nome) {
            'dividir' => self::dividir($contexto, $ordem, $post),
            'mudarEmpresa' => self::mudarEmpresa($contexto, $ordem, $post),
            'pedidoTransferencia' => self::pedido($contexto, $ordem),
            'coleta' => self::coleta($contexto, $ordem),
            'faturarEmergencia' => self::faturar($contexto, $ordem, $post),
            'gerarOt' => self::gerarOt($contexto, $post),
            default => array('ok' => false, 'geral' => 'Comando desconhecido.'),
        };
    }

    /** @param array<string, mixed> $post @return array<string, mixed> */
    private static function dividir(Contexto $contexto, string $ordem, array $post): array
    {
        $empresa = (string) ($post['empresa'] ?? '');
        $item = (string) ($post['item'] ?? '');
        $quantidade = (string) ($post['quantidade'] ?? '');
        if (!ctype_digit($empresa) || !ctype_digit($item) || !is_numeric($quantidade) || (float) $quantidade <= 0) {
            return self::geral('Informe a empresa, o item e a quantidade.');
        }
        $banco = self::banco($contexto);
        if ($banco === null) {
            return self::geral(Precos::FALHA);
        }
        // A grade só manda o item com T225_Quantidade_Dividir > 0 (EST016.php:6483-6489). A quantidade postada é esse valor.
        $linhas = $banco->consultar(
            "SELECT 'fx_dividir_item' AS fx_origem, T225_Id, T225_Quantidade, T225_D009_Id FROM T225 WHERE T225_Id = ? AND T225_T224_Id = ?",
            array($item, $ordem),
        );
        if (!is_array($linhas) || $linhas === array() || !ctype_digit((string) ($linhas[0]['T225_D009_Id'] ?? ''))) {
            return self::geral('Item não encontrado.');
        }
        $d009 = self::produtoNaEmpresa($banco, (string) $linhas[0]['T225_D009_Id'], $empresa);
        if ($d009 === '') {
            return self::geral('D009_Id não encontrado');
        }
        if (!$banco->iniciar()) {
            return self::geral(Precos::FALHA);
        }
        // A cópia leva as colunas que dividirOrdemCompra troca (EST016.php:6508-6532). O CFOP fica o da origem: retornaCFOP fica de fora (EST015.php:5175).
        $nova = $banco->executar(
            'INSERT INTO T224 (T224_C004_Id, T224_D024_Id, T224_D006_Id, T224_Flag_Tipo, T224_C007_Id_Vendedor_Interno, T224_Flag_Dividido, T224_Flag_Status, T224_Nome_Status, T224_Data_Emissao)'
            . " SELECT '{$empresa}', T224_D024_Id, T224_D006_Id, T224_Flag_Tipo, T224_C007_Id_Vendedor_Interno, 'S', '0', 'Pendente', CURDATE() FROM T224 WHERE T224_Id = " . (int) $ordem,
        );
        if ($nova === false || !ctype_digit($nova)) {
            $banco->desfazer();
            return self::geral(Precos::FALHA);
        }
        $atual = (float) $linhas[0]['T225_Quantidade'];
        if ((float) $quantidade === $atual) {
            $ok = $banco->executar(
                'UPDATE T225 SET T225_T224_Id = ' . Literal::texto($nova) . ', T225_C004_Id = ' . Literal::texto($empresa)
                . ", T225_Flag_Dividir = 'N', T225_D009_Id = " . Literal::texto($d009) . ', T225_Quantidade_Dividir = 0 WHERE T225_Id = ' . (int) $item,
            );
        } else {
            $resto = self::numero($atual - (float) $quantidade);
            $ok = $banco->executar(
                'UPDATE T225 SET T225_Quantidade = ' . Literal::texto($resto) . ", T225_Quantidade_Dividir = '', T225_Quantidade_Dividido = 0 WHERE T225_Id = " . (int) $item,
            );
            $vinculo = $d009 === (string) $linhas[0]['T225_D009_Id'] ? $item : '0';
            // O legado copia o item inteiro (EST016.php:6644-6675). Aqui vão as colunas que a divisão troca, mais código e descrição.
            $ok = $ok !== false && $banco->executar(
                'INSERT INTO T225 (T225_T224_Id, T225_C004_Id, T225_D009_Id, T225_Quantidade, T225_Quantidade_Dividir, T225_Quantidade_Dividido, T225_T225_Id_Dividir, T225_Codigo_Produto, T225_Descricao_Produto)'
                . ' SELECT ' . Literal::texto($nova) . ', ' . Literal::texto($empresa) . ', ' . Literal::texto($d009) . ', ' . Literal::texto(self::numero((float) $quantidade)) . ", '', '', " . Literal::texto($vinculo)
                . ', T225_Codigo_Produto, T225_Descricao_Produto FROM T225 WHERE T225_Id = ' . (int) $item,
            ) !== false;
        }
        if ($ok === false) {
            $banco->desfazer();
            return self::geral(Precos::FALHA);
        }
        if (self::historia($banco, $ordem, $contexto->usuario, 'Ordem de compra gerou divisão para ordem de compra ' . $nova) === false
            || self::historia($banco, $nova, $contexto->usuario, 'Ordem de compra gerada da divisão da ordem de compra ' . $ordem) === false
            || !$banco->confirmar()) {
            $banco->desfazer();
            return self::geral(Precos::FALHA);
        }
        return array('ok' => true, 'chave' => $ordem);
    }

    /** @param array<string, mixed> $post @return array<string, mixed> */
    private static function mudarEmpresa(Contexto $contexto, string $ordem, array $post): array
    {
        $empresa = (string) ($post['empresa'] ?? '');
        if (!ctype_digit($empresa)) {
            return self::geral('Informe a empresa.');
        }
        $banco = self::banco($contexto);
        if ($banco === null) {
            return self::geral(Precos::FALHA);
        }
        // O ícone some quando a nota está travada (configuracoes/T224.php:125-140).
        $nota = $banco->consultar(
            "SELECT 'fx_nota_travada' AS fx_origem, GROUP_CONCAT(DISTINCT T013_Id) AS T013_Id, GROUP_CONCAT(DISTINCT T013_Numero_Nota_Fiscal) AS T013_Numero_Nota_Fiscal FROM T224"
            . " LEFT JOIN T225 ON T225_T224_Id = T224_Id AND T225_Flag_Cancelada != 'S'"
            . " LEFT JOIN T014 ON T014_T225_Id = T225_Id LEFT JOIN T013 ON T013_Id = T014_T013_Id AND T013_Flag_Travar_Nota = 'S'"
            . ' WHERE T224_Id = ? GROUP BY T224_Id',
            array($ordem),
        );
        if (is_array($nota) && (string) ($nota[0]['T013_Id'] ?? '') !== '') {
            return self::geral('Não é possível alterar OC vinculada a NF-e ' . (string) ($nota[0]['T013_Numero_Nota_Fiscal'] ?? '') . ' já finalizada.');
        }
        $itens = $banco->consultar(
            "SELECT 'fx_itens_empresa' AS fx_origem, T225_Id, T225_D009_Id FROM T225 WHERE T225_T224_Id = ?",
            array($ordem),
        );
        $produtos = array();
        foreach (is_array($itens) ? $itens : array() as $item) {
            if (!ctype_digit((string) ($item['T225_Id'] ?? ''))) {
                continue;
            }
            $d009 = self::produtoNaEmpresa($banco, (string) ($item['T225_D009_Id'] ?? ''), $empresa);
            if ($d009 === '') {
                return self::geral('D009_Id não encontrado');
            }
            $produtos[(string) $item['T225_Id']] = $d009;
        }
        if (!$banco->iniciar()) {
            return self::geral(Precos::FALHA);
        }
        $passos = array('UPDATE T224 SET T224_C004_Id = ' . Literal::texto($empresa) . ' WHERE T224_Id = ' . (int) $ordem);
        foreach ($produtos as $item => $d009) {
            $passos[] = 'UPDATE T225 SET T225_C004_Id = ' . Literal::texto($empresa) . ', T225_D009_Id = ' . Literal::texto($d009) . ' WHERE T225_Id = ' . (int) $item;
        }
        // est016atualizarCFOP e atualizarAliquotasPedidos ficam de fora (configuracoes/T224.php:147-149). A totalização roda.
        $passos[] = "CALL T224_Gravar_Totalizacao_3(" . Literal::texto($ordem) . ")";
        foreach ($passos as $sql) {
            if ($banco->executar($sql) === false) {
                $banco->desfazer();
                return self::geral(Precos::FALHA);
            }
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return self::geral(Precos::FALHA);
        }
        return array('ok' => true, 'chave' => $ordem);
    }

    /** @return array<string, mixed> */
    private static function pedido(Contexto $contexto, string $ordem): array
    {
        $banco = self::banco($contexto);
        if ($banco === null) {
            return self::geral(Precos::FALHA);
        }
        // O botão some se já existe T005 (content.php:140-142). A frase é a da edição (configuracoes/T224.php:108).
        $existente = $banco->consultar(
            "SELECT 'fx_pedido_existente' AS fx_origem, T005_Id FROM T005 WHERE T005_T224_Id = ?",
            array($ordem),
        );
        if (is_array($existente) && ctype_digit((string) ($existente[0]['T005_Id'] ?? ''))) {
            return self::geral('Já foi gerado um Pedido para esta Ordem de Transferência.');
        }
        $cabecalho = $banco->consultar(
            "SELECT 'fx_ot_empresa' AS fx_origem, T224_Id, T224_C004_Id, T224_C007_Id_Vendedor_Interno, T224_Flag_ACP, T224_Flag_Situacao, T224_Flag_Revenda_Consumidor, C004_Id, C004_Nome_Abreviado, D024_Nome_Empresa"
            . ' FROM T224 LEFT JOIN C004 ON T224_D024_Id = C004_D024_Id LEFT JOIN D024 ON T224_D024_Id = D024_Id WHERE T224_Id = ?',
            array($ordem),
        );
        $linha = is_array($cabecalho) ? ($cabecalho[0] ?? array()) : array();
        if (!ctype_digit((string) ($linha['C004_Id'] ?? ''))) {
            return self::geral('O cliente selecionado não é um cliente do grupo: ' . (string) ($linha['D024_Nome_Empresa'] ?? ''));
        }
        $origem = $banco->consultar(
            "SELECT 'fx_cliente_origem' AS fx_origem, C004_D024_Id, C004_Nome_Abreviado FROM C004 WHERE C004_Id = ?",
            array((string) $contexto->empresa),
        );
        $cliente = is_array($origem) ? (string) ($origem[0]['C004_D024_Id'] ?? '') : '';
        if (!ctype_digit($cliente)) {
            return self::geral('Não existe cliente/fornecedor associado a emrpesa atual. Por favor, verifique no cadastro da empresa.');
        }
        $itens = $banco->consultar(
            "SELECT 'fx_itens_ot' AS fx_origem, T225_Id, T225_Quantidade, T225_Codigo_Produto, T225_Descricao_Produto, T225_D037_Id, T225_D005_Id, T225_Flag_Origem_Produto, T225_Item, D049_Id, D001_Codigo_Produto"
            . ' FROM T225 LEFT JOIN D009 ON D009_Id = T225_D009_Id LEFT JOIN D049 ON D009_D049_Id = D049_Id LEFT JOIN D001 ON D049_D001_Id = D001_Id'
            . " WHERE T225_T224_Id = ? AND T225_Flag_Cancelada != 'S'",
            array($ordem),
        );
        $destino = (string) $linha['C004_Id'];
        $comEstoque = array();
        $semEstoque = array();
        foreach (is_array($itens) ? $itens : array() as $item) {
            if (!ctype_digit((string) ($item['D049_Id'] ?? ''))) {
                continue;
            }
            $estoque = $banco->consultar(
                "SELECT 'fx_estoque_destino' AS fx_origem, D009_Id, D009_Quantidade_Estoque_Liquido, D001_Codigo_Produto, T001_Id FROM D049"
                . ' LEFT JOIN D009 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id LEFT JOIN T001 ON T001_Id = D009_T001_Id'
                . ' WHERE D049_Id = ? AND D009_C004_Id = ?',
                array((string) $item['D049_Id'], $destino),
            );
            $produto = is_array($estoque) ? ($estoque[0] ?? array()) : array();
            if (!ctype_digit((string) ($produto['D009_Id'] ?? ''))) {
                return self::geral('O produto ' . (string) ($item['D001_Codigo_Produto'] ?? '') . ' não foi encontrado na empresa ' . (string) ($linha['C004_Nome_Abreviado'] ?? '') . '. Por favor, contate o suporte.');
            }
            $item['D009_Id'] = (string) $produto['D009_Id'];
            $item['D009_Quantidade_Estoque_Liquido'] = (string) ($produto['D009_Quantidade_Estoque_Liquido'] ?? '');
            $item['T001_Id'] = (string) ($produto['T001_Id'] ?? '');
            if ((float) $item['D009_Quantidade_Estoque_Liquido'] < (float) $item['T225_Quantidade']) {
                $semEstoque[] = $item;
            } else {
                $comEstoque[] = $item;
            }
        }
        $status = $banco->consultar(
            "SELECT C031_Valor FROM C031 WHERE C031_Campo = 'statusInicialPedido' AND C031_C004_Id = ?",
            array($destino),
        );
        $inicial = is_array($status) ? (string) ($status[0]['C031_Valor'] ?? '') : '';
        if ($inicial === '') {
            $inicial = '1';
        }
        if ($comEstoque === array() && $semEstoque === array()) {
            return self::geral('Erro: Não existem itens com estoque disponível.<br>Erro: Não existem itens com estoque indisponível.');
        }
        if (!$banco->iniciar()) {
            return self::geral(Precos::FALHA);
        }
        $nome = is_array($origem) ? (string) ($origem[0]['C004_Nome_Abreviado'] ?? '') : '';
        $porItem = $contexto->configuracao('gerarPedidoPorItemOT') === 'S';
        if (!self::gravarPassagem($banco, $linha, $cliente, $nome, $inicial, $comEstoque, $destino, $porItem, $contexto->usuario) || !self::gravarPassagem($banco, $linha, $cliente, $nome, '0', $semEstoque, $destino, $porItem, $contexto->usuario)) {
            $banco->desfazer();
            return self::geral(Precos::FALHA);
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return self::geral(Precos::FALHA);
        }
        // processaEstoqueLiquidoPorLocacao fica de fora (EST016.php:5981-5984).
        return array('ok' => true, 'chave' => $ordem);
    }

    /** @return array<string, mixed> */
    private static function coleta(Contexto $contexto, string $ordem): array
    {
        $banco = self::banco($contexto);
        if ($banco === null) {
            return self::geral(Precos::FALHA);
        }
        $linhas = $banco->consultar(
            "SELECT 'fx_coleta_oc' AS fx_origem, T224_Flag_Tipo, T224_Flag_Status, T224_Prazos_Pagamentos, T224_Prazos(T224_Id) AS T224_Prazo, T224_Flag_Frete, T224_D022_Id, T224_Valor_Frete, T224_Flag_Transporte_Coleta,"
            . ' (SELECT SUM(T225_Valor_Frete) FROM T225 WHERE T225_T224_Id = T224_Id) AS ValorFrete FROM T224 WHERE T224_Id = ?',
            array($ordem),
        );
        $linha = is_array($linhas) ? ($linhas[0] ?? array()) : array();
        $status = (string) ($linha['T224_Flag_Status'] ?? '');
        // O botão nasce desligado (content.php:90-91) e só na compra (content.php:104).
        if ((string) ($linha['T224_Flag_Tipo'] ?? '') !== '1' || $status > 3 || $status === '1') {
            return self::geral('A coleta não se pede neste status.');
        }
        // A alçada (form_func-ajax.php:1272-1285) pede o flag do vendedor, que o comando não tem. verificaDadosOrdemCompra fica de fora.
        $recusa = self::recusaDaColeta($contexto, $linha);
        if ($recusa !== null) {
            return self::geral($recusa);
        }
        if (!$banco->iniciar()) {
            return self::geral(Precos::FALHA);
        }
        if ($banco->executar("UPDATE T224 SET T224_Flag_Status = '5', T224_Nome_Status = T224_Status_Pedido(T224_Flag_Status, T224_Id) WHERE T224_Id = " . (int) $ordem) === false || !$banco->confirmar()) {
            $banco->desfazer();
            return self::geral(Precos::FALHA);
        }
        return array('ok' => true, 'chave' => $ordem);
    }

    /** @param array<string, mixed> $post @return array<string, mixed> */
    private static function faturar(Contexto $contexto, string $ordem, array $post): array
    {
        if ($contexto->configuracao('permissaoFaturarEmergencia') !== 'S' || !$contexto->pode(87)) {
            return self::geral('Faturar emergência não está liberado.');
        }
        $banco = self::banco($contexto);
        if ($banco === null || !$banco->iniciar()) {
            return self::geral(Precos::FALHA);
        }
        $observacao = (string) ($post['observacao'] ?? '');
        $credito = ctype_digit((string) ($post['credito'] ?? '')) ? (string) $post['credito'] : '';
        $ok = $banco->executar(
            "UPDATE T224 SET T224_Flag_Status = '3', T224_Nome_Status = T224_Status_Pedido(T224_Flag_Status, T224_Id), T224_Liberacao_Credito_Id = " . Literal::texto($credito)
            . ', T224_Observacao_Fatura_Emergencia = ' . Literal::texto($observacao) . ' WHERE T224_Id = ' . (int) $ordem,
        );
        if ($ok === false || self::historia($banco, $ordem, $contexto->usuario, 'Aguardando Emissão NF') === false || !$banco->confirmar()) {
            $banco->desfazer();
            return self::geral(Precos::FALHA);
        }
        return array('ok' => true, 'chave' => $ordem);
    }

    /** @param array<string, mixed> $post @return array<string, mixed> */
    /** Um produto por chamada. A lista do legado entra no mesmo T224 (EST016.php:5584). */
    private static function gerarOt(Contexto $contexto, array $post): array
    {
        $empresa = (string) ($post['empresa'] ?? '');
        $produto = (string) ($post['produto'] ?? '');
        $quantidade = (string) ($post['quantidade'] ?? '');
        $gerarM5 = (string) ($post['gerarM5'] ?? 'N');
        if (!ctype_digit($empresa) || !ctype_digit($produto) || !is_numeric($quantidade) || (float) $quantidade <= 0) {
            return self::geral('Informe a empresa, o produto e a quantidade.');
        }
        $banco = self::banco($contexto);
        if ($banco === null) {
            return self::geral(Precos::FALHA);
        }
        // O legado compara com $gerarOTM5, que não existe (EST016.php:5455). Vale o parâmetro $gerarM5.
        $estoque = $banco->consultar(
            "SELECT 'fx_estoque_ot' AS fx_origem, D009_Quantidade_Estoque_Liquido, D001_Codigo_Produto, C004_Nome_Abreviado FROM D049"
            . ' LEFT JOIN D009 ON D009_D049_Id = D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id LEFT JOIN C004 ON C004_Id = D009_C004_Id'
            . ' WHERE D049_Id = ? AND D009_C004_Id = ?',
            array($produto, $empresa),
        );
        $origem = is_array($estoque) ? ($estoque[0] ?? array()) : array();
        if (!array_key_exists('D009_Quantidade_Estoque_Liquido', $origem)) {
            return self::geral('O item ' . $produto . ' não foi encontrado na empresa ' . $empresa . '. Por favor, contate o suporte.');
        }
        if ((float) $origem['D009_Quantidade_Estoque_Liquido'] < (float) $quantidade && $gerarM5 === 'N') {
            return self::geral('O produto ' . (string) ($origem['D001_Codigo_Produto'] ?? '') . ' não possui estoque suficiente na empresa ' . (string) ($origem['C004_Nome_Abreviado'] ?? '') . '.<br/>Estoque disponível: ' . self::quantidade((float) $origem['D009_Quantidade_Estoque_Liquido']) . '<br/>Estoque requerido: ' . self::quantidade((float) $quantidade) . '<br/><br/>');
        }
        $local = $banco->consultar(
            "SELECT 'fx_produto_local' AS fx_origem, D009_Id, D001_Codigo_Produto, D001_Descricao_Produto, D001_D037_Id, D009_D001_Id, D049_Origem_Mercadoria, D009_Origem_Mercadoria FROM D049"
            . ' LEFT JOIN D009 ON D009_D049_Id = D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id WHERE D049_Id = ? AND D009_C004_Id = ?',
            array($produto, (string) $contexto->empresa),
        );
        $produtoLocal = is_array($local) ? ($local[0] ?? array()) : array();
        if (!ctype_digit((string) ($produtoLocal['D009_Id'] ?? ''))) {
            return self::geral('O item ' . $produto . ' não foi encontrado na empresa ' . (string) $contexto->empresa . '. Por favor, contate o suporte.');
        }
        $empresaOrigem = $banco->consultar(
            "SELECT 'fx_empresa_ot' AS fx_origem, C004_D024_Id, D024_Flag_Revenda_Consumidor FROM C004 LEFT JOIN D024 ON D024_Id = C004_D024_Id WHERE C004_Id = ?",
            array($empresa),
        );
        $cadastro = is_array($empresaOrigem) ? ($empresaOrigem[0] ?? array()) : array();
        $fornecedor = ctype_digit((string) ($cadastro['C004_D024_Id'] ?? '')) ? (string) $cadastro['C004_D024_Id'] : '';
        $origemMercadoria = (string) ($produtoLocal['D009_Origem_Mercadoria'] ?? '') !== '' ? (string) $produtoLocal['D009_Origem_Mercadoria'] : (string) ($produtoLocal['D049_Origem_Mercadoria'] ?? '');
        if (!$banco->iniciar()) {
            return self::geral(Precos::FALHA);
        }
        $nova = $banco->executar(
            'INSERT INTO T224 (T224_Flag_Tipo, T224_D024_Id, T224_C004_Id, T224_C007_Id_Vendedor_Interno, T224_Flag_ACP, T224_Flag_Status, T224_Data_Emissao, T224_Flag_Situacao, T224_Flag_Revenda_Consumidor)'
            . " VALUES ('2', " . Literal::texto($fornecedor) . ', ' . (int) $contexto->empresa . ', ' . (int) $contexto->usuario . ", '6', '0', CURDATE(), '1', " . Literal::texto((string) ($cadastro['D024_Flag_Revenda_Consumidor'] ?? '')) . ')',
        );
        if ($nova === false || !ctype_digit($nova)) {
            $banco->desfazer();
            return self::geral(Precos::FALHA);
        }
        $item = $banco->executar(
            'INSERT INTO T225 (T225_D037_Id, T225_D005_Id, T225_D009_Id, T225_Codigo_Produto, T225_Descricao_Produto, T225_Quantidade, T225_T224_Id, T225_C004_Id, T225_Flag_Origem_Produto) VALUES ('
            . Literal::texto((string) ($produtoLocal['D001_D037_Id'] ?? '')) . ', ' . Literal::texto((string) ($produtoLocal['D009_D001_Id'] ?? '')) . ', ' . Literal::texto((string) $produtoLocal['D009_Id'])
            . ', ' . Literal::texto((string) ($produtoLocal['D001_Codigo_Produto'] ?? '')) . ', ' . Literal::texto((string) ($produtoLocal['D001_Descricao_Produto'] ?? '')) . ', ' . Literal::texto(self::numero((float) $quantidade))
            . ', ' . Literal::texto($nova) . ', ' . (int) $contexto->empresa . ', ' . Literal::texto($origemMercadoria) . ')',
        );
        if ($item === false || !ctype_digit($item)) {
            $banco->desfazer();
            return self::geral(Precos::FALHA);
        }
        $passos = array("UPDATE D009 SET D009_Flag_Cotar = 'N', D009_C007_Id_Comprar = '0', D009_Quantidade_Comprar = '0' WHERE D009_Id = " . (int) $produtoLocal['D009_Id']);
        if (ctype_digit((string) ($post['t006'] ?? ''))) {
            $passos[] = 'UPDATE T006 SET T006_T225_Id = ' . Literal::texto($item) . ' WHERE T006_Id = ' . (int) $post['t006'];
        }
        foreach ($passos as $sql) {
            if ($banco->executar($sql) === false) {
                $banco->desfazer();
                return self::geral(Precos::FALHA);
            }
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return self::geral(Precos::FALHA);
        }
        return array('ok' => true, 'chave' => $nova);
    }

    /** As travas de verificaAlcada antes da coleta (form_func-ajax.php:1239-1290). verificaDadosOrdemCompra fica de fora. */
    private static function recusaDaColeta(Contexto $contexto, array $linha): ?string
    {
        $status = (string) ($linha['T224_Flag_Status'] ?? '');
        $frete = (string) ($linha['T224_Flag_Frete'] ?? '');
        $cabeca = (float) ($linha['T224_Valor_Frete'] ?? 0);
        $itens = (float) ($linha['ValorFrete'] ?? 0);
        if ($status !== '3') {
            if (empty($linha['T224_Prazos_Pagamentos']) && empty($linha['T224_Prazo'])) {
                return 'Informe a forma de pagamento';
            }
            if ($frete === '') {
                return 'Informe o tipo do frete';
            }
            if (empty($linha['T224_D022_Id']) && $frete !== '9' && $contexto->configuracao('obrigatorioOCTransportadoraPreenchido') === 'S') {
                return 'Informe a transportadora';
            }
            if ($frete !== '9' && $cabeca <= 0 && $itens <= 0 && $contexto->configuracao('obrigatorioOCValorFretePreenchido') === 'S') {
                return 'De acordo com o tipo do frete escolhido, você deve informar o valor do frete';
            }
            // `and` prende menos que `||`: o frete 9 com valor no cabeçalho ou no item (form_func-ajax.php:1260).
            if ($frete === '9' && ($cabeca > 0 || $itens > 0)) {
                return 'De acordo com o tipo do frete escolhido, você NÃO DEVE informar o valor do frete';
            }
            if (empty($linha['T224_D022_Id']) && ($cabeca > 0 || $itens > 0)) {
                return 'O valor do frete está preenchido, informe a transportadora';
            }
        }
        $coleta = (string) ($linha['T224_Flag_Transporte_Coleta'] ?? '');
        if ($coleta === '' || (float) $coleta <= 0) {
            return 'Para solicitar coleta, o campo tipo coleta deve estar preenchido no cabeçalho';
        }
        return null;
    }

    private static function produtoNaEmpresa(Conexao $banco, string $d009, string $empresa): string
    {
        $linhas = $banco->consultar(
            "SELECT 'fx_d009_empresa' AS fx_origem, D009_Id FROM D009 WHERE D009_D049_Id = (SELECT D009_D049_Id FROM D009 WHERE D009_Id = ?) AND D009_C004_Id = ?",
            array($d009, $empresa),
        );
        $id = is_array($linhas) ? (string) ($linhas[0]['D009_Id'] ?? '') : '';
        return ctype_digit($id) ? $id : '';
    }

    /** @param array<string, mixed> $cabecalho @param list<array<string, mixed>> $itens */
    private static function gravarPassagem(Conexao $banco, array $cabecalho, string $cliente, string $empresa, string $status, array $itens, string $destino, bool $porItem, int $usuario): bool
    {
        if ($itens === array()) {
            return true;
        }
        $lotes = $porItem ? array_map(static fn (array $item): array => array($item), $itens) : array($itens);
        foreach ($lotes as $lote) {
            if (!self::gravarPedido($banco, $cabecalho, $cliente, $empresa, $status, $lote, $destino, $usuario)) {
                return false;
            }
        }
        return true;
    }

    /** @param array<string, mixed> $cabecalho @param list<array<string, mixed>> $itens */
    private static function gravarPedido(Conexao $banco, array $cabecalho, string $cliente, string $empresa, string $status, array $itens, string $destino, int $usuario): bool
    {
        // retornaPrecoVenda, retornaAliquotas e retornaCFOP ficam de fora (EST016.php:5907-5910). O nome do status sai cru, com o espaço (EST016.php:6894).
        $pedido = $banco->executar(
            'INSERT INTO T005 (T005_C004_Id, T005_D024_Id, T005_Flag_Status, T005_Nome_Status, T005_T224_Id, T005_C007_Id_Vendedor_Interno, T005_Flag_ACP, T005_Data_Emissao, T005_Flag_Situacao, T005_Flag_Revenda_Consumidor, T005_Flag_Lista_Preco, T005_Flag_Destino_Produto, T005_Flag_Separacao, T005_Flag_Separacao_Liberar, T005_Data_Entrega)'
            . ' VALUES (' . Literal::texto($destino) . ', ' . Literal::texto($cliente) . ', ' . Literal::texto($status) . ', T005_Status_Pedido (T005_Flag_Status, 1), ' . Literal::texto((string) ($cabecalho['T224_Id'] ?? ''))
            . ', ' . Literal::texto((string) ($cabecalho['T224_C007_Id_Vendedor_Interno'] ?? '')) . ', ' . Literal::texto((string) ($cabecalho['T224_Flag_ACP'] ?? '')) . ', CURDATE(), ' . Literal::texto((string) ($cabecalho['T224_Flag_Situacao'] ?? ''))
            . ', ' . Literal::texto((string) ($cabecalho['T224_Flag_Revenda_Consumidor'] ?? '')) . ", '4', '2', 'S', 'N', CURDATE())",
        );
        if ($pedido === false || !ctype_digit($pedido)) {
            return false;
        }
        $numero = 0;
        foreach ($itens as $linha) {
            $numero++;
            $item = $banco->executar(
                'INSERT INTO T006 (T006_Item, T006_D037_Id, T006_D005_Id, T006_D009_Id, T006_Quantidade_Estoque, T006_Codigo_Produto, T006_Descricao_Produto, T006_Quantidade, T006_T005_Id, T006_C004_Id, T006_Flag_Origem_Produto, T006_T001_Id, T006_Flag_Destino_Produto, T006_Numero_Pedido_Compra, T006_Item_Pedido_Compra) VALUES ('
                . $numero . ', ' . Literal::texto((string) ($linha['T225_D037_Id'] ?? '')) . ', ' . Literal::texto((string) ($linha['T225_D005_Id'] ?? '')) . ', ' . Literal::texto((string) $linha['D009_Id'])
                . ', ' . Literal::texto((string) ($linha['D009_Quantidade_Estoque_Liquido'] ?? '')) . ', ' . Literal::texto((string) ($linha['T225_Codigo_Produto'] ?? '')) . ', ' . Literal::texto((string) ($linha['T225_Descricao_Produto'] ?? ''))
                . ', ' . Literal::texto(self::numero((float) $linha['T225_Quantidade'])) . ', ' . Literal::texto($pedido) . ', ' . Literal::texto($destino) . ', ' . Literal::texto((string) ($linha['T225_Flag_Origem_Produto'] ?? ''))
                . ', ' . Literal::texto((string) ($linha['T001_Id'] ?? '')) . ", '2', " . Literal::texto((string) ($cabecalho['T224_Id'] ?? '')) . ', ' . Literal::texto((string) ($linha['T225_Item'] ?? '')) . ')',
            );
            if ($item === false) {
                return false;
            }
        }
        $texto = 'Pedido Gerado via Ordem de Transferência número ' . (string) ($cabecalho['T224_Id'] ?? '') . ' pela empresa ' . $empresa;
        return self::acompanhamento($banco, $pedido, $usuario, $texto) !== false && self::acompanhamento($banco, $pedido, $usuario, 'Aguardando Impressão') !== false;
    }

    private static function historia(Conexao $banco, string $ordem, int $usuario, string $texto): string|false
    {
        return $banco->executar(
            'INSERT INTO T228 (T228_T224_Id, T228_C007_Id, T228_Data, T228_Descricao, T228_Observacao) VALUES ('
            . (int) $ordem . ', ' . $usuario . ', CURRENT_TIMESTAMP(), ' . Literal::texto($texto) . ", '')",
        );
    }

    private static function acompanhamento(Conexao $banco, string $pedido, int $usuario, string $texto): string|false
    {
        return $banco->executar(
            'INSERT INTO T178 (T178_T005_Id, T178_C007_Id, T178_Data, T178_Descricao, T178_Observacao) VALUES ('
            . Literal::texto($pedido) . ', ' . $usuario . ', CURRENT_TIMESTAMP(), ' . Literal::texto($texto) . ", '')",
        );
    }

    /** @return array{ok: false, geral: string} */
    private static function geral(string $mensagem): array
    {
        return array('ok' => false, 'geral' => $mensagem);
    }

    private static function banco(Contexto $contexto): ?Conexao
    {
        return $contexto->banco;
    }

    /** gCorrigeNumero: duas casas, vírgula (EST016.php:5457). */
    private static function quantidade(float $valor): string
    {
        return number_format($valor, 2, ',', '.');
    }

    private static function numero(float $valor): string
    {
        $texto = rtrim(rtrim(number_format($valor, 5, '.', ''), '0'), '.');
        return $texto === '' || $texto === '-' ? '0' : $texto;
    }
}
