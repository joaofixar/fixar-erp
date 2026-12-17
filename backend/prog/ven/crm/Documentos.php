<?php

namespace Fx\Prog\Ven\Crm;

use Fx\Framework\Contexto;

/**
 * O documento da janela livre: o cabeçalho da T003 ou da T005, os vínculos entre eles e os
 * itens (T004 e T006). As listas são a Grade.php. Gravar, gerar e pedir aprovação são
 * comandos da mesma rota. Sem a personalização (docs/adr/0002).
 */
final class Documentos
{
    public const FALHA = 'Não foi possível ler os documentos na base.';
    public const SEM_CONDICOES = 'Não foi possível ler as condições de pagamento na base. Falta criar as tabelas fx_faixa_pagamento e fx_condicao_pagamento (infra/banco/condicoes-de-pagamento.sql).';

    /** campoStatus (ven001/grid_func-callback.php:49-72), sem o HTML. */
    public const STATUS_ORCAMENTO = array(
        'P' => 'Pendente',
        'F' => 'Finalizado',
        'C' => 'Cancelado',
        'V' => 'Vencido',
        'A' => 'Aprovado',
        'N' => 'Negado',
        'L' => 'Análise',
    );

    /**
     * O orçamento ainda sem linha: Pendente, emissão de hoje, o usuário como vendedor interno.
     * A gravação é o comando gravar.
     */
    public static function novo(Contexto $contexto): array
    {
        $nome = '';
        $linhas = $contexto->banco?->consultar(
            'SELECT C007_Primeiro_Nome FROM C007 WHERE C007_Id = ' . $contexto->usuario
        );
        if (is_array($linhas) && isset($linhas[0])) {
            $nome = (string) ($linhas[0]['C007_Primeiro_Nome'] ?? '');
        }
        $listas = $contexto->banco === null ? array('portadores' => array(), 'tipos' => array()) : self::listas($contexto->banco);
        if ($listas === null) {
            return array('erro' => self::FALHA);
        }
        return array(
            'tipo' => 'orcamento',
            'id' => '',
            'titulo' => 'Novo orçamento',
            'emissao' => date('d/m/Y'),
            'cliente' => '',
            'clienteId' => '',
            'documentoCliente' => '',
            'ordemCompra' => '',
            'prazoEntrega' => '',
            'observacao' => '',
            'listaPreco' => '',
            'validade' => '',
            'fretePorConta' => '9',
            'transportadoraId' => '',
            'transportadora' => '',
            'contatoId' => '',
            'contato' => '',
            'tipoTransporteId' => '',
            'tipoTransporte' => '',
            'portadorId' => '',
            'portador' => '',
            'portadorSomenteLeitura' => false,
            'portadores' => $listas['portadores'],
            'tiposTransporte' => $listas['tipos'],
            'destino' => '',
            'destinos' => self::destinos(),
            'condicoes' => array(),
            'parcelas' => array(),
            'prazoMedio' => '',
            'totais' => array('tabela' => '', 'desconto' => '', 'descontoPercentual' => '', 'produtos' => '', 'frete' => '0,00', 'total' => ''),
            'status' => 'Pendente',
            'alcada' => '',
            'aprovacao' => '',
            'anexos' => 0,
            'historico' => array(),
            'vendedor' => $nome,
            'precoBruto' => $contexto->configuracao('precopadraoVendaProduto') === 'bruto',
            'vinculos' => array(),
            'itens' => array(),
            'gravar' => array('permitido' => true),
            'editarItens' => array('permitido' => false, 'motivo' => 'Grave o orçamento antes de incluir o item.'),
            'gerar' => array('permitido' => false, 'motivo' => 'Grave o orçamento antes de gerar o pedido.'),
            'aprovar' => array('permitido' => false, 'motivo' => 'Grave o orçamento antes de pedir aprovação.'),
        );
    }

    /**
     * A análise da alçada pelo Flag_Status_Liberacao, que o pedido de aprovação põe em 1 e a
     * análise comercial em 2 (aprovou, VEN005/VEN013) ou 3 (negou). 4: a conferência da alçada
     * (VEN001::verificaAlcadaNovo) achou o documento fora da alçada e ainda não pediram. 0 ou vazio
     * não diz se exige; no orçamento aberto o servidor confere ao vivo (comAlcadaAoVivo).
     */
    public const APROVACAO = array('1' => 'Aguardando', '2' => 'Aprovada', '3' => 'Negada', '4' => 'Exige aprovação');

