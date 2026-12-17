<?php

namespace Fx\Dominio\Fiscal;

use Fx\Dominio\Estoque\Historico;
use Fx\Dominio\Financeiro\TitulosDaNota;
use Fx\Dominio\Vendas\CodigoDoCliente;
use Fx\Framework\Banco\Conexao;

/**
 * Gera a nota fiscal de um pedido: o VEN012::gerarNotaFiscal (VEN012.php:3737) mais o que o lote do
 * ven012 fazia em volta (gerarNFValidacaoFormulario antes; gerarNFTotalizar depois) e o que os
 * gatilhos PHP da T007 e da T008 faziam a cada INSERT/UPDATE (configuracoes/T007.php e T008.php).
 * Tudo numa transação: ou a nota sai inteira, com estoque e títulos, ou nada muda.
 *
 * Passos: confere o pedido (ValidacaoDaNota), o número e a série (NumeracaoDaNota), a observação
 * fiscal (ObservacaoDaNota) e a separação; grava o cabeçalho (T007/T007A, copiado do pedido no
 * banco), as parcelas da nota (T118), os itens (T008/T008A) com o ICMS, o FCP e o CBS/IBS
 * recalculados (ImpostosDosItens), o histórico de estoque (T001) por locação separada, o ST de
 * compra consumido (T290); totaliza item e nota pelas rotinas do banco, o frete calculado, as
 * informações adicionais com [CAMPO]/[FORMULA], refaz o saldo do produto (Historico), gera os
 * títulos (TitulosDaNota), grava o último número na C004, o histórico do pedido (T178) e a tarefa
 * do cliente (D085), e trava a nota para edição.
 *
 * Fica de fora, recusado com aviso: documento que não é NF, NF-e, NFC-e ou ACP; CFOP de entrada ou
 * que gera contas a pagar; ST em contas a pagar (C031 gerarStContasPagar); estoque da matriz.
 * Comissão é zero, como no legado (VEN001::calcularComissao e calcularComissaoTotal devolvem zero).
 */
final class GeracaoDaNota
{
    public const FALHA = 'Não foi possível gravar a nota fiscal.';
    public const SEM_PEDIDO = 'Pedido não encontrado.';
    public const NAO_SEPARADO = 'Há itens que não foram separados por inteiro:';
    public const OBSERVACAO_LONGA = 'A observação fiscal passou de 2000 caracteres. Diminua a observação do pedido; ela está com %d caracteres.';

    /** As chaves da C031 que a geração lê. */
    public static function chavesDaConfiguracao(): array
    {
        return array('exibirObservacaoClienteNF', 'exibirObservacaoPedidonaNF', 'exibirObservacaoVendedornaNF', 'exibirObservacaoOCnaNF',
            'exibirObservacaoAreaClientenaNF', 'exibirObservacaoContatonaNF', 'exibirTipoFreteNaNF', 'exibirNoDanfeValorTribTransp',
            'precopadraoVendaProduto', 'ratearFreteVendaNoCusto', 'gerarVencTituloReceberFinalSemana', 'gerarStContasPagar',
            'permiteTransportarDiferentesUF', 'statusInicialPedido', 'desabilitarSeparacao', 'venderEstoqueMatriz');
    }