    /** O motivo que o legado grava com HTML (<br>, <b>, <font>), em texto com quebra de linha. */
    private static function semHtml(string $texto): string
    {
        $quebras = preg_replace('/<br\s*\/?>/i', "\n", $texto) ?? $texto;
        $limpo = html_entity_decode(strip_tags($quebras), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $linhas = array_filter(array_map('trim', explode("\n", $limpo)), static fn (string $l): bool => $l !== '');
        return implode("\n", $linhas);
    }

    /**
     * Só o motivo da alçada (decisão do Jhon, 14/12): o legado manda também o perfil e as REGRAS
     * (as faixas de quem configura, muitas vazias), que ficam de fora.
     */
    public static function motivo(string $html): string
    {
        $linhas = explode("\n", self::semHtml($html));
        $saida = array();
        $achouMotivo = false;
        foreach ($linhas as $linha) {
            if (preg_match('/^REGRAS\b/iu', $linha) === 1) {
                break;
            }
            if (!$achouMotivo && preg_match('/^Motivo\b/iu', $linha) === 1) {
                $achouMotivo = true;
                $saida = array();
            }
            $saida[] = $linha;
        }
        return trim(implode("\n", $saida));
    }

    private static function aprovacao(array $linha, string $tabela): string
    {
        return self::APROVACAO[trim((string) ($linha[$tabela . '_Flag_Status_Liberacao'] ?? ''))] ?? '';
    }

    /** O que a seção Alçada diz: o motivo do pedido, quem aprovou e quando, ou o motivo da negação. */
    private static function notaDaAlcada(array $linha, string $tabela): string
    {
        $liberacao = trim((string) ($linha[$tabela . '_Flag_Status_Liberacao'] ?? ''));
        if ($liberacao === '4') {
            $motivo = self::motivo((string) ($linha[$tabela . '_Motivo_Pedido_Liberacao'] ?? ''));
            return $motivo === '' ? 'Fora da alçada.' : $motivo;
        }
        if ($liberacao === '1') {
            $motivo = self::motivo((string) ($linha[$tabela . '_Motivo_Pedido_Liberacao'] ?? ''));
            return $motivo === '' ? 'Aguardando a análise comercial.' : 'Aguardando a análise comercial: ' . $motivo;
        }
        // O negado antes da liberação 3 (dado antigo) ainda mostra o motivo (grid_func-callback.php:49-72).
        $negado = $liberacao === '3' || ($tabela === 'T003' ? ($linha['T003_Flag_Status_Orcamento'] ?? '') === 'N' : (string) ($linha['T005_Flag_Status'] ?? '') === '15');
        if ($liberacao !== '2' && !$negado) {
            return '';
        }
        $quem = trim((string) ($linha['Liberou'] ?? ''));
        $data = self::dia(substr((string) ($linha[$tabela . '_Liberou_Alcada_Data'] ?? ''), 0, 10));
        $por = ($quem === '' ? '' : ' por ' . $quem) . ($data === '' ? '' : ' em ' . $data);
        if ($liberacao === '2') {
            return 'Aprovada' . $por . '.';
        }
        $motivo = trim((string) ($linha[$tabela . '_Liberou_Alcada_Observacao_Nao_Liberado'] ?? ''));
        if ($liberacao !== '3') {
            return $motivo;
        }
        return 'Negada' . $por . ($motivo === '' ? '.' : ': ' . $motivo);
    }

    /**
     * A alçada do orçamento aberto, conferida agora para quem está na sessão (só lê; o Gerar
     * Pedido confere e grava). Vale enquanto ninguém pediu aprovação nem negou: liberação vazia,
     * 0, 4, ou 2 (aprovada, que cai se o orçamento mudou depois). Falhar na conta deixa como está.
     */
    private static function comAlcadaAoVivo(Contexto $contexto, array $documento, array $linha, string $id): array
    {
        $liberacao = trim((string) ($linha['T003_Flag_Status_Liberacao'] ?? ''));
        $situacao = (string) ($linha['T003_Flag_Status_Orcamento'] ?? '');
        if (!in_array($liberacao, array('', '0', '2', '4'), true) || in_array($situacao, array('C', 'F', 'L', 'N'), true)) {
            return $documento;
        }
        $alcada = AlcadaDaSessao::avaliar($contexto, 'orcamento', $id);
        if (is_string($alcada) || ($alcada['status'] === null && !$alcada['fora'])) {
            return $documento;
        }
        $motivo = implode("\n", $alcada['motivos']);
        if ($alcada['fora']) {
            $documento['aprovacao'] = self::APROVACAO['4'];
            $documento['alcada'] = $liberacao === '2'
                ? GerarPedido::SAIU_DA_ALCADA . ($motivo === '' ? '' : "\n" . $motivo)
                : ($motivo === '' ? 'Fora da alçada.' : $motivo);
            $documento['gerar'] = array('permitido' => false, 'motivo' => $liberacao === '2' ? GerarPedido::SAIU_DA_ALCADA : GerarPedido::EXIGE_APROVACAO);
            return $documento;
        }
        if ($liberacao !== '2') {
            $documento['aprovacao'] = 'Não exige';
            $documento['alcada'] = '';
            $documento['gerar'] = array('permitido' => true);
        }
        return $documento;
    }

    /** null = não há esse documento (404). */
    public static function documento(Contexto $contexto, string $tipo, string $id): ?array
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return array('erro' => self::FALHA);
        }
        if (!ctype_digit($id)) {
            return null;
        }
        // C031 precopadraoVendaProduto (ven001/grid.php:298-302): bruto troca as colunas de preço do item.
        $precoBruto = $contexto->configuracao('precopadraoVendaProduto') === 'bruto';
        $travaPortador = $contexto->configuracao('desabilitarEdicaoPortador') === 'S' && $contexto->alcada !== 4;
        return self::comAvatares($contexto, self::doTipo($contexto, $banco, $tipo, $id, $precoBruto, $travaPortador));
    }

    private static function comAvatares(Contexto $contexto, ?array $documento): ?array
    {
        if (is_array($documento) && isset($documento['historico'])) {
            $documento['historico'] = Historico::comAvatares($contexto, $documento['historico']);
            $documento['parcelaSoValor'] = Parcelas::soValor($contexto);
        }
        return $documento;
    }

    private static function doTipo(Contexto $contexto, $banco, string $tipo, string $id, bool $precoBruto, bool $travaPortador): ?array
    {
        if ($tipo === 'orcamento') {
            return self::orcamento($banco, $contexto->empresa, $id, $precoBruto, $contexto->configuracao('bloqueioOrcamentoConfirmado') === 'S', $travaPortador, $contexto);
        }
        if ($tipo === 'pedido') {
            $documento = self::pedido($banco, $contexto->empresa, $id, $precoBruto, $travaPortador);
            if (is_array($documento) && isset($documento['tipo'])) {
                $documento['liberar'] = self::liberar($contexto, (string) ($documento['flag'] ?? ''));
                // Liberado e parado em Imprimir (a liberação de crédito do Hardness devolve a 1, ou a
                // separação recusou por estoque): o envio que falta para a Separação.
                if ((string) ($documento['flag'] ?? '') === '1') {
                    $documento['separar'] = array('permitido' => true);
                }
                unset($documento['flag']);
            }
            return $documento;
        }
        return null;
    }

    public const JA_LIBERADO = 'Este pedido já foi liberado para a expedição.';
    public const SEM_PERMISSAO_LIBERAR = 'Seu perfil não pode liberar pedido para a expedição.';

    /**
     * O Liberar para Expedição é o Faturar do ven002 (content.php:141-155): só Pendente (0),
     * Aprovado (14), Negado (15), Não liberado (9) e o 22 do modelo de expedição 2. O vencido
     * (26) precisa ser reativado antes. A C029 299 tira o botão de quem a tem.
     *
     * @return array{permitido: bool, motivo?: string}
     */
    private static function liberar(Contexto $contexto, string $flag): array
    {
        if ($contexto->pode(299)) {
            return array('permitido' => false, 'motivo' => self::SEM_PERMISSAO_LIBERAR);
        }
        if (!in_array($flag, Liberacao::LIBERAVEIS, true)) {
            return array('permitido' => false, 'motivo' => self::JA_LIBERADO);
        }
        return array('permitido' => true);
    }

    /** @param \Fx\Framework\Banco\Conexao $banco */
    private static function orcamento($banco, int $empresa, string $id, bool $precoBruto, bool $bloqueiaIncluir, bool $travaPortador, Contexto $contexto): ?array
    {
        // O documento do cliente como na tela de clientes (prog/cad/d024/Lista.php); ordem de compra,
        // prazo de entrega e observação são os campos do form do ven001 (form.php:325-333). Os totais
        // são as colunas gravadas da T003: tabela (sem desconto), desconto, produtos, frete e total.
        $linhas = $banco->consultar(
            'SELECT T003_Id, T003_D024_Id, T003_Data_Emissao, D024_Nome_Fantasia, T003_Valor_Total,'
            . " IF(D024_Flag_Pessoa_Fisica_Juridica = 'F', D024_Cpf, D024_Cnpj) AS Documento,"
            . ' T003_Ordem_Compra, T003_Prazo_Entrega, T003_Observacao, T003_Flag_Destino_Produto,'
            . ' T003_Flag_Lista_Preco, T003_Validade_Proposta,'
            . ' T003_Valor_Total_Produtos_Sem_Desconto, T003_Valor_Desconto, T003_Valor_Total_Produtos, T003_Valor_Frete,'
            . ' T003_Valor_Total_IPI, T003_Valor_ST AS ValorDaSt, T003_Valor_Total_ICMS, T003_Valor_Total_PIS, T003_Valor_Total_COFINS,'
            . ' T003_Flag_Frete, T003_D022_Id, T003_D036_Id, T003_D027_Id, D024_D027_Id, T003_D013_Id, D013_Nome_Contato AS Contato,'
            . ' D022_Nome_Empresa AS Transportadora, D036_Tipo_Transporte AS TipoTransporte, D027_Portador AS Portador,'
            . ' T003_Flag_Status_Orcamento, T003_Liberou_Alcada_Observacao_Nao_Liberado, Vendedor.C007_Primeiro_Nome AS Vendedor,'
            . ' T003_Flag_Status_Liberacao, T003_Motivo_Pedido_Liberacao, T003_Liberou_Alcada_Data, T003_Liberou_Alcada_C007_Id, Liberou.C007_Primeiro_Nome AS Liberou'
            . ' FROM T003'
            . ' LEFT JOIN C007 AS Liberou ON Liberou.C007_Id = T003_Liberou_Alcada_C007_Id'
            . ' LEFT JOIN D024 ON D024_Id = T003_D024_Id'
            . ' LEFT JOIN D022 ON D022_Id = T003_D022_Id'
            . ' LEFT JOIN D013 ON D013_Id = T003_D013_Id'
            . ' LEFT JOIN D036 ON D036_Id = T003_D036_Id'
            . ' LEFT JOIN D027 ON D027_Id = T003_D027_Id'
            . ' LEFT JOIN C007 AS Vendedor ON Vendedor.C007_Id = T003_C007_Id_Vendedor_Interno'
            . ' WHERE T003_Id = ' . $id . ' AND T003_C004_Id = ' . $empresa
        );
        if ($linhas === false) {
            return array('erro' => self::FALHA);
        }
        if (!isset($linhas[0])) {
            return null;
        }
        $linha = $linhas[0];
        $pedidos = $banco->consultar(
            'SELECT T005_Id FROM T005 WHERE T005_T003_Id = ' . $id . " AND T005_Flag_Status != '8' AND T005_C004_Id = " . $empresa . ' ORDER BY T005_Id'
        );
        // Marca, estoque e OC da grade de itens (ven001/grid.php:351, 358 e 382). A OP não está nessa grade.
        $itens = $banco->consultar(
            'SELECT T004_Id, T004_Item, T004_Codigo_Produto, T004_Descricao_Produto, SUBSTRING(D082_Marca, 1, 15) AS Marca,'
            . ' D009_Quantidade_Estoque_Liquido AS Estoque, D009_Quantidade_OC AS OC, D001_Qte_Embalagem AS Embalagem, T004_Codigo_Substituto AS CodigoCliente, T004_Numero_Pedido_Compra AS OcCliente, T004_Item_Pedido_Compra AS ItemOc,'
            . ' unPadrao.D037_Unidade, T004_Quantidade, T004_Quantidade_Confirmada,'
            // A linha que já virou pedido (o cancelado não conta, T004.php:258): o Gerar Pedido a pula.
            . " (SELECT COUNT(*) FROM T006 INNER JOIN T005 ON T005_Id = T006_T005_Id WHERE T006_T004_Id = T004_Id AND T005_Flag_Status != '8') AS NoPedido,"
            . ' T004_Valor_Preco_Tabela, T004_Percentual_Desconto, T004_Valor_Preco_Unitario, T004_Valor_Total_Preco,'
            . ' T004_Valor_Preco_Original_Bruto, T004_Percentual_Desconto_Bruto, T004_Valor_Preco_Bruto,'
            . ' CfopItem.D006_Codigo_CFOP AS CfopItem'
            . ' FROM T004 LEFT JOIN D037 AS unPadrao ON unPadrao.D037_Id = T004_D037_Id'
            . ' LEFT JOIN D006 AS CfopItem ON CfopItem.D006_Id = T004_D006_Id'
            . ' LEFT JOIN D009 ON D009_Id = T004_D009_Id'
            . ' LEFT JOIN D049 ON D049_Id = D009_D049_Id'
            . ' LEFT JOIN D082 ON D082_Id = D049_D082_Id'
            . ' LEFT JOIN D001 ON D001_Id = D049_D001_Id'
            . ' WHERE T004_T003_Id = ' . $id
            . ' ORDER BY T004_Item, T004_Id'
        );
        $condicoes = self::condicoes($banco, (float) ($linha['T003_Valor_Total'] ?? 0));
        $parcelas = self::parcelas($banco, 'T089', 'T089_T003_Id', $id);
        if ($condicoes === false) {
            return array('erro' => self::SEM_CONDICOES);
        }
        if ($pedidos === false || $itens === false || $parcelas === false) {
            return array('erro' => self::FALHA);
        }
        $documento = array(
            'tipo' => 'orcamento',
            'id' => $id,
            'titulo' => 'Orçamento Nº ' . $id,
            'emissao' => self::dia((string) ($linha['T003_Data_Emissao'] ?? '')),
            'cliente' => (string) ($linha['D024_Nome_Fantasia'] ?? ''),
            'clienteId' => (string) ($linha['T003_D024_Id'] ?? ''),
            'documentoCliente' => (string) ($linha['Documento'] ?? ''),
            'ordemCompra' => trim((string) ($linha['T003_Ordem_Compra'] ?? '')),
            'prazoEntrega' => trim((string) ($linha['T003_Prazo_Entrega'] ?? '')),
            'observacao' => trim((string) ($linha['T003_Observacao'] ?? '')),
            // Lista e validade são os campos do form do ven001 (form.php:311 e 326). A forma de pagamento não volta.
            'listaPreco' => self::listaPreco($linha['T003_Flag_Lista_Preco'] ?? ''),
            'validade' => trim((string) ($linha['T003_Validade_Proposta'] ?? '')),
            'condicoes' => $condicoes,
            'parcelas' => $parcelas['parcelas'],
            'prazoMedio' => $parcelas['prazoMedio'],
            'totais' => self::totais($linha, 'T003'),
            'status' => self::STATUS_ORCAMENTO[(string) ($linha['T003_Flag_Status_Orcamento'] ?? '')] ?? '',
            // A observação da alçada quando o orçamento foi negado (campoStatus, grid_func-callback.php:49-72).
            'alcada' => self::notaDaAlcada($linha, 'T003'),
            'aprovacao' => self::aprovacao($linha, 'T003'),
            'anexos' => 0,
            'vendedor' => (string) ($linha['Vendedor'] ?? ''),
            'precoBruto' => $precoBruto,
            'vinculos' => array_map(static fn (array $pedido): array => array(
                'tipo' => 'pedido',
                'id' => (string) $pedido['T005_Id'],
                'rotulo' => 'Pedido Nº ' . $pedido['T005_Id'],
            ), $pedidos),
            'itens' => array_map(static fn (array $item): array => self::item($item, 'T004', 3, $precoBruto), $itens),
        );
        $idsPedidos = array_map(static fn (array $pedido): string => (string) $pedido['T005_Id'], $pedidos);
        $historico = Historico::orcamento($banco, $id, $idsPedidos);
        if ($historico === null) {
            return array('erro' => self::FALHA);
        }
        $documento['historico'] = Historico::comEmails($banco, $empresa, 'orcamento', $id, Historico::comDecisao($historico, $linha));
        $temPedido = $pedidos !== array();
        // O cabeçalho trava (T003.php:209). Gerar de novo continua: a linha que já tem T006 fica de fora.
        // Incluir outro item só trava com bloqueioOrcamentoConfirmado (T004.php:270).
        $documento['gravar'] = $temPedido
            ? array('permitido' => false, 'motivo' => Apoio::JA_GEROU)
            : array('permitido' => true);
        $documento['gerar'] = GerarPedido::liberacao((string) ($linha['T003_Flag_Status_Liberacao'] ?? ''));
        if (!$temPedido) {
            $documento = self::comAlcadaAoVivo($contexto, $documento, $linha, $id);
        }
        $documento['editarItens'] = $temPedido && $bloqueiaIncluir
            ? array('permitido' => false, 'motivo' => Apoio::JA_GEROU)
            : array('permitido' => true);
        $documento['aprovar'] = array('permitido' => true);
        $listas = self::listas($banco);
        if ($listas === null) {
            return array('erro' => self::FALHA);
        }
        return Anexos::completar($banco, self::comFrete($documento, $linha, 'T003', $travaPortador, $listas), (string) ($linha['T003_D024_Id'] ?? ''), 'T188', 'T188_T003_Id', $id);
    }

    /** @param \Fx\Framework\Banco\Conexao $banco */
    private static function pedido($banco, int $empresa, string $id, bool $precoBruto, bool $travaPortador): ?array
    {
        // Os mesmos campos do form do ven002 (form.php:235), o documento do cliente da D024 e os
        // totais gravados da T005, espelhos dos da T003.
        $linhas = $banco->consultar(
            'SELECT T005_Id, T005_T003_Id, T005_D024_Id, T005_Flag_Status, T005_Data_Emissao, D024_Nome_Fantasia, T005_Valor_Total,'
            . " IF(D024_Flag_Pessoa_Fisica_Juridica = 'F', D024_Cpf, D024_Cnpj) AS Documento,"
            . ' T005_Ordem_Compra, T005_Prazo_Entrega, T005_Observacao, T005_Flag_Destino_Produto,'
            . ' T005_Flag_Lista_Preco, T005_Validade_Proposta,'
            . ' T005_Valor_Total_Produtos_Sem_Desconto, T005_Valor_Desconto, T005_Valor_Total_Produtos, T005_Valor_Frete,'
            . ' T005_Valor_Total_IPI, T005_Valor_ICMS_Substituicao AS ValorDaSt, T005_Valor_Total_ICMS, T005_Valor_Total_PIS, T005_Valor_Total_COFINS,'
            . ' T005_Flag_Frete, T005_D022_Id, T005_D036_Id, T005_D027_Id, D024_D027_Id, T005_D013_Id, D013_Nome_Contato AS Contato,'
            . ' D022_Nome_Empresa AS Transportadora, D036_Tipo_Transporte AS TipoTransporte, D027_Portador AS Portador,'
            . ' T005_Nome_Status, Vendedor.C007_Primeiro_Nome AS Vendedor,'
            . ' T005_Flag_Status_Liberacao, T005_Motivo_Pedido_Liberacao, T005_Liberou_Alcada_Data,'
            . ' T005_Liberou_Alcada_Observacao_Nao_Liberado, Liberou.C007_Primeiro_Nome AS Liberou'
            . ' FROM T005'
            . ' LEFT JOIN C007 AS Liberou ON Liberou.C007_Id = T005_Liberou_Alcada_C007_Id'
            . ' LEFT JOIN D024 ON D024_Id = T005_D024_Id'
            . ' LEFT JOIN D022 ON D022_Id = T005_D022_Id'
            . ' LEFT JOIN D013 ON D013_Id = T005_D013_Id'
            . ' LEFT JOIN D036 ON D036_Id = T005_D036_Id'
            . ' LEFT JOIN D027 ON D027_Id = T005_D027_Id'
            . ' LEFT JOIN C007 AS Vendedor ON Vendedor.C007_Id = T005_C007_Id_Vendedor_Interno'
            . ' WHERE T005_Id = ' . $id . ' AND T005_C004_Id = ' . $empresa
        );
        if ($linhas === false) {
            return array('erro' => self::FALHA);
        }
        if (!isset($linhas[0])) {
            return null;
        }
        $linha = $linhas[0];
        // Os preços do item como na grade do ven002 (grid.php:351-352).
        // Marca, OC, OP e estoque da grade de itens (ven002/grid.php:316, 323, 324 e 329).
        $itens = $banco->consultar(
            'SELECT T006_Id, T006_Item, T006_Codigo_Produto, T006_Descricao_Produto, SUBSTRING(D082_Marca, 1, 15) AS Marca,'
            . ' T006_Quantidade_Estoque AS Estoque, T006_Quantidade_OC AS OC, T006_Quantidade_OP AS OP, D001_Qte_Embalagem AS Embalagem, T006_Codigo_Substituto AS CodigoCliente, T006_Numero_Pedido_Compra AS OcCliente, T006_Item_Pedido_Compra AS ItemOc,'
            . ' unPadrao.D037_Unidade, T006_Quantidade,'
            . ' T006_Valor_Preco_Tabela, T006_Percentual_Desconto, T006_Valor_Preco_Unitario, T006_Valor_Total_Preco,'
            . ' T006_Valor_Preco_Original_Bruto, T006_Percentual_Desconto_Bruto, T006_Valor_Preco_Bruto,'
            . ' CfopItem.D006_Codigo_CFOP AS CfopItem'
            . ' FROM T006 LEFT JOIN D037 AS unPadrao ON unPadrao.D037_Id = T006_D037_Id'
            . ' LEFT JOIN D006 AS CfopItem ON CfopItem.D006_Id = T006_D006_Id'
            . ' LEFT JOIN D009 ON D009_Id = T006_D009_Id'
            . ' LEFT JOIN D049 ON D049_Id = D009_D049_Id'
            . ' LEFT JOIN D082 ON D082_Id = D049_D082_Id'
            . ' LEFT JOIN D001 ON D001_Id = D049_D001_Id'
            . ' WHERE T006_T005_Id = ' . $id
            . ' ORDER BY T006_Item, T006_Id'
        );
        $condicoes = self::condicoes($banco, (float) ($linha['T005_Valor_Total'] ?? 0));
        // As parcelas do pedido são a T090, espelho da T089 (VEN002.php, T090_T005_Id).
        $parcelas = self::parcelas($banco, 'T090', 'T090_T005_Id', $id);
        if ($condicoes === false) {
            return array('erro' => self::SEM_CONDICOES);
        }
        if ($itens === false || $parcelas === false) {
            return array('erro' => self::FALHA);
        }
        $orcamento = (string) ($linha['T005_T003_Id'] ?? '');
        $vinculos = ctype_digit($orcamento) && (int) $orcamento > 0
            ? array(array('tipo' => 'orcamento', 'id' => $orcamento, 'rotulo' => 'Orçamento Nº ' . $orcamento))
            : array();
        $documento = array(
            'tipo' => 'pedido',
            'id' => $id,
            'titulo' => 'Pedido Nº ' . $id,
            'emissao' => self::dia((string) ($linha['T005_Data_Emissao'] ?? '')),
            'cliente' => (string) ($linha['D024_Nome_Fantasia'] ?? ''),
            'clienteId' => (string) ($linha['T005_D024_Id'] ?? ''),
            'documentoCliente' => (string) ($linha['Documento'] ?? ''),
            'ordemCompra' => trim((string) ($linha['T005_Ordem_Compra'] ?? '')),
            'prazoEntrega' => self::dia((string) ($linha['T005_Prazo_Entrega'] ?? '')),
            'observacao' => trim((string) ($linha['T005_Observacao'] ?? '')),
            // Lista e validade são os campos do form do ven002 (form.php:356 e 421).
            'listaPreco' => self::listaPreco($linha['T005_Flag_Lista_Preco'] ?? ''),
            'validade' => trim((string) ($linha['T005_Validade_Proposta'] ?? '')),
            'condicoes' => $condicoes,
            'parcelas' => $parcelas['parcelas'],
            'prazoMedio' => $parcelas['prazoMedio'],
            'totais' => self::totais($linha, 'T005'),
            'status' => (string) ($linha['T005_Nome_Status'] ?? ''),
            'flag' => (string) ($linha['T005_Flag_Status'] ?? ''),
            'alcada' => self::notaDaAlcada($linha, 'T005'),
            'aprovacao' => self::aprovacao($linha, 'T005'),
            'anexos' => 0,
            'vendedor' => (string) ($linha['Vendedor'] ?? ''),
            'precoBruto' => $precoBruto,
            'vinculos' => $vinculos,
            'itens' => array_map(static fn (array $item): array => self::item($item, 'T006', 2, $precoBruto), $itens),
        );
        $historico = Historico::pedido($banco, $id);
        if ($historico === null) {
            return array('erro' => self::FALHA);
        }
        $documento['historico'] = Historico::comEmails($banco, $empresa, 'pedido', $id, $historico);
        $flag = (string) ($linha['T005_Flag_Status'] ?? '');
        $nome = (string) ($linha['T005_Nome_Status'] ?? '');
        $pendente = $flag === '0' || ($flag === '' && $nome === 'Pendente');
        $documento['gravar'] = $pendente
            ? array('permitido' => true)
            : array('permitido' => false, 'motivo' => Apoio::PEDIDO_FECHADO);
        $documento['editarItens'] = $documento['gravar'];
        $listas = self::listas($banco);
        if ($listas === null) {
            return array('erro' => self::FALHA);
        }
        return Anexos::completar($banco, self::comFrete($documento, $linha, 'T005', $travaPortador, $listas), (string) ($linha['T005_D024_Id'] ?? ''), 'T167', 'T167_T005_Id', $id);
    }

    /**
     * @return array{id: string, item: string, codigo: string, produto: string, marca: string, estoque: string, oc: string, op: string, unidade: string, quantidade: string, precoTabela: string, desconto: string, precoVenda: string, total: string}
     */
    private static function item(array $linha, string $prefixo, int $casas, bool $precoBruto): array
    {
        // Com preço bruto, a grade esconde tabela/desconto/preço/total líquidos e mostra os brutos
        // (ven001/grid.php:408-411). O total bruto é preço vezes quantidade, como na própria grade.
        $tabela = $precoBruto ? ($linha[$prefixo . '_Valor_Preco_Original_Bruto'] ?? '') : ($linha[$prefixo . '_Valor_Preco_Tabela'] ?? '');
        $desconto = $precoBruto ? ($linha[$prefixo . '_Percentual_Desconto_Bruto'] ?? '') : ($linha[$prefixo . '_Percentual_Desconto'] ?? '');
        $preco = $precoBruto ? ($linha[$prefixo . '_Valor_Preco_Bruto'] ?? '') : ($linha[$prefixo . '_Valor_Preco_Unitario'] ?? '');
        $total = $precoBruto
            ? (is_numeric($linha[$prefixo . '_Valor_Preco_Bruto'] ?? null) && is_numeric($linha[$prefixo . '_Quantidade'] ?? null)
                ? (float) $linha[$prefixo . '_Valor_Preco_Bruto'] * (float) $linha[$prefixo . '_Quantidade']
                : '')
            : ($linha[$prefixo . '_Valor_Total_Preco'] ?? '');
        return array(
            'id' => (string) ($linha[$prefixo . '_Id'] ?? ''),
            'item' => (string) ($linha[$prefixo . '_Item'] ?? ''),
            'codigo' => (string) ($linha[$prefixo . '_Codigo_Produto'] ?? ''),
            'produto' => (string) ($linha[$prefixo . '_Descricao_Produto'] ?? ''),
            'marca' => (string) ($linha['Marca'] ?? ''),
            'estoque' => self::quantidade($linha['Estoque'] ?? '', 2),
            'oc' => self::quantidade($linha['OC'] ?? '', 2),
            'op' => self::quantidade($linha['OP'] ?? '', 2),
            'unidade' => (string) ($linha['D037_Unidade'] ?? ''),
            'codigoCliente' => trim((string) ($linha['CodigoCliente'] ?? '')),
            // A ordem de compra do cliente (xPed/nItemPed na NF-e); a coluna OC é a quantidade em compra.
            'ocCliente' => trim((string) ($linha['OcCliente'] ?? '')),
            'itemOc' => (int) ($linha['ItemOc'] ?? 0) > 0 ? (string) (int) $linha['ItemOc'] : '',
            'embalagem' => (float) ($linha['Embalagem'] ?? 0) > 0
                ? self::quantidade($linha['Embalagem'], fmod((float) $linha['Embalagem'], 1.0) == 0.0 ? 0 : 3) : '',
            'quantidade' => self::quantidade($linha[$prefixo . '_Quantidade'] ?? '', $casas),
            'precoTabela' => self::moeda($tabela),
            'desconto' => self::percentual($desconto),
            'precoVenda' => self::moeda($preco),
            'total' => self::moeda($total),
            'cfop' => trim((string) ($linha['CfopItem'] ?? '')),
        ) + ($prefixo === 'T004' ? array(
            // A confirmação do item do orçamento (a coluna Conf do ven001/grid.php:388).
            'confirmado' => (float) ($linha['T004_Quantidade_Confirmada'] ?? 0) > 0,
            'noPedido' => (int) ($linha['NoPedido'] ?? 0) > 0,
        ) : array());
    }


    /**
     * Os totais gravados do documento: tabela (sem desconto), desconto (valor e %), produtos, frete e total.
     *
     * @return array{tabela: string, desconto: string, descontoPercentual: string, produtos: string, frete: string, total: string}
     */
    private static function totais(array $linha, string $prefixo): array
    {
        $tabela = (float) ($linha[$prefixo . '_Valor_Total_Produtos_Sem_Desconto'] ?? 0);
        $desconto = (float) ($linha[$prefixo . '_Valor_Desconto'] ?? 0);
        return array(
            'tabela' => self::moeda($linha[$prefixo . '_Valor_Total_Produtos_Sem_Desconto'] ?? ''),
            'desconto' => self::moeda($linha[$prefixo . '_Valor_Desconto'] ?? ''),
            'descontoPercentual' => $tabela > 0 && $desconto > 0 ? number_format($desconto / $tabela * 100, 1, ',', '.') : '',
            'produtos' => self::moeda($linha[$prefixo . '_Valor_Total_Produtos'] ?? ''),
            'frete' => self::moeda($linha[$prefixo . '_Valor_Frete'] ?? ''),
            'total' => self::moeda($linha[$prefixo . '_Valor_Total'] ?? ''),
            'tributos' => self::tributos($linha, $prefixo),
        );
    }

    /**
     * Os tributos que o recálculo gravou no cabeçalho (T00x_Gravar_Totalizacao_4): IPI e ST somam no
     * total da nota; ICMS, PIS e COFINS já estão no preço. O vendedor vê quanto do total é tributo.
     *
     * @param array<string, mixed> $linha
     * @return array<string, string>
     */
    private static function tributos(array $linha, string $prefixo): array
    {
        $v = static fn (string $coluna): float => (float) ($linha[$prefixo . '_' . $coluna] ?? 0);
        $st = (float) ($linha['ValorDaSt'] ?? 0);
        $soma = $v('Valor_Total_IPI') + $st + $v('Valor_Total_ICMS') + $v('Valor_Total_PIS') + $v('Valor_Total_COFINS');
        $total = $v('Valor_Total');
        return array(
            'ipi' => number_format($v('Valor_Total_IPI'), 2, ',', '.'),
            'st' => number_format($st, 2, ',', '.'),
            'icms' => number_format($v('Valor_Total_ICMS'), 2, ',', '.'),
            'pis' => number_format($v('Valor_Total_PIS'), 2, ',', '.'),
            'cofins' => number_format($v('Valor_Total_COFINS'), 2, ',', '.'),
            'total' => number_format($soma, 2, ',', '.'),
            'percentual' => $total > 0 ? number_format($soma / $total * 100, 1, ',', '.') : '',
        );
    }

    /**
     * As condições da faixa em que o total cai (docs/adr/0021). Sem faixa, lista vazia.
     * false = a consulta falhou.
     *
     * @return list<string>|false
     */
    private static function condicoes($banco, float $total): array|false
    {
        $valor = number_format($total, 2, '.', '');
        $linhas = $banco->consultar(
            'SELECT c.prazos FROM fx_condicao_pagamento c'
            . ' INNER JOIN fx_faixa_pagamento f ON f.id = c.faixa_id'
            . ' WHERE f.valor_minimo <= ' . $valor . ' AND f.valor_maximo >= ' . $valor
            . ' AND f.id = (SELECT id FROM fx_faixa_pagamento WHERE valor_minimo <= ' . $valor
            . ' AND valor_maximo >= ' . $valor . ' ORDER BY valor_minimo DESC LIMIT 1)'
            . ' ORDER BY c.ordem'
        );
        if ($linhas === false) {
            return false;
        }
        return array_map(static fn (array $linha): string => (string) ($linha['prazos'] ?? ''), $linhas);
    }

    /**
     * As parcelas gravadas do documento (T089 no orçamento, T090 no pedido).
     *
     * @return array{parcelas: list<array{numero: string, prazo: string, vencimento: string, valor: string}>, prazoMedio: string}|false
     */
    private static function parcelas($banco, string $tabela, string $coluna, string $id): array|false
    {
        $linhas = $banco->consultar(
            'SELECT ' . $tabela . '_Numero_Parcela AS numero, ' . $tabela . '_Prazos_Dias AS prazo, '
            . $tabela . '_Data_Vencimento AS vencimento, ' . $tabela . '_Valor_Parcela AS valor'
            . ' FROM ' . $tabela . ' WHERE ' . $coluna . ' = ' . $id
            . ' ORDER BY ' . $tabela . '_Numero_Parcela, ' . $tabela . '_Id'
        );
        if ($linhas === false) {
            return false;
        }
        $parcelas = array();
        $soma = 0.0;
        $quantas = 0;
        foreach ($linhas as $linha) {
            $prazo = trim((string) ($linha['prazo'] ?? ''));
            $parcelas[] = array(
                'numero' => (string) ($linha['numero'] ?? ''),
                'prazo' => $prazo,
                'vencimento' => self::dia((string) ($linha['vencimento'] ?? '')),
                'valor' => self::moeda($linha['valor'] ?? ''),
            );
            if (is_numeric($prazo)) {
                $soma += (float) $prazo;
                $quantas++;
            }
        }
        return array(
            'parcelas' => $parcelas,
            'prazoMedio' => $quantas > 0 ? (string) (int) round($soma / $quantas) : '',
        );
    }

    /** Preço 1 a 5, como o select do form (ven001/form.php:311-318). */
    private static function listaPreco(mixed $flag): string
    {
        $flag = (string) $flag;
        return in_array($flag, array('1', '2', '3', '4', '5'), true) ? 'Preço ' . $flag : '';
    }

    private static function dia(string $valor): string
    {
        $texto = substr(trim($valor), 0, 10);
        if ($texto === '' || $texto === '0000-00-00') {
            return '';
        }
        $data = \DateTime::createFromFormat('!Y-m-d', $texto);
        return $data instanceof \DateTime && $data->format('Y-m-d') === $texto ? $data->format('d/m/Y') : '';
    }

    private static function moeda(mixed $valor): string
    {
        if ($valor === null || $valor === '') {
            return '';
        }
        return number_format((float) $valor, 2, ',', '.');
    }

    private static function quantidade(mixed $valor, int $casas): string
    {
        if ($valor === null || $valor === '') {
            return '';
        }
        return number_format((float) $valor, $casas, ',', '.');
    }

    /** O percentual de desconto do item; zero sai vazio, como na grade do legado. */
    private static function percentual(mixed $valor): string
    {
        $numero = (float) $valor;
        if ($valor === null || $valor === '' || abs($numero) < 0.005) {
            return '';
        }
        return number_format($numero, 1, ',', '.');
    }

    /**
     * @param array<string, mixed> $documento
     * @param array<string, mixed> $linha
     * @param array{portadores: list<array{valor: string, rotulo: string}>, tipos: list<array{valor: string, rotulo: string}>} $listas
     * @return array<string, mixed>
     */
    /** @return list<array{valor: string, rotulo: string}> */
    private static function destinos(): array
    {
        $opcoes = array();
        foreach (Cabecalho::DESTINOS as $valor => $rotulo) {
            $opcoes[] = array('valor' => (string) $valor, 'rotulo' => $rotulo);
        }
        return $opcoes;
    }

    private static function comFrete(array $documento, array $linha, string $prefixo, bool $trava, array $listas): array
    {
        $flag = trim((string) ($linha[$prefixo . '_Flag_Frete'] ?? ''));
        $documento['fretePorConta'] = in_array($flag, array('0', '1', '2', '3', '4', '9'), true) ? $flag : '';
        $documento['transportadoraId'] = trim((string) ($linha[$prefixo . '_D022_Id'] ?? ''));
        $documento['transportadora'] = trim((string) ($linha['Transportadora'] ?? ''));
        $documento['contatoId'] = trim((string) ($linha[$prefixo . '_D013_Id'] ?? ''));
        $documento['contato'] = trim((string) ($linha['Contato'] ?? ''));
        $documento['tipoTransporteId'] = trim((string) ($linha[$prefixo . '_D036_Id'] ?? ''));
        $documento['tipoTransporte'] = trim((string) ($linha['TipoTransporte'] ?? ''));
        $documento['portadorId'] = trim((string) ($linha[$prefixo . '_D027_Id'] ?? ''));
        $documento['portador'] = trim((string) ($linha['Portador'] ?? ''));
        $documento['portadorSomenteLeitura'] = $trava && trim((string) ($linha['D024_D027_Id'] ?? '')) !== '';
        $documento['portadores'] = $listas['portadores'];
        $documento['tiposTransporte'] = $listas['tipos'];
        $documento['destino'] = trim((string) ($linha[$prefixo . '_Flag_Destino_Produto'] ?? ''));
        $documento['destinos'] = self::destinos();
        return $documento;
    }

    /**
     * @return array{portadores: list<array{valor: string, rotulo: string}>, tipos: list<array{valor: string, rotulo: string}>}|null
     */
    private static function listas($banco): ?array
    {
        $portadores = $banco->consultar(
            "SELECT D027_Id, D027_Portador FROM D027 WHERE D027_Flag_Ativo = 'S' AND D027_Flag_Exibe_CRM = 'S' ORDER BY D027_Portador"
        );
        $tipos = $banco->consultar('SELECT D036_Id, D036_Tipo_Transporte FROM D036 ORDER BY D036_Tipo_Transporte');
        if ($portadores === false || $tipos === false) {
            return null;
        }
        $opcoesPortador = array();
        foreach ($portadores as $linha) {
            $rotulo = trim((string) ($linha['D027_Portador'] ?? ''));
            $valor = trim((string) ($linha['D027_Id'] ?? ''));
            if ($rotulo === '' || $valor === '') {
                continue;
            }
            $opcoesPortador[] = array('valor' => $valor, 'rotulo' => $rotulo);
        }
        $opcoesTipo = array();
        foreach ($tipos as $linha) {
            $rotulo = trim((string) ($linha['D036_Tipo_Transporte'] ?? ''));
            $valor = trim((string) ($linha['D036_Id'] ?? ''));
            if ($rotulo === '' || $valor === '') {
                continue;
            }
            $opcoesTipo[] = array('valor' => $valor, 'rotulo' => $rotulo);
        }
        return array('portadores' => $opcoesPortador, 'tipos' => $opcoesTipo);
    }
}