    /**
     * @param array<string, string> $c031 as chaves de chavesDaConfiguracao()
     * @return array{ok: true, nota: string, numero: string}|array{ok: false, motivo: string}
     */
    public static function gerar(Conexao $banco, string $pedido, int $empresa, int $usuario, array $c031): array
    {
        if (!ctype_digit($pedido)) {
            return self::nao(self::SEM_PEDIDO);
        }
        $c020 = $banco->consultar('SELECT * FROM C020 WHERE C020_C004_Id = ?', array((string) $empresa));
        if ($c020 === false) {
            return self::nao(self::FALHA);
        }
        $c020 = $c020[0] ?? array();

        $validacao = ValidacaoDaNota::conferir($banco, $pedido, $empresa, $c031, $c020);
        if ($validacao !== null) {
            return self::nao($validacao);
        }
        $p = self::cabecalho($banco, $pedido);
        if (is_string($p)) {
            return self::nao($p);
        }
        $acp = (int) $p['T005_Flag_ACP'];
        if (!isset(NumeracaoDaNota::COLUNAS[$acp]) || $acp === 4) {
            return self::nao('O sistema novo gera NF-e, NFC-e, NF e ACP. Gere este documento pelo sistema antigo.');
        }
        if ((string) $p['D006_Flag_Gera_Contas'] === 'P' || (string) $p['D006_Flag_Estoque'] === 'C') {
            return self::nao('A CFOP deste pedido é de entrada ou gera contas a pagar. Gere a nota pelo sistema antigo.');
        }
        if (($c031['gerarStContasPagar'] ?? '') === 'S' && (float) $p['T005_Valor_ICMS_Substituicao_Retencao'] > 0) {
            return self::nao('A configuração gera o ST em contas a pagar, o que o sistema novo ainda não faz. Gere a nota pelo sistema antigo.');
        }
        if (($c031['statusInicialPedido'] ?? '') === '3' || ($c031['desabilitarSeparacao'] ?? '') === 'S') {
            return self::nao('A configuração sem separação ainda não é atendida pelo sistema novo. Gere a nota pelo sistema antigo.');
        }

        $scan = (string) ($c020['C020_NFe_SCAN_Ativado'] ?? '') === 'S';
        $numeracao = NumeracaoDaNota::proxima($banco, $empresa, $acp, $scan);
        if (is_string($numeracao)) {
            return self::nao($numeracao);
        }
        if ($acp === 6) {
            $trava = NumeracaoDaNota::conferirEmpresa($banco, $empresa, $numeracao['serie'], (string) $p['C004_Cnpj'], (string) $p['C004_Banco_Dados']);
            if ($trava !== null) {
                return self::nao($trava);
            }
        }
        $redespacho = null;
        if ((int) ($p['T005A_D148_Id_Redespacho'] ?? 0) > 0) {
            $linhas = $banco->consultar('SELECT D148.*, D020_Nome_Cidade, D018_UF FROM D148 LEFT JOIN D020 ON D020_Id = D148_D020_Id'
                . ' LEFT JOIN D018 ON D018_Id = D148_D018_Id WHERE D148_Id = ?', array((string) $p['T005A_D148_Id_Redespacho']));
            if ($linhas === false) {
                return self::nao(self::FALHA);
            }
            $redespacho = $linhas[0] ?? null;
        }
        $observacao = ObservacaoDaNota::montar($p, $c031, $redespacho);
        if (strlen($observacao) > ObservacaoDaNota::LIMITE) {
            return self::nao(sprintf(self::OBSERVACAO_LONGA, strlen($observacao)));
        }
        $impostos = ImpostosDosItens::calcular($banco, 'pedido', $pedido);
        if (is_string($impostos)) {
            return self::nao($impostos);
        }
        $porItem = array();
        foreach ($impostos ?? array() as $linha) {
            $porItem[(string) $linha['item']['id']] = $linha['impostos'];
        }

        $banco->iniciar();
        $resultado = self::gravar($banco, $pedido, $empresa, $usuario, $c031, $c020, $p, $numeracao, $observacao, $porItem);
        if (is_string($resultado)) {
            $banco->desfazer();
            return self::nao($resultado);
        }
        $nota = $resultado['nota'];
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return self::nao(self::FALHA);
        }
        return array('ok' => true, 'nota' => $nota, 'numero' => $numeracao['numero']);
    }

    /** @return array{nota: string}|string a nota gravada, ou a mensagem de falha (a transação é desfeita por quem chama) */
    private static function gravar(Conexao $banco, string $pedido, int $empresa, int $usuario, array $c031, array $c020, array $p,
        array $numeracao, string $observacao, array $porItem): string|array
    {
        $rodar = static function (string $sql, array $valores = array()) use ($banco): string|false {
            return $banco->executar($sql, $valores);
        };
        // As cópias do pedido para a nota (INSERT ... SELECT da T007, T008 e T008A) levam centenas de
        // colunas, e o pedido do legado tem NULL em coluna que a nota não aceita: como no Hardness,
        // que grava em NO_ENGINE_SUBSTITUTION, o NULL vira o padrão da coluna só nessas cópias.
        $copiar = static function (string $sql, array $valores) use ($banco): string|false {
            $modo = $banco->consultar('SELECT @@SESSION.sql_mode AS Modo');
            if ($modo === false || $banco->executar("SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION'") === false) {
                return false;
            }
            $id = $banco->executar($sql, $valores);
            $banco->executar('SET SESSION sql_mode = ?', array((string) ($modo[0]['Modo'] ?? '')));
            return $id;
        };

        // Separação inteira (VEN012.php:4310): item que mexe no estoque precisa estar separado na quantidade do pedido.
        $falta = $banco->consultar(
            'SELECT T006_Codigo_Produto, T006_Descricao_Produto, T006_Quantidade, SUM(T238_Quantidade_Separacao) AS Separado'
            . " FROM T006 LEFT JOIN T238 ON T238_T006_Id = T006_Id LEFT JOIN D006 ON D006_Id = T006_D006_Id"
            . " WHERE T006_T005_Id = ? AND D006_Flag_Estoque != 'N' GROUP BY T006_Id"
            . ' HAVING COUNT(T238_Id) = 0 OR T006_Quantidade != Separado',
            array($pedido)
        );
        if ($falta === false) {
            return self::FALHA;
        }
        if ($falta !== array()) {
            $linhas = array_map(static fn (array $f): string => $f['T006_Codigo_Produto'] . ' - ' . $f['T006_Descricao_Produto'] . ' - '
                . number_format((float) $f['Separado'], 2, ',', '.') . '/' . number_format((float) $f['T006_Quantidade'], 2, ',', '.'), $falta);
            return self::NAO_SEPARADO . "\n" . implode("\n", $linhas);
        }

        $frete = (float) $p['T005_Valor_Frete'];
        $ratear = (string) ($p['T005A_Flag_Ratear_Frete_Custo'] ?? '') !== '' ? (string) $p['T005A_Flag_Ratear_Frete_Custo'] : ($c031['ratearFreteVendaNoCusto'] ?? '');
        if (($c031['precopadraoVendaProduto'] ?? '') === 'bruto' || ($ratear === 'S' && (string) $p['T005_Flag_Frete'] === '0')) {
            $frete = 0.0;
        }
        $duplicatas = ((float) $p['T005_Valor_Entrada'] > 0 ? 1 : 0)
            + (((float) $p['T005_Valor_Total'] > 0 && (float) $p['T005_Valor_Entrada'] !== (float) $p['T005_Valor_Total']) ? (int) $p['T005_Numero_Parcelas'] : 0);
        $presenca = (int) $p['T005_Flag_ACP'] === 8 ? 1 : (trim((string) ($p['T005_Canal_Vendas_Ecommerce'] ?? '')) !== '' ? 2 : 3);
        $intermediador = $presenca === 1 ? '' : (trim((string) ($p['D027_Cnpj_Intermediador_Transacao'] ?? '')) !== '' ? '1' : '0');
        $tipoPessoa = (string) $p['D024_Flag_Pessoa_Fisica_Juridica'];
        $documento = $tipoPessoa === 'J' ? (string) $p['D024_Cnpj'] : ($tipoPessoa === 'I' ? (string) $p['C004_Cnpj'] : (string) $p['D024_Cpf']);
        $fuso = date('P');

        $nota = $copiar(self::insercaoDoCabecalho(), array(
            (string) ($c020['C020_NFe_SCAN_Ativado'] ?? ''), $numeracao['numero'], $numeracao['serie'], $fuso, $fuso, (string) $duplicatas,
            self::n($frete), $observacao, $documento, (string) self::classificacao($p), (string) ($c020['C020_Casas_Decimais_Quantidade'] ?? '0'),
            ($c031['exibirNoDanfeValorTribTransp'] ?? '') === 'S' ? 'S' : 'N', (string) $usuario, self::destinoOperacao($p), (string) $presenca,
            $intermediador, $pedido,
        ));
        if ($nota === false || $nota === '0') {
            return self::FALHA;
        }
        $passos = array(
            // O regime IBS/CBS da empresa fica na nota como foi na emissão, e o total RT como valor comercial
            // vem do pedido (VEN012.php:4760, NT 2026.005).
            array('INSERT INTO T007A (T007A_T007_Id, T007A_Flag_Conversao_Unidade, T007A_D148_Id_Redespacho, T007A_Flag_Usar_Total_Reforma,'
                . ' T007A_Regime_Apuracao_IBS_CBS) VALUES (?, ?, ?, ?, ?)',
                array($nota, (string) ($p['T005A_Flag_Conversao_Unidade'] ?? ''), (string) max(0, (int) ($p['T005A_D148_Id_Redespacho'] ?? 0)),
                    (string) ($p['T005A_Flag_Usar_Total_Reforma'] ?? '') === 'S' ? 'S' : 'N',
                    trim((string) ($p['C004_Regime_Apuracao_IBS_CBS'] ?? '')) === '' ? null : trim((string) $p['C004_Regime_Apuracao_IBS_CBS']))),
            array("UPDATE T005 SET T005_T007_Id = ?, T005_Flag_Status = '4', T005_Nome_Status = T005_Status_Pedido(4, 1), T005_Flag_Marcado = 'N' WHERE T005_Id = ?",
                array($nota, $pedido)),
        );
        foreach ($passos as [$sql, $valores]) {
            if ($rodar($sql, $valores) === false) {
                return self::FALHA;
            }
        }

        $pulaFimDeSemana = ($c031['gerarVencTituloReceberFinalSemana'] ?? '') === 'N';
        $porData = (string) $p['T005_Pgto_Primeiro_Vcto_Tipo'] === 'DATA';
        $erro = self::parcelasDaNota($banco, $pedido, $nota, $porData, $pulaFimDeSemana);
        if ($erro !== null) {
            return $erro;
        }

        $itens = $banco->consultar(
            'SELECT T006_Id, T006_D009_Id, T006_Codigo_Produto, T006_Quantidade, T006_Valor_ICMS_Substituicao_Retencao, T006_Valor_ICMS,'
            . ' T006_Valor_IPI, T006_Valor_PIS, T006_Valor_COFINS, T006_Valor_Preco_Unitario, T006_D006_Id, D006_Flag_Venda_Compra_Outros,'
            . ' D006_Codigo_Beneficio_Fiscal, D006_Valor_Codigo_Beneficio_Fiscal, D024_Codigo_Beneficio_Fiscal,'
            . ' D006_Codigo_Beneficio_Credito_Presumido, D006_Percentual_Beneficio_Credito_Presumido,'
            . ' D006_Codigo_Beneficio_Reducao_Base_ICMS, T006_Aliquota_ICMS, T006_ST_ICMS_Interno, T006A_Percentual_FCP'
            . ' FROM T006 LEFT JOIN D006 ON D006_Id = T006_D006_Id LEFT JOIN T006A ON T006A_T006_Id = T006_Id'
            . ' LEFT JOIN T005 ON T005_Id = T006_T005_Id LEFT JOIN D024 ON D024_Id = T005_D024_Id'
            . ' WHERE T006_T005_Id = ? AND T006_Quantidade > 0 AND T006_Flag_Status != 3 ORDER BY T006_Item',
            array($pedido)
        );
        if ($itens === false || $itens === array()) {
            return $itens === false ? self::FALHA : 'O pedido não tem itens para a nota.';
        }
        $operacao = match ((string) $p['D006_Flag_Estoque']) {
            'D' => 'S',
            'N' => 'N',
            default => 'E',
        };
        $reforma = (string) ($p['C004_Flag_Tipo_Preenchimento_Reforma_Tributaria'] ?? '') === '1';
        $observacaoCliente = ($c031['exibirObservacaoClienteNF'] ?? '') === 'S';
        $produtos = array();
        foreach ($itens as $item) {
            $imp = $porItem[(string) $item['T006_Id']] ?? array();
            $icms = array_key_exists('Aliquota_ICMS', $imp) ? $imp['Aliquota_ICMS'] : $item['T006_Aliquota_ICMS'];
            $stInterno = array_key_exists('ST_ICMS_Interno', $imp) ? $imp['ST_ICMS_Interno'] : $item['T006_ST_ICMS_Interno'];
            $fcp = array_key_exists('Percentual_FCP', $imp) ? $imp['Percentual_FCP'] : $item['T006A_Percentual_FCP'];
            $linha = $copiar(self::insercaoDoItem(), array(
                $nota, $operacao, self::n((float) $icms), (string) self::classificacao($p), self::n((float) $stInterno), self::n((float) $fcp),
                self::beneficioFiscal($item), $observacaoCliente ? 'S' : 'N',
                (string) $item['T006_Id'],
            ));
            if ($linha === false || $linha === '0') {
                return 'Erro ao gravar o produto ' . $item['T006_Codigo_Produto'] . ' na nota.';
            }
            if ($copiar(self::insercaoDoItemExtra($reforma), array_merge(array($linha),
                $reforma ? self::reforma($imp) : array(),
                array((string) ($item['D006_Codigo_Beneficio_Credito_Presumido'] ?? ''), self::n((float) ($item['D006_Percentual_Beneficio_Credito_Presumido'] ?? 0)),
                    (string) ($item['D006_Codigo_Beneficio_Reducao_Base_ICMS'] ?? ''), (string) $item['T006_Id']))) === false) {
                return 'Erro ao gravar o produto ' . $item['T006_Codigo_Produto'] . ' na nota.';
            }
            $erro = self::historicoDoItem($banco, $p, $item, $nota, $linha, $numeracao['numero'], $operacao);
            if ($erro !== null) {
                return $erro;
            }
            if ($operacao === 'S' && (string) ($item['D006_Flag_Venda_Compra_Outros'] ?? '') === 'V') {
                $erro = self::stDeCompra($banco, $item, $linha);
                if ($erro !== null) {
                    return $erro;
                }
            }
            $produtos[(string) $item['T006_D009_Id']] = true;
        }

        $passos = array(
            array("UPDATE T007A SET T007A_Flag_Escritura_Sped_Contribuicoes = IF(EXISTS(SELECT 1 FROM T008 LEFT JOIN D006 ON D006_Id = T008_D006_Id"
                . " WHERE T008_T007_Id = ? AND D006_Flag_Escritura_Sped_Contribuicoes = 'S'), 'S', 'N') WHERE T007A_T007_Id = ?", array($nota, $nota)),
            array('UPDATE T008 SET T008_Valor_Total_Custo = 0 WHERE T008_T007_Id = ?', array($nota)),
        );
        foreach ($passos as [$sql, $valores]) {
            if ($rodar($sql, $valores) === false) {
                return self::FALHA;
            }
        }
        $linhas = $banco->consultar('SELECT T008_Id FROM T008 WHERE T008_T007_Id = ?', array($nota));
        if ($linhas === false) {
            return self::FALHA;
        }
        foreach ($linhas as $l) {
            if ($rodar('CALL T008_Gravar_Totalizacao_4(?)', array((string) $l['T008_Id'])) === false) {
                return self::FALHA;
            }
        }
        if ($rodar('CALL T007_Gravar_Totalizacao_4(?)', array($nota)) === false) {
            return self::FALHA;
        }
        $erro = self::depoisDeTotalizar($banco, $nota);
        if ($erro !== null) {
            return $erro;
        }
        foreach (array_keys($produtos) as $produto) {
            if ((int) $produto <= 0 || $operacao === 'N') {
                continue;
            }
            $erro = Historico::reprocessarVenda($banco, (string) $produto);
            if ($erro !== null) {
                return $erro;
            }
        }

        if ((string) $p['D006_Flag_Gera_Contas'] === 'R') {
            $totais = $banco->consultar('SELECT T007_Valor_Total, T007_Valor_Total_Produtos + T007_Valor_Mao_Obra AS Base FROM T007 WHERE T007_Id = ?', array($nota));
            if ($totais === false || !isset($totais[0])) {
                return self::FALHA;
            }
            $contas = (int) $p['T005_D024_Id_Contas'] > 0 ? (string) $p['T005_D024_Id_Contas'] : (string) $p['T005_D024_Id'];
            $erro = TitulosDaNota::gerar($banco, $pedido, array(
                'T007_Id' => $nota, 'Numero' => $numeracao['numero'], 'C004_Id' => (string) $empresa, 'D024_Id' => $contas,
                'D021_Id' => $p['T005_D021_Id'], 'D014_Id' => $p['D006_D014_Id'], 'D032_Id' => $p['D014_D032_Id'], 'D062_Id' => $p['D024_D062_Id'],
                'Nome_Cliente' => (string) $p['D024_Nome_Empresa'], 'Protestar' => (string) ($p['D024_Flag_Enviar_Banco_Protestar'] ?? ''),
                'Desconto_Tabela' => (float) ($p['D024_Percentual_Desconto_Tabela'] ?? 0), 'Pgto_Data' => $porData ? 'S' : 'N',
                'Base_Comissao' => (float) $totais[0]['Base'], 'Valor_Total' => (float) $totais[0]['T007_Valor_Total'],
                'Comissao' => (float) $p['T005_Percentual_Comissao'], 'Comissao_Representante' => (float) $p['T005_Percentual_Comissao_Representante'],
                'Comissao_Externo' => (float) $p['T005_Percentual_Comissao_Externo'], 'Comissao_Usuario' => (float) $p['T005_Percentual_Comissao_Usuario'],
            ), $pulaFimDeSemana);
            if ($erro !== null) {
                return $erro;
            }
        }

        $tipo = (int) $p['T005_Flag_ACP'] === 3 ? 'ACP' : ((int) $p['T005_Flag_ACP'] === 6 ? 'NF-e' : ((int) $p['T005_Flag_ACP'] === 8 ? 'NFC-e' : 'nota fiscal'));
        $passos = array(
            array('UPDATE C004 SET ' . NumeracaoDaNota::COLUNAS[(int) $p['T005_Flag_ACP']] . ' = ? WHERE C004_Id = ?', array($numeracao['numero'], (string) $empresa)),
            array("INSERT INTO T178 (T178_T005_Id, T178_C007_Id, T178_Data, T178_Descricao, T178_Observacao) VALUES (?, ?, CURRENT_TIMESTAMP(), ?, '')",
                array($pedido, (string) $usuario, 'Gerou a ' . $tipo . ' ' . $numeracao['numero'])),
            array("INSERT INTO D085 (D085_D024_Id, D085_C007_Id, D085_Data, D085_Hora, D085_Mensagem, D085_Entidade, D085_Id_Entidade, D085_Flag_Manual,"
                . " D085_T007_Id, D085_Flag_Tipo, D085_D013_Id, D085_T005_Id, D085_T003_Id, D085_D021_Id)"
                . " VALUES (?, ?, CURDATE(), CURTIME(), ?, 'T007', ?, 'N', ?, '5', ?, ?, ?, 0)",
                array((string) $p['T005_D024_Id'], (string) max(0, (int) $p['T005_C007_Id_Vendedor_Interno']), 'Nota Fiscal ' . $numeracao['numero'],
                    $nota, $nota, (string) max(0, (int) $p['T005_D013_Id']), $pedido, (string) max(0, (int) ($p['T005_T003_Id'] ?? 0)))),
            array('UPDATE D085 SET D085_T007_Id = ? WHERE D085_T005_Id = ? OR (D085_T003_Id = ? AND D085_T003_Id > 0)',
                array($nota, $pedido, (string) max(0, (int) ($p['T005_T003_Id'] ?? 0)))),
        );
        foreach ($passos as [$sql, $valores]) {
            if ($rodar($sql, $valores) === false) {
                return self::FALHA;
            }
        }
        return array('nota' => (string) $nota);
    }

    /** As parcelas da nota (T118), das do pedido (VEN012.php:4795-4880). */
    private static function parcelasDaNota(Conexao $banco, string $pedido, string $nota, bool $porData, bool $pulaFimDeSemana): ?string
    {
        $parcelas = $banco->consultar(
            'SELECT T090_D027_Id, T090_Numero_Parcela, T090_Prazos_Dias, T090_Valor_Parcela, T090_Numero_Cheque, T090_Banco_Cheque,'
            . ' T090_Agencia_Cheque, T090_Conta_Corrente_Cheque, T090_Nome_Cheque, T090_Data_Cheque, T090_Cidade_Cheque, T090_Taxa_Juros,'
            . ' T090_Valor_Juros, T090_Data_Vencimento, CURDATE() AS Hoje FROM T090 WHERE T090_T005_Id = ?',
            array($pedido)
        );
        if ($parcelas === false) {
            return self::FALHA;
        }
        foreach ($parcelas as $t) {
            $venc = TitulosDaNota::vencimento((string) $t['Hoje'], (int) $t['T090_Prazos_Dias'], $porData ? (string) $t['T090_Data_Vencimento'] : null, $pulaFimDeSemana);
            $ok = $banco->executar(
                'INSERT INTO T118 (T118_T007_Id, T118_D027_Id, T118_Numero_Parcela, T118_Prazos_Dias, T118_Data_Vencimento, T118_Valor_Parcela,'
                . ' T118_Numero_Cheque, T118_Banco_Cheque, T118_Agencia_Cheque, T118_Conta_Corrente_Cheque, T118_Nome_Cheque, T118_Data_Cheque,'
                . ' T118_Cidade_Cheque, T118_Taxa_Juros, T118_Valor_Juros) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                array($nota, (string) max(0, (int) $t['T090_D027_Id']), (string) (int) $t['T090_Numero_Parcela'], (string) $venc['prazo'], $venc['data'],
                    self::n((float) $t['T090_Valor_Parcela']), (string) ($t['T090_Numero_Cheque'] ?? ''), (string) ($t['T090_Banco_Cheque'] ?? ''),
                    (string) ($t['T090_Agencia_Cheque'] ?? ''), (string) ($t['T090_Conta_Corrente_Cheque'] ?? ''), (string) ($t['T090_Nome_Cheque'] ?? ''),
                    preg_match('/^\d{4}-\d{2}-\d{2}/', (string) ($t['T090_Data_Cheque'] ?? '')) === 1 ? substr((string) $t['T090_Data_Cheque'], 0, 10) : null,
                    (string) ($t['T090_Cidade_Cheque'] ?? ''), self::n((float) ($t['T090_Taxa_Juros'] ?? 0)), self::n((float) ($t['T090_Valor_Juros'] ?? 0)))
            );
            if ($ok === false) {
                return self::FALHA;
            }
        }
        return null;
    }

    /**
     * O histórico de estoque do item (T001), uma linha por locação separada (T238), e a conferência de
     * que nota, separação e histórico batem (VEN012.php:5475-5775).
     */
    private static function historicoDoItem(Conexao $banco, array $p, array $item, string $nota, string $linha, string $numero, string $operacao): ?string
    {
        $separacao = $banco->consultar(
            'SELECT T238_T066_Id, T066_D004_Id, SUM(T238_Quantidade_Separacao) AS Quantidade, D049_D024_Id'
            . ' FROM T238 LEFT JOIN T066 ON T066_Id = T238_T066_Id LEFT JOIN T006 ON T006_Id = T238_T006_Id'
            . ' LEFT JOIN D009 ON D009_Id = T006_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id'
            . ' WHERE T238_T005_Id = ? AND T238_T006_Id = ? GROUP BY T238_T006_Id, T238_T066_Id',
            array((string) $p['T005_Id'], (string) $item['T006_Id'])
        );
        if ($separacao === false) {
            return self::FALHA;
        }
        $qtd = (float) $item['T006_Quantidade'];
        $preco = (float) $item['T006_Valor_Preco_Unitario'];
        $st = $qtd > 0 ? (float) $item['T006_Valor_ICMS_Substituicao_Retencao'] / $qtd : 0.0;
        $texto = ((int) $p['T005_Flag_ACP'] === 4 ? 'CF-' : 'NF-') . $numero;
        foreach ($separacao as $s) {
            $ok = $banco->executar(
                'INSERT INTO T001 (T001_D024_Id_Cliente, T001_D024_Id, T001_T008_Id, T001_T007_Id, T001_D009_Id, T001_C004_Id, T001_D006_Id,'
                . ' T001_T066_Id, T001_Codigo_Produto, T001_Data_Lancamento, T001_Descricao_Operacao, T001_Quantidade, T001_Flag_Operacao,'
                . ' T001_Valor_Preco_Unitario, T001_Observacao, T001_Valor_Custo_Unitario, T001_Quantidade_Saldo, T001_Flag_MMF,'
                . ' T001_Flag_Atualiza_Custo, T001_D004_Id, T001_Valor_ST_Unitario, T001_Valor_ICMS, T001_Aliquota_ICMS, T001_Valor_IPI,'
                . ' T001_Aliquota_IPI, T001_Valor_ST, T001_Percentual_ST, T001_Aliquota_PIS, T001_Valor_PIS, T001_Aliquota_COFINS,'
                . ' T001_Valor_COFINS, T001_Valor_Frete, T001_Valor_Seguro, T001_Valor_Despesas_Acessorias, T001_Valor_Desconto_Unitario,'
                . ' T001_Valor_ICMS_Diferenca_Aliquotas, T001_Numero_Controle)'
                . " SELECT ?, ?, ?, ?, T006_D009_Id, T006_C004_Id, T006_D006_Id, ?, T006_Codigo_Produto, CURDATE(), ?, ?, ?, T006_Valor_Preco_Unitario,"
                . " '', T006_Valor_Custo_Unitario, 0, ?, ?, ?, ?, ?, T006_Aliquota_ICMS, ?, T006_Aliquota_IPI, ?, ?, T006_Aliquota_PIS, ?,"
                . ' T006_Aliquota_COFINS, ?, T006_Valor_Frete_Unitario, 0, T006_Valor_Despesas_Acessorias_Unitario, T006_Valor_Desconto_Unitario, 0, \'\''
                . ' FROM T006 WHERE T006_Id = ?',
                array((string) $p['T005_D024_Id'], (string) max(0, (int) ($s['D049_D024_Id'] ?? 0)), $linha, $nota, (string) max(0, (int) $s['T238_T066_Id']),
                    $texto, self::n((float) $s['Quantidade'], 6), $operacao, (string) ($p['D006_Flag_MMF'] ?? ''), (string) ($p['D006_Flag_Atualiza_Custo'] ?? ''),
                    (string) max(0, (int) ($s['T066_D004_Id'] ?? 0)), self::n($st, 6),
                    self::n($qtd > 0 ? (float) $item['T006_Valor_ICMS'] / $qtd : 0, 6), self::n($qtd > 0 ? (float) $item['T006_Valor_IPI'] / $qtd : 0, 6),
                    self::n($st, 6), self::n($preco > 0 ? $st / $preco * 100 : 0, 6), self::n($qtd > 0 ? (float) $item['T006_Valor_PIS'] / $qtd : 0, 6),
                    self::n($qtd > 0 ? (float) $item['T006_Valor_COFINS'] / $qtd : 0, 6), (string) $item['T006_Id'])
            );
            if ($ok === false) {
                return 'Erro ao gravar o histórico de estoque do produto ' . $item['T006_Codigo_Produto'] . '.';
            }
        }
        if ($operacao === 'S') {
            $conferencia = $banco->consultar(
                "SELECT T008_Quantidade, (SELECT IFNULL(SUM(T238_Quantidade_Separacao), 0) FROM T238 WHERE T238_T006_Id = T008_T006_Id) AS Separado,"
                . " (SELECT IFNULL(SUM(T001_Quantidade), 0) FROM T001 WHERE T001_T008_Id = T008_Id AND T001_D009_Id = T008_D009_Id AND T001_Flag_Operacao = 'S') AS Historico"
                . ' FROM T008 WHERE T008_Id = ?',
                array($linha)
            );
            if ($conferencia === false || !isset($conferencia[0])) {
                return self::FALHA;
            }
            $c = $conferencia[0];
            $r = static fn (mixed $v): string => number_format((float) $v, 6, '.', '');
            if ($r($qtd) !== $r($c['T008_Quantidade']) || $r($qtd) !== $r($c['Separado']) || $r($qtd) !== $r($c['Historico'])) {
                return 'Não foi possível gerar a NF do item ' . $item['T006_Codigo_Produto'] . ': quantidade do pedido (' . $r($qtd) . '), NF ('
                    . $r($c['T008_Quantidade']) . '), separação (' . $r($c['Separado']) . ') e histórico (' . $r($c['Historico']) . ') não conferem.';
            }
        }
        return null;
    }

    /**
     * O ST pago na compra que esta venda consome (CAD002::populaT290, CAD002.php:11629, que o gatilho do
     * T008 chamava): os lotes da T289 com saldo, do mais antigo, até a quantidade do item.
     */
    private static function stDeCompra(Conexao $banco, array $item, string $linha): ?string
    {
        $lotes = $banco->consultar(
            'SELECT T289_Id, T289_Quantidade_Saldo, T289_Flag_Operacao, T289_Valor_Base_ICMS_Substituicao_Unitario,'
            . ' T289_Valor_ICMS_Substituicao_Unitario, T289_Base_ICMS_Substituto_Unitario, T289_Valor_ICMS_Substituto_Unitario'
            . ' FROM T289 WHERE T289_D009_Id = ? AND T289_Quantidade_Saldo > 0 AND T289_Data_Lancamento <= CURDATE() ORDER BY T289_Data_Lancamento, T289_Id',
            array((string) $item['T006_D009_Id'])
        );
        if ($lotes === false) {
            return self::FALHA;
        }
        $falta = (float) $item['T006_Quantidade'];
        foreach ($lotes as $l) {
            if ($falta <= 0) {
                break;
            }
            $usa = min($falta, (float) $l['T289_Quantidade_Saldo']);
            $falta -= $usa;
            $passos = array(
                array('INSERT INTO T290 (T290_D009_Id, T290_T008_Id, T290_Quantidade, T290_T289_Id, T290_Flag_Operacao, T290_Data_Lancamento,'
                    . ' T290_Valor_Base_ICMS_Substituicao, T290_Valor_ICMS_Substituicao, T290_Base_ICMS_Substituto, T290_Valor_ICMS_Substituto)'
                    . " VALUES (?, ?, ?, ?, 'S', CURDATE(), ?, ?, ?, ?)",
                    array((string) $item['T006_D009_Id'], $linha, self::n($usa, 6), (string) $l['T289_Id'],
                        self::n((float) $l['T289_Valor_Base_ICMS_Substituicao_Unitario'] * $usa, 6), self::n((float) $l['T289_Valor_ICMS_Substituicao_Unitario'] * $usa, 6),
                        self::n((float) $l['T289_Base_ICMS_Substituto_Unitario'] * $usa, 6), self::n((float) $l['T289_Valor_ICMS_Substituto_Unitario'] * $usa, 6))),
                array('UPDATE T289 SET T289_Quantidade_Saldo = ? WHERE T289_Id = ?', array(self::n((float) $l['T289_Quantidade_Saldo'] - $usa, 6), (string) $l['T289_Id'])),
            );
            foreach ($passos as [$sql, $valores]) {
                if ($banco->executar($sql, $valores) === false) {
                    return self::FALHA;
                }
            }
        }
        return null;
    }

    /**
     * Depois dos totais (gerarNFTotalizar e gatilho do T007): frete calculado pela tabela da
     * transportadora, informações adicionais de cada item e a observação da nota com o texto das
     * CFOP, trocando [CAMPO] e [FORMULA], e a trava da nota.
     */
    private static function depoisDeTotalizar(Conexao $banco, string $nota): ?string
    {
        $frete = $banco->consultar(
            'SELECT T007_Valor_Total AS total, T007_Total_Peso AS peso, T007_Total_Cubagem AS cubagem, D022_Taxa_Frete, D022_Valor_Frete_Peso,'
            . ' D022_Valor_Frete_Minimo, D022_Valor_Taxa_Pedagio, D022_Valor_Fracao_Pedagio, D022_Valor_Frete_Cubagem, D022_Taxa_ICMS_Dentro_Estado,'
            . ' D022_Taxa_ICMS_Fora_Estado, D022_Taxa_GRIS FROM T007 LEFT JOIN D022 ON D022_Id = T007_D022_Id WHERE T007_Id = ?',
            array($nota)
        );
        if ($frete === false || !isset($frete[0])) {
            return self::FALHA;
        }
        if ($banco->executar('UPDATE T007 SET T007_Valor_Frete_Calculado = ? WHERE T007_Id = ?', array(self::n(Frete::calcular($frete[0])), $nota)) === false) {
            return self::FALHA;
        }

        $itens = $banco->consultar(
            'SELECT T008.*, D005.*, D006_Observacao_Produto, T290_Valor_Base_ICMS_Substituicao AS T008_BC_ICMS_ST_Compra,'
            . ' T290_Valor_ICMS_Substituicao AS T008_Valor_ICMS_ST_Compra'
            . ' FROM T008 LEFT JOIN D005 ON D005_Id = T008_D005_Id LEFT JOIN D006 ON D006_Id = T008_D006_Id LEFT JOIN T290 ON T290_T008_Id = T008_Id'
            . ' WHERE T008_T007_Id = ? GROUP BY T008_Id',
            array($nota)
        );
        if ($itens === false) {
            return self::FALHA;
        }
        // O código que o cliente usa para o produto (T008_Codigo_Substituto) vai na frente do texto adicional.
        foreach ($itens as $i) {
            $modelo = trim((string) ($i['D006_Observacao_Produto'] ?? ''));
            $codigo = trim((string) ($i['T008_Codigo_Substituto'] ?? ''));
            if ($modelo === '' && $codigo === '') {
                continue;
            }
            $texto = CodigoDoCliente::textoDaNota($codigo, $modelo === '' ? '' : ObservacaoDaNota::trocar($modelo . ';', $i));
            if ($banco->executar('UPDATE T008 SET T008_Informacoes_Adicionais = ? WHERE T008_Id = ?', array($texto, (string) $i['T008_Id'])) === false) {
                return self::FALHA;
            }
        }

        $cabecalho = $banco->consultar(
            'SELECT T007.*, D006.*, D024.*, D018.*, D024A.*,'
            . ' (SELECT SUM(T008_Valor_ICMS_Oculto) - SUM(T008_Valor_ICMS) FROM T008 WHERE T008_T007_Id = T007_Id) AS T007_Valor_Total_Diferimento,'
            . ' (SELECT SUM(T290_Valor_Base_ICMS_Substituicao) FROM T290 LEFT JOIN T008 ON T008_Id = T290_T008_Id WHERE T008_T007_Id = T007_Id) AS T007_BC_ICMS_ST_Compra,'
            . ' (SELECT SUM(T290_Valor_ICMS_Substituicao) FROM T290 LEFT JOIN T008 ON T008_Id = T290_T008_Id WHERE T008_T007_Id = T007_Id) AS T007_Valor_ICMS_ST_Compra'
            . ' FROM T007 LEFT JOIN D006 ON D006_Id = T007_D006_Id LEFT JOIN D024 ON D024_Id = T007_D024_Id'
            . ' LEFT JOIN D018 ON D018_Id = D024_D018_Id LEFT JOIN D024A ON D024A_D024_Id = D024_Id WHERE T007_Id = ?',
            array($nota)
        );
        $cfops = $banco->consultar('SELECT DISTINCT D006_Observacao FROM T008 LEFT JOIN D006 ON D006_Id = T008_D006_Id WHERE T008_T007_Id = ?', array($nota));
        if ($cabecalho === false || $cfops === false || !isset($cabecalho[0])) {
            return self::FALHA;
        }
        $observacao = (string) ($cabecalho[0]['T007_Observacao_Nota_Fiscal_1'] ?? '');
        foreach ($cfops as $c) {
            if (trim((string) ($c['D006_Observacao'] ?? '')) !== '') {
                $observacao .= $c['D006_Observacao'] . ';';
            }
        }
        $observacao = ObservacaoDaNota::trocar($observacao, $cabecalho[0]);
        if ($banco->executar("UPDATE T007 SET T007_Observacao_Nota_Fiscal_1 = ?, T007_Flag_Travar_Nota = 'S' WHERE T007_Id = ?", array($observacao, $nota)) === false) {
            return self::FALHA;
        }
        return null;
    }

    /** O cabeçalho do pedido com o que a nota copia (VEN012.php:3790-4045). */
    private static function cabecalho(Conexao $banco, string $pedido): array|string
    {
        $linhas = $banco->consultar(
            'SELECT T005.*, T005A_Flag_Ratear_Frete_Custo, T005A_Flag_Conversao_Unidade, T005A_D148_Id_Redespacho, T005A_Flag_Usar_Total_Reforma,'
            . ' C004_Regime_Apuracao_IBS_CBS, D006_Flag_Entrada_Saida,'
            . ' D006_Flag_Venda_Maquina, D006_Flag_Gera_Contas, D006_Flag_Devolucao, D006_Flag_Venda_Compra_Outros, D006_Flag_Estado, D006_Flag_Estoque,'
            . ' D006_Flag_MMF, D006_Flag_Atualiza_Custo, D006_D014_Id, D014_D032_Id, C007_Primeiro_Nome, D013_Nome_Contato, D036_Tipo_Transporte,'
            . ' D024_Nome_Empresa, D024_Percentual_Desconto_Tabela, D024_Flag_Pessoa_Fisica_Juridica, D024_Cnpj, D024_Cpf, D024_D062_Id,'
            . ' D024_Flag_Enviar_Banco_Protestar, ufCliente.D018_Id AS D024_D018_Id, ufCliente.D018_UF AS D024_D018_UF,'
            . ' C004_Cnpj, C004_Banco_Dados, C004_Observacao_Fiscal, C004_Flag_Tipo_Preenchimento_Reforma_Tributaria, C004_D018_Id,'
            . ' D148_Nome, D148_Rua, D148_Numero, D148_Complemento, D148_Bairro, D148_Cep, D148_D018_Id, cidadeEntrega.D020_Nome_Cidade AS entregaCidade,'
            . ' ufEntrega.D018_UF AS entregaUf,'
            . ' (SELECT D027_Cnpj_Intermediador_Transacao FROM T090 LEFT JOIN D027 ON D027_Id = T090_D027_Id WHERE T090_T005_Id = T005_Id'
            . "   AND IFNULL(D027_Cnpj_Intermediador_Transacao, '') != '' LIMIT 1) AS D027_Cnpj_Intermediador_Transacao"
            . ' FROM T005 LEFT JOIN T005A ON T005A_T005_Id = T005_Id LEFT JOIN D006 ON D006_Id = T005_D006_Id LEFT JOIN D014 ON D014_Id = D006_D014_Id'
            . ' LEFT JOIN C007 ON C007_Id = T005_C007_Id_Vendedor_Interno LEFT JOIN D013 ON D013_Id = T005_D013_Id'
            . ' LEFT JOIN D024 ON D024_Id = IF(T005_D024_Id_Nfe > 0, T005_D024_Id_Nfe, T005_D024_Id) LEFT JOIN D018 AS ufCliente ON ufCliente.D018_Id = D024_D018_Id'
            . ' LEFT JOIN C004 ON C004_Id = T005_C004_Id LEFT JOIN D022 ON D022_Id = T005_D022_Id'
            . ' LEFT JOIN D036 ON D036_Id = IF(T005_D036_Id > 0, T005_D036_Id, D022_D036_Id)'
            . ' LEFT JOIN D148 ON D148_Id = T005_D148_Id_Entrega LEFT JOIN D020 AS cidadeEntrega ON cidadeEntrega.D020_Id = D148_D020_Id'
            . ' LEFT JOIN D018 AS ufEntrega ON ufEntrega.D018_Id = D148_D018_Id'
            . ' WHERE T005_Id = ?',
            array($pedido)
        );
        if ($linhas === false) {
            return self::FALHA;
        }
        return $linhas[0] ?? self::SEM_PEDIDO;
    }

    /** T007_Flag_Classificacao (VEN012.php:4048-4070): 1 venda, 2 devolução de venda, 3 importação, 4 transferência, 5 grupo. */
    public static function classificacao(array $p): int
    {
        $es = (string) ($p['D006_Flag_Entrada_Saida'] ?? '');
        $contas = (string) ($p['D006_Flag_Gera_Contas'] ?? '');
        $devolucao = (string) ($p['D006_Flag_Devolucao'] ?? '') === 'S';
        $maquina = (string) ($p['D006_Flag_Venda_Maquina'] ?? '') === 'S';
        $vco = (string) ($p['D006_Flag_Venda_Compra_Outros'] ?? '');
        $nome = (string) ($p['D024_Nome_Empresa'] ?? '');
        $grupo = str_starts_with($nome, 'D.M.R.') || str_starts_with($nome, 'ENGEPECAS');
        $classe = 0;
        if ($es === 'S' && !$maquina && $contas === 'R' && !$devolucao && !$grupo) {
            $classe = 1;
        }
        if ($es === 'S' && $contas === 'R' && !$devolucao && $vco === 'T') {
            $classe = 4;
        }
        if ($es === 'S' && !$maquina && $contas === 'R' && !$devolucao && $grupo) {
            $classe = 5;
        }
        if ($es === 'E' && !$devolucao && $vco === 'O' && (string) ($p['D006_Flag_Estado'] ?? '') === 'I') {
            $classe = 3;
        }
        if ($es === 'E' && !$maquina && $devolucao && $vco === 'C') {
            $classe = 2;
        }
        return $classe;
    }

    /**
     * T007_Flag_Destino_Operacao (VEN012.php:4072-4110): 1 dentro do estado, 2 fora, 3 exterior; pelo
     * endereço de entrega quando a CFOP do cabeçalho é de outro destino.
     */
    public static function destinoOperacao(array $p): string
    {
        $destino = static function (string $empresa, string $uf, string $sigla): string {
            if ($empresa === $uf) {
                return '1';
            }
            return $sigla !== 'EX' ? '2' : '3';
        };
        $empresa = (string) ($p['C004_D018_Id'] ?? '');
        $resultado = $destino($empresa, (string) ($p['D024_D018_Id'] ?? ''), (string) ($p['D024_D018_UF'] ?? ''));
        $daCfop = match ((string) ($p['D006_Flag_Estado'] ?? '')) {
            'D' => '1',
            'F' => '2',
            'E' => '3',
            default => $resultado,
        };
        if ((int) ($p['D148_D018_Id'] ?? 0) > 0 && $daCfop !== $resultado) {
            $resultado = $destino($empresa, (string) $p['D148_D018_Id'], (string) ($p['entregaUf'] ?? ''));
        }
        return $resultado;
    }

    /** O INSERT da T007 copiado do pedido no próprio banco (os ? vêm na ordem de gravar()). */
    private static function insercaoDoCabecalho(): string
    {
        $colunas = array(
            'T007_T005_Id' => 'T005_Id', 'T007_T134_Id' => 'T005_T134_Id', 'T007_D024_Id' => 'T005_D024_Id', 'T007_D022_Id' => 'T005_D022_Id',
            'T007_D021_Id' => 'T005_D021_Id', 'T007_D006_Id' => 'T005_D006_Id', 'T007_C004_Id' => 'T005_C004_Id', 'T007_D027_Id' => 'T005_D027_Id',
            'T007_D027_Id_Entrada' => 'T005_D027_Id_Entrada', 'T007_Origem_UF' => 'T005_Origem_UF', 'T007_Origem_Ano_Mes' => 'T005_Origem_Ano_Mes',
            'T007_Origem_Cnpj' => 'T005_Origem_Cnpj', 'T007_Origem_Modelo' => 'T005_Origem_Modelo', 'T007_Origem_Serie' => 'T005_Origem_Serie',
            'T007_Origem_Chave_Acesso' => 'T005_Origem_Chave_Acesso', 'T007_Flag_Almoxarifado' => "'S'", 'T007_Flag_Cancelada' => "'N'",
            'T007_Flag_ACP' => 'T005_Flag_ACP', 'T007_Numero_Controle' => "''", 'T007_Flag_SCAN' => '?', 'T007_Numero_Nota_Fiscal' => '?', 'T007_Ambiente_NFe' => 'C004_Ambiente_NFe',
            'T007_Serie' => '?', 'T007_Numero_Nota_Devolvida' => 'T005_Numero_NF_Devolucao', 'T007_Data_Emissao' => 'CURDATE()',
            'T007_Hora_Emissao' => 'CURTIME()', 'T007_Fuso_Horario_Emissao' => '?',
            'T007_Data_Saida' => "IF(IFNULL(T005_Data_Saida, '0000-00-00') = '0000-00-00', CURDATE(), T005_Data_Saida)",
            'T007_Fuso_Horario_Saida' => '?', 'T007_Numero_Total_Parcelas' => '?', 'T007_Codigo_CFOP' => 'D006_Codigo_CFOP',
            'T007_Descricao_CFOP' => 'D006_Descricao', 'T007_Aliquota_ICMS' => 'T005_Aliquota_ICMS', 'T007_Nome_Transportadora' => 'D022_Nome_Empresa',
            'T007_Tipo_Transporte' => 'D036_Tipo_Transporte', 'T007_Observacao_1' => 'T005_Observacao_1', 'T007_Flag_Frete' => 'T005_Flag_Frete',
            'T007_Flag_IPI' => "''", 'T007_Valor_Mao_Obra' => 'T005_Valor_Mao_Obra', 'T007_Observacao_Nota_Fiscal_2' => "''", 'T007_Valor_Frete' => '?',
            'T007_Valor_Frete_Calculado' => 'T005_Valor_Frete_Calculado', 'T007_Prazo_Parcelas' => 'T005_Prazos_Pagamentos',
            'T007_Valor_Despesas_Acessorias' => 'T005_Valor_Despesas_Acessorias', 'T007_Valor_Desconto' => 'T005_Valor_Desconto_Manual',
            'T007_Observacao_Nota_Fiscal_1' => '?', 'T007_Codigo_Cliente' => 'T005_Codigo_Cliente', 'T007_Codigo_Natureza' => 'T005_Codigo_Natureza',
            'T007_Codigo_Representante' => 'T005_Codigo_Representante', 'T007_Codigo_Transportadora' => 'T005_Codigo_Transportadora',
            'T007_Numero_Pedido_Venda' => 'T005_Numero_Pedido_Venda', 'T007_C007_Id' => 'T005_C007_Id',
            'T007_C007_Id_Vendedor_Interno' => 'T005_C007_Id_Vendedor_Interno', 'T007_C007_Id_Vendedor_Externo' => 'T005_C007_Id_Vendedor_Externo',
            'T007_C007_Id_Devolucao' => 'T005_C007_Id_Devolucao', 'T007_Percentual_Reducao_ICMS' => 'T005_Percentual_Reducao_ICMS',
            'T007_Percentual_Reducao_IPI' => 'T005_Percentual_Reducao_IPI', 'T007_Aliquota_IPI' => 'T005_Aliquota_IPI',
            'T007_Cliente_Razao' => 'D024_Nome_Empresa', 'T007_Cliente_CNPJ_CPF' => '?', 'T007_Cliente_Inscricao_Suframa' => 'D024_Numero_Suframa',
            'T007_Cliente_Inscricao_Estadual' => 'D024_Inscricao_Estadual', 'T007_Cliente_Endereco' => 'D024_Endereco',
            'T007_Cliente_Endereco_Numero' => 'D024_Numero', 'T007_Cliente_Complemento' => 'D024_Complemento', 'T007_Cliente_Bairro' => 'D024_Bairro',
            'T007_Cliente_CEP' => 'D024_Cep', 'T007_Cliente_Cidade' => 'cidadeCliente.D020_Nome_Cidade',
            'T007_Cliente_Codigo_Cidade_IBGE' => 'cidadeCliente.D020_Codigo_IBGE',
            'T007_Cliente_Telefone' => "CONCAT(IFNULL(D024_DDD_Telefone_1, ''), IFNULL(D024_Telefone_1, ''))", 'T007_Cliente_Estado' => 'ufCliente.D018_UF',
            'T007_Cliente_Codigo_Estado_IBGE' => 'ufCliente.D018_Codigo_IBGE', 'T007_Cliente_Pais' => 'paisCliente.D030_Nome_Pais',
            'T007_Cliente_Codigo_Pais' => 'paisCliente.D030_Codigo_Pais',
            'T007_Hora_Saida' => "IF(IFNULL(T005_Hora_Saida, '00:00:00') = '00:00:00', CURTIME(), T005_Hora_Saida)",
            'T007_Transportadora_CNPJ' => 'D022_Cnpj', 'T007_Transportadora_Inscricao_Estadual' => 'D022_Inscricao_Estadual',
            'T007_Transportadora_Endereco' => 'D022_Endereco', 'T007_Transportadora_Cidade' => 'cidadeTransportadora.D020_Nome_Cidade',
            'T007_Transportadora_Estado' => 'ufTransportadora.D018_UF', 'T007_Transportadora_Placa_Veiculo' => 'T005_Transportadora_Placa_Veiculo',
            'T007_Estado_Veiculo' => 'T005_Estado_Veiculo', 'T007_Quantidade_Volumes' => 'T005_Quantidade_Volumes', 'T007_Especie' => 'T005_Especie',
            'T007_Marca' => 'T005_Marca', 'T007_Numero_Caixas' => 'T005_Numero_Caixas', 'T007_Peso_Bruto' => 'T005_Peso_Bruto',
            'T007_Peso_Liquido' => 'T005_Peso_Liquido', 'T007_Mao_Obra_1' => 'T005_Mao_Obra_1', 'T007_Mao_Obra_2' => 'T005_Mao_Obra_2',
            'T007_Mao_Obra_3' => 'T005_Mao_Obra_3', 'T007_Mao_Obra_4' => 'T005_Mao_Obra_4', 'T007_Inscricao_Municipal' => 'C004_Inscricao_Municipal',
            'T007_Aliquota_ISS' => 'T005_Aliquota_ISS', 'T007_Empresa_Usuaria_Nome' => 'C004_Nome_Empresa',
            'T007_Empresa_Usuaria_Endereco' => 'C004_Logradouro', 'T007_Empresa_Usuaria_Numero' => 'C004_Numero',
            'T007_Empresa_Usuaria_Bairro' => 'C004_Bairro', 'T007_Empresa_Usuaria_Cep' => 'C004_Cep',
            'T007_Empresa_Usuaria_Cidade' => 'cidadeEmpresa.D020_Nome_Cidade', 'T007_Empresa_Usuaria_Estado' => 'ufEmpresa.D018_Estado',
            'T007_Empresa_Usuaria_Uf' => 'ufEmpresa.D018_UF', 'T007_Empresa_Usuaria_Codigo_Cidade_IBGE' => 'cidadeEmpresa.D020_Codigo_IBGE',
            'T007_Empresa_Usuaria_Codigo_Estado_IBGE' => 'ufEmpresa.D018_Codigo_IBGE', 'T007_Empresa_Usuaria_Pais' => "'BR'",
            'T007_Empresa_Usuaria_Telefone' => "CONCAT(IFNULL(C004_DDD_Telefone, ''), IFNULL(C004_Telefone, ''))",
            'T007_Empresa_Usuaria_Fax' => 'C004_Fax', 'T007_Empresa_Usuaria_Cnpj' => 'C004_Cnpj',
            'T007_Empresa_Usuaria_Inscricao_Estadual' => 'C004_Inscricao_Estadual', 'T007_Empresa_Usuaria_CNAE_Fiscal' => 'C004_CNAE_Fiscal',
            'T007_Flag_Impresso' => "IF(T005_Flag_ACP = 6, 'S', 'N')", 'T007_Percentual_Desconto' => 'T005_Percentual_Desconto',
            'T007_Valor_Percentual_Desconto' => 'T005_Valor_Percentual_Desconto', 'T007_Valor_Total_Base_ICMS' => 'T005_Valor_Total_Base_ICMS',
            'T007_Valor_Total_ICMS' => 'T005_Valor_Total_ICMS', 'T007_Valor_Total_Base_IPI' => 'T005_Valor_Total_Base_IPI',
            'T007_Valor_Total_IPI' => 'T005_Valor_Total_IPI', 'T007_Valor_ISS' => 'T005_Valor_ISS', 'T007_Valor_Total_Custo' => 'T005_Valor_Total_Custo',
            'T007_Valor_Total_Produtos' => 'T005_Valor_Total_Produtos', 'T007_Valor_Total' => 'T005_Valor_Total', 'T007_IPV' => 'T005_IPV',
            'T007_IPV_Cliente' => 'T005_IPV_Cliente', 'T007_Flag_Entrada_Saida' => 'D006_Flag_Entrada_Saida',
            'T007_Flag_Venda_Compra_Outros' => 'D006_Flag_Venda_Compra_Outros', 'T007_Flag_Expedicao' => 'T005_Flag_Expedicao',
            'T007_Valor_Entrada' => 'T005_Valor_Entrada', 'T007_Numero_Parcelas' => 'T005_Numero_Parcelas',
            'T007_Numero_Dias_Entrada' => 'T005_Numero_Dias_Entrada', 'T007_Numero_Dias' => 'T005_Numero_Dias',
            'T007_Flag_Revenda_Consumidor' => 'T005_Flag_Revenda_Consumidor', 'T007_Flag_Classificacao' => '?',
            'T007_ST_ICMS_Interno' => 'T005_ST_ICMS_Interno', 'T007_ICMS_Inter_Estadual' => 'T005_ICMS_Inter_Estadual', 'T007_ST_VA' => 'T005_ST_VA',
            'T007_Casas_Decimais_Quantidade' => '?', 'T007_Casas_Decimais_Preco' => 'T005_Casas_Decimais_Preco',
            'T007_Empresa_Usuaria_CRT' => 'C004_Codigo_Regime_Tributario', 'T007_Versao_NFe' => 'C004_Versao_NFe',
            'T007_D148_Id_Entrega' => 'T005_D148_Id_Entrega', 'T007_D148_Id_Cobranca' => 'T005_D148_Id_Cobranca',
            'T007_Flag_Destino_Produto' => 'T005_Flag_Destino_Produto', 'T007_Cliente_Area' => 'T005_Cliente_Area',
            'T007_Valor_Total_Trib_Transparencia' => 'T005_Valor_Total_Trib_Transparencia', 'T007_Flag_Trib_Transparencia' => '?',
            'T007_Pgto_Parcelas' => 'T005_Pgto_Parcelas', 'T007_Pgto_Primeiro_Vcto_Tipo' => 'T005_Pgto_Primeiro_Vcto_Tipo',
            'T007_Pgto_Primeiro_Vcto_Valor' => 'T005_Pgto_Primeiro_Vcto_Valor', 'T007_Pgto_Dias_Vcto_Tipo' => 'T005_Pgto_Dias_Vcto_Tipo',
            'T007_Pgto_Dias_Vcto_Valor' => 'T005_Pgto_Dias_Vcto_Valor', 'T007_Pgto_Portador' => 'T005_Pgto_Portador',
            'T007_Pgto_Data' => 'CURRENT_TIMESTAMP()', 'T007_Pgto_C007_Id' => '?',
            'T007_Valor_Total_ICMS_Oculto' => 'T005_Valor_Total_ICMS_Oculto', 'T007_Valor_Total_Base_ICMS_Oculto' => 'T005_Valor_Total_Base_ICMS_Oculto',
            'T007_Flag_Totalizar_Peso' => 'T005_Flag_Totalizar_Peso', 'T007_Flag_Destino_Operacao' => '?',
            // A comissão o legado zerava logo depois (gatilho do T008: calcularComissaoTotal devolve zero).
            'T007_Percentual_Comissao' => '0', 'T007_Percentual_Comissao_Manual' => 'T005_Percentual_Comissao_Manual', 'T007_Valor_Total_Comissao' => '0',
            'T007_Percentual_Comissao_Externo' => '0', 'T007_Valor_Total_Comissao_Externo' => '0', 'T007_Percentual_Comissao_Usuario' => '0',
            'T007_Valor_Total_Comissao_Usuario' => '0', 'T007_Percentual_Comissao_Representante' => '0', 'T007_Valor_Comissao_Representante' => '0',
            'T007_C004_Id_Estoque' => 'T005_C004_Id_Estoque', 'T007_Flag_Frete_Primeira_Parcela' => 'T005_Flag_Frete_Primeira_Parcela',
            'T007_Flag_ST_Primeira_Parcela' => 'T005_Flag_ST_Primeira_Parcela', 'T007_Flag_IPI_Primeira_Parcela' => 'T005_Flag_IPI_Primeira_Parcela',
            'T007_Pgto_Primeiro_Vcto_Valor_Data' => 'T005_Pgto_Primeiro_Vcto_Valor_Data', 'T007_TTD' => 'D024_TTD',
            'T007_Despacho_Concessorio' => 'D024_Despacho_Concessorio', 'T007_Flag_Indicador_Presenca' => '?',
            'T007_Flag_Intermediador_Transacao' => '?',
        );
        return 'INSERT INTO T007 (' . implode(', ', array_keys($colunas)) . ') SELECT ' . implode(', ', $colunas)
            . ' FROM T005 LEFT JOIN D006 ON D006_Id = T005_D006_Id'
            . ' LEFT JOIN D024 ON D024_Id = IF(T005_D024_Id_Nfe > 0, T005_D024_Id_Nfe, T005_D024_Id)'
            . ' LEFT JOIN C004 ON C004_Id = T005_C004_Id'
            . ' LEFT JOIN D020 AS cidadeEmpresa ON cidadeEmpresa.D020_Id = C004_D020_Id LEFT JOIN D018 AS ufEmpresa ON ufEmpresa.D018_Id = C004_D018_Id'
            . ' LEFT JOIN D020 AS cidadeCliente ON cidadeCliente.D020_Id = D024_D020_Id LEFT JOIN D018 AS ufCliente ON ufCliente.D018_Id = D024_D018_Id'
            . ' LEFT JOIN D030 AS paisCliente ON paisCliente.D030_Id = D024_D030_Id'
            . ' LEFT JOIN D022 ON D022_Id = T005_D022_Id LEFT JOIN D036 ON D036_Id = IF(T005_D036_Id > 0, T005_D036_Id, D022_D036_Id)'
            . ' LEFT JOIN D020 AS cidadeTransportadora ON cidadeTransportadora.D020_Id = D022_D020_Id'
            . ' LEFT JOIN D018 AS ufTransportadora ON ufTransportadora.D018_Id = D022_D018_Id'
            . ' WHERE T005_Id = ?';
    }

    /**
     * O cBenef do item (VEN001::retornaAliquotas, VEN001.php:10759-10765): D006_Codigo_Beneficio_Fiscal = 'S'
     * manda usar o código do cliente; sem ele, vale o código fixo da operação (D006_Valor_Codigo_Beneficio_Fiscal).
     */
    public static function beneficioFiscal(array $item): string
    {
        $codigo = (string) ($item['D006_Codigo_Beneficio_Fiscal'] ?? '') === 'S' ? trim((string) ($item['D024_Codigo_Beneficio_Fiscal'] ?? '')) : '';
        return $codigo !== '' ? $codigo : trim((string) ($item['D006_Valor_Codigo_Beneficio_Fiscal'] ?? ''));
    }

    /** O INSERT da T008 copiado do item do pedido (VEN012.php:5060-5330). ? = nota, operação, ICMS, classificação, ST interno, FCP, benefício, obs. do cliente, item. */
    private static function insercaoDoItem(): string
    {
        $colunas = array(
            'T008_T007_Id' => '?', 'T008_D003_Id' => 'D001_D003_Id', 'T008_D037_Id' => 'T006_D037_Id', 'T008_T006_Id' => 'T006_Id',
            'T008_T008_Id' => 'T006_T008_Id', 'T008_T014_Id' => 'T006_T014_Id', 'T008_D009_Id' => 'T006_D009_Id', 'T008_D005_Id' => 'T006_D005_Id',
            'T008_D006_Id' => 'T006_D006_Id', 'T008_D040_Id' => 'T006_D040_Id', 'T008_C004_Id' => 'T006_C004_Id', 'T008_Quantidade' => 'T006_Quantidade',
            'T008_Unidade' => 'IFNULL(unidadeConversao.D037_Unidade, D037.D037_Unidade)',
            'T008_Valor_Preco_Sem_Desconto_Unitario' => 'ROUND(T006_Valor_Preco_Sem_Desconto_Unitario, IFNULL(T005_Casas_Decimais_Preco, 2))',
            'T008_Codigo_CFOP' => 'D006_Codigo_CFOP', 'T008_Flag_Entrada_Saida' => '?', 'T008_Data_Emissao' => 'CURDATE()', 'T008_Nome_Transportadora' => "''",
            'T008_Aliquota_IPI' => 'T006_Aliquota_IPI', 'T008_Flag_Nacional_Importado' => 'D049_Flag_Nacional_Importado', 'T008_Aliquota_ICMS' => '?',
            'T008_Percentual_Reducao_ICMS' => 'T006_Percentual_Reducao_ICMS', 'T008_Valor_Base_ICMS' => 'T006_Valor_Base_ICMS',
            // Os valores derivados do ICMS vêm do item do pedido (já totalizado): a T008_Gravar_Totalizacao_4 só
            // recalcula com D006_Flag_Devolucao = 'N', e na base ela costuma estar NULL (o legado recalculava pelo
            // gatilho PHP da T008). Sem isso o XML saía com vICMSOp/vBC do CST 51 zerados.
            'T008_Valor_Base_ICMS_Sem_Reducao' => 'T006_Valor_Base_ICMS_Sem_Reducao',
            'T008_Valor_Base_ICMS_Impresso' => "IF(SUBSTRING(T006_Flag_Situacao_Tributaria, 2, 2) IN ('51', '90', '10'), T006_Valor_Base_ICMS_Sem_Reducao, T006_Valor_Base_ICMS)",
            'T008_Valor_Base_ICMS_Substituicao' => 'T006_Valor_Base_ICMS_Substituicao',
            'T008_Valor_ICMS_Substituicao_Retencao' => 'T006_Valor_ICMS_Substituicao_Retencao',
            'T008_Valor_Base_Partilha_ICMS' => 'T006_Valor_Base_Partilha_ICMS',
            'T008_Valor_Partilha_ICMS_Destino' => 'T006_Valor_Partilha_ICMS_Destino',
            'T008_Valor_Partilha_ICMS_Origem' => 'T006_Valor_Partilha_ICMS_Origem',
            'T008_Valor_Base_IPI' => 'T006_Valor_Base_IPI', 'T008_Valor_ICMS' => 'T006_Valor_ICMS', 'T008_Valor_IPI' => 'T006_Valor_IPI',
            'T008_Valor_Custo_Unitario' => 'T006_Valor_Custo_Unitario', 'T008_Valor_Custo_Compra_Unitario' => 'D009_Valor_Custo_Compra',
            'T008_Numero_Nota_Fiscal' => "''", 'T008_Codigo_Produto' => 'T006_Codigo_Produto',
            'T008_Codigo_Barras' => "IF(IFNULL(D049_Codigo_Barras, '') != '', D049_Codigo_Barras, D001_Codigo_Barras)",
            'T008_Codigo_Substituto' => 'T006_Codigo_Substituto', 'T008_Codigo_Cliente' => "''", 'T008_Codigo_Fornecedor' => 'T006_Codigo_Fornecedor',
            'T008_Classificacao_Fiscal' => 'T006_Classificacao_Fiscal', 'T008_Codigo_Natureza' => "''", 'T008_Codigo_Produto_Nota' => "''",
            'T008_Valor_Total_Custo' => 'D009_Custo_Unitario(D009_Id) * T006_Quantidade', 'T008_Valor_Total_Preco' => 'T006_Valor_Total_Preco',
            'T008_Flag_Preco_Especial' => 'T006_Flag_Preco_Especial', 'T008_Flag_Situacao_Tributaria' => 'T006_Flag_Situacao_Tributaria',
            'T008_Peso_Unitario' => 'T006_Peso_Unitario', 'T008_Peso_Bruto' => 'T006_Peso_Bruto', 'T008_Flag_Classificacao' => '?',
            'T008_Flag_Classificacao_Fiscal' => "''", 'T008_Flag_ST' => 'T006_Flag_ST', 'T008_ST_VA' => 'T006_ST_VA',
            'T008_Situacao_Tributaria_PIS' => 'T006_Situacao_Tributaria_PIS', 'T008_Valor_Base_PIS' => 'T006_Valor_Base_PIS',
            'T008_Aliquota_PIS' => 'T006_Aliquota_PIS', 'T008_Flag_Isento_PIS' => 'T006_Flag_Isento_PIS', 'T008_Valor_PIS' => 'T006_Valor_PIS',
            'T008_Situacao_Tributaria_COFINS' => 'T006_Situacao_Tributaria_COFINS', 'T008_Valor_Base_COFINS' => 'T006_Valor_Base_COFINS',
            'T008_Aliquota_COFINS' => 'T006_Aliquota_COFINS', 'T008_Flag_Isento_COFINS' => 'T006_Flag_Isento_COFINS', 'T008_Valor_COFINS' => 'T006_Valor_COFINS',
            'T008_ST_ICMS_Interno' => '?', 'T008_ICMS_Inter_Estadual' => 'T006_ICMS_Inter_Estadual', 'T008_D059_Id' => 'T006_D059_Id',
            'T008_Situacao_Tributaria_IPI' => 'T006_Situacao_Tributaria_IPI', 'T008_Numero_Pedido_Compra' => 'T006_Numero_Pedido_Compra',
            'T008_Item_Pedido_Compra' => 'T006_Item_Pedido_Compra', 'T008_Percentual_Base_Operacao_Propria' => 'T006_Percentual_Base_Operacao_Propria',
            'T008_Aliquota_ICMS_Credito' => 'T006_Aliquota_ICMS_Credito', 'T008_Valor_ICMS_Credito' => 'T006_Valor_ICMS_Credito',
            'T008_Valor_ICMS_Substituicao_Destino' => 'T006_Valor_ICMS_Substituicao_Destino',
            'T008_Valor_Base_ICMS_Substituicao_Destino' => 'T006_Valor_Base_ICMS_Substituicao_Destino',
            'T008_Valor_ICMS_Substituicao_Retido' => 'T006_Valor_ICMS_Substituicao_Retido',
            'T008_Valor_Base_ICMS_Substituicao_Retido' => 'T006_Valor_Base_ICMS_Substituicao_Retido',
            'T008_Percentual_Reducao_ICMS_ST' => 'T006_Percentual_Reducao_ICMS_ST', 'T008_Modalidade_ICMS' => 'T006_Modalidade_ICMS',
            'T008_Modalidade_ICMS_Substituicao' => 'T006_Modalidade_ICMS_Substituicao', 'T008_UF_ICMS_Substituicao_Devido' => 'T006_UF_ICMS_Substituicao_Devido',
            'T008_Valor_Preco_Original' => 'T006_Valor_Preco_Original', 'T008_Percentual_Desconto' => 'T006_Percentual_Desconto',
            // Comissão zero e transparência pela D149, como o gatilho do T008 (configuracoes/T008.php, insertAfter).
            'T008_Percentual_Comissao' => '0', 'T008_Valor_Comissao' => '0', 'T008_Flag_Destino_Produto' => 'T006_Flag_Destino_Produto',
            'T008_Percentual_Trib_Transparencia' => 'IFNULL(transparencia.D149_Percentual_Trib_Transparencia, 0)',
            'T008_Valor_Trib_Transparencia' => 'T006_Valor_Trib_Transparencia', 'T008_D006_Id_Info' => 'T006_D006_Id_Info',
            'T008_D005_Id_Info' => 'T006_D005_Id_Info', 'T008_Valor_ICMS_Oculto' => 'T006_Valor_ICMS_Oculto',
            'T008_Valor_Base_ICMS_Oculto' => 'T006_Valor_Base_ICMS_Oculto', 'T008_Aliquota_ICMS_Oculto' => 'T006_Aliquota_ICMS_Oculto',
            'T008_Percentual_Reducao_ICMS_Oculto' => 'T006_Percentual_Reducao_ICMS_Oculto', 'T008_Informacoes_Adicionais' => 'D006_Observacao_Produto',
            'T008_Valor_ICMS_Desonerado' => 'T006_Valor_ICMS_Desonerado', 'T008_Motivo_Desoneracao_ICMS' => 'T006_Motivo_Desoneracao_ICMS',
            'T008_Flag_Isento_IRPJ' => 'T006_Flag_Isento_IRPJ', 'T008_Aliquota_IRPJ' => 'T006_Aliquota_IRPJ', 'T008_Valor_Base_IRPJ' => 'T006_Valor_Base_IRPJ',
            'T008_Valor_IRPJ' => 'T006_Valor_IRPJ', 'T008_Flag_Isento_CSLL' => 'T006_Flag_Isento_CSLL', 'T008_Aliquota_CSLL' => 'T006_Aliquota_CSLL',
            'T008_Valor_Base_CSLL' => 'T006_Valor_Base_CSLL', 'T008_Valor_CSLL' => 'T006_Valor_CSLL', 'T008_Valor_Preco_Unitario' => 'T006_Valor_Preco_Unitario',
            'T008_Codigo_CEST' => 'D149.D149_Codigo_CEST', 'T008_Percentual_FCP' => '?',
            'T008_Percentual_Partilha_ICMS_Destino' => 'D006_Percentual_Partilha_ICMS_Destino',
            'T008_Percentual_Partilha_ICMS_Origem' => 'D006_Percentual_Partilha_ICMS_Origem', 'T008_Codigo_Enq_Legal_IPI' => 'D006_Codigo_Enq_Legal_IPI',
            'T008_Percentual_Trib_Federal' => 'T006_Percentual_Trib_Federal', 'T008_Percentual_Trib_Estadual' => 'T006_Percentual_Trib_Estadual',
            'T008_Percentual_Trib_Municipal' => 'T006_Percentual_Trib_Municipal', 'T008_Codigo_Beneficio_Fiscal' => '?',
            'T008_Indicador_Escala' => 'D149.D149_Indicador_Escala',
            'T008_Codigo_Barras_Tributavel' => "IF(IFNULL(D001_Codigo_Barras_Tributavel, '') != '', D001_Codigo_Barras_Tributavel,"
                . " IF(IFNULL(D049_Codigo_Barras, '') != '', D049_Codigo_Barras, D001_Codigo_Barras))",
            'T008_D037_Id_Tributavel' => "IF(D006_Flag_Unidade_Tributavel = 'N' OR IFNULL(D005_D037_Id_Tributavel, 0) <= 0,"
                . ' IF(IFNULL(D184_D037_Id, 0) > 0, D184_D037_Id, D001_D037_Id), D005_D037_Id_Tributavel)',
            'T008_Preco_Pauta_ST' => 'T006_Preco_Pauta_ST', 'T008_IPV' => 'T006_IPV', 'T008_Valor_Total_Preco_Sem_Desconto' => 'T006_Valor_Total_Preco',
            'T008_Descricao_Produto' => "CONCAT(T006_Descricao_Produto, IF(? = 'S' AND IFNULL(T006_Observacao, '') != '', CONCAT(' - ', T006_Observacao), ''))",
        );
        return 'INSERT INTO T008 (' . implode(', ', array_keys($colunas)) . ') SELECT ' . implode(', ', $colunas)
            . ' FROM T006 LEFT JOIN T005 ON T005_Id = T006_T005_Id LEFT JOIN D037 ON D037.D037_Id = T006_D037_Id'
            . ' LEFT JOIN D009 ON D009_Id = T006_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id'
            . ' LEFT JOIN D006 ON D006_Id = T006_D006_Id LEFT JOIN D005 ON D005_Id = T006_D005_Id'
            . ' LEFT JOIN D149 ON D149.D149_D005_Id = D005_Id AND D149.D149_C004_Id = T005_C004_Id'
            . ' LEFT JOIN D149 AS transparencia ON transparencia.D149_D005_Id = D001_D005_Id AND transparencia.D149_C004_Id = D009_C004_Id'
            . ' LEFT JOIN T006A ON T006A_T006_Id = T006_Id LEFT JOIN D184 ON D184_Id = T006A_D184_Id'
            . ' LEFT JOIN D037 AS unidadeConversao ON unidadeConversao.D037_Id = D184_D037_Id'
            . ' WHERE T006_Id = ? LIMIT 1';
    }

    /** O INSERT da T008A (VEN012.php:5335-5420): ? = linha, [reforma], benefícios, item. */
    private static function insercaoDoItemExtra(bool $reforma): string
    {
        $colunas = array(
            'T008A_T008_Id' => '?', 'T008A_Percentual_Reducao_PIS' => 'T006A_Percentual_Reducao_PIS',
            'T008A_Percentual_Reducao_COFINS' => 'T006A_Percentual_Reducao_COFINS', 'T008A_Percentual_Reducao_Base_DIFAL' => 'T006A_Percentual_Reducao_Base_DIFAL',
            'T008A_Trib_Interna_UF_Dest_Reducao_Base' => 'T006A_Trib_Interna_UF_Dest_Reducao_Base', 'T008A_Quantidade_Comercial' => 'T006A_Quantidade_Comercial',
            'T008A_Preco_Unitario_Comercial' => 'T006A_Preco_Unitario_Comercial', 'T008A_D184_Id' => 'T006A_D184_Id',
            'T008A_Ficha_Conteudo_Importacao' => 'D009A_Ficha_Conteudo_Importacao', 'T008A_D006_Id_Info' => 'T006A_D006_Id_Info',
            'T008A_Percentual_Desconto_CFOP' => 'T006A_Percentual_Desconto_CFOP',
        );
        if ($reforma) {
            foreach (self::CHAVES_REFORMA as $chave) {
                $colunas['T008A_' . $chave] = '?';
            }
        }
        $colunas['T008A_Codigo_Beneficio_Credito_Presumido'] = '?';
        $colunas['T008A_Percentual_Beneficio_Credito_Presumido'] = '?';
        $colunas['T008A_Codigo_Beneficio_Reducao_Base_ICMS'] = '?';
        return 'INSERT INTO T008A (' . implode(', ', array_keys($colunas)) . ') SELECT ' . implode(', ', $colunas)
            . ' FROM T006 LEFT JOIN T006A ON T006A_T006_Id = T006_Id LEFT JOIN D009A ON D009A_D009_Id = T006_D009_Id WHERE T006_Id = ? LIMIT 1';
    }

    /** O CBS/IBS do item que vai à T008A (empresa com C004_Flag_Tipo_Preenchimento_Reforma_Tributaria = 1). */
    private const CHAVES_REFORMA = array(
        'Situacao_Tributaria_CBS_IBS', 'Classificacao_Tributaria_CBS_IBS', 'Aliquota_CBS', 'Aliquota_IBS_UF', 'Aliquota_IBS_Municipal',
        'Percentual_Reducao_CBS', 'Percentual_Reducao_IBS_UF', 'Percentual_Reducao_IBS_Municipal', 'Percentual_Diferimento_CBS',
        'Percentual_Diferimento_IBS_UF', 'Percentual_Diferimento_IBS_Municipal', 'Situacao_Tributaria_CBS_IBS_Regular',
        'Classificacao_Tributaria_CBS_IBS_Regular', 'Aliquota_CBS_Regular', 'Aliquota_IBS_UF_Regular', 'Aliquota_IBS_Municipal_Regular',
        'Percentual_Reducao_CBS_Regular', 'Percentual_Reducao_IBS_UF_Regular', 'Percentual_Reducao_IBS_Municipal_Regular',
        // Simples Nacional, NT 2026.005 (VEN012.php:5359): NULL continua NULL.
        'Codigo_Atividade_SN', 'Aliquota_IBS_SN', 'Aliquota_CBS_SN',
    );

    /** @return list<string|null> */
    private static function reforma(array $imp): array
    {
        $valores = array();
        foreach (self::CHAVES_REFORMA as $chave) {
            $valor = $imp[$chave] ?? null;
            if (str_ends_with($chave, '_SN')) {
                $valores[] = $valor === null ? null : (str_starts_with($chave, 'Codigo') ? (string) $valor : self::n((float) $valor, 4));
                continue;
            }
            $valores[] = str_contains($chave, 'Tributaria') ? (string) ($valor ?? '') : self::n((float) $valor, 4);
        }
        return $valores;
    }

    /** @return array{ok: false, motivo: string} */
    private static function nao(string $motivo): array
    {
        return array('ok' => false, 'motivo' => $motivo);
    }

    private static function n(float $valor, int $casas = 2): string
    {
        return number_format($valor, $casas, '.', '');
    }
}
