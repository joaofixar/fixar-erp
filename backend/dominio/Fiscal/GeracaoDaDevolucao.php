<?php

namespace Fx\Dominio\Fiscal;

use Fx\Framework\Banco\Conexao;

/**
 * A NF-e de devolução a partir da quantidade devolvida marcada nos itens (ADR 0071), numa transação só.
 * Origem emitida: VEN003::gerarNotaTransporte (VEN003.php:14431). Origem recebida:
 * VEN003::gerarDevolucaoNotaRecebida (VEN003.php:17822). A nota nasce aberta, como no Hardness:
 * estoque e títulos só mexem na finalização (VEN003::finalizarNf), que continua lá.
 *
 * Diferença combinada na ADR: T008_Codigo_CFOP e T008_Flag_Entrada_Saida saem da CFOP de devolução do
 * item. O Hardness gravava os da CFOP de origem, mas o XML dele lia a CFOP pelo T008_D006_Id
 * (nfe4.class.php:1725); o XmlDaNota lê a coluna.
 */
final class GeracaoDaDevolucao
{
    public const FALHA = 'Não foi possível gerar a nota de devolução. Nada foi gravado.';
    public const SEM_QUANTIDADE = 'Preencha a quantidade dos produtos que serão devolvidos.';
    public const SEM_CFOP = 'Existem CFOP que não possuem uma CFOP para devolução vinculada, verifique o cadastro ou selecione uma CFOP.';
    public const SEM_CHAVE = 'Não foi possível identificar a chave de acesso e o número do item da NF-e de origem para gerar a devolução. Verifique a nota fiscal de origem.';
    public const PRESENCAS = array(
        '0' => '0 - Não se aplica (complementar ou de ajuste)', '1' => '1 - Operação presencial',
        '2' => '2 - Operação não presencial, pela Internet', '3' => '3 - Operação não presencial, Teleatendimento',
        '4' => '4 - NFC-e em operação com entrega a domicílio', '5' => '5 - Operação presencial, fora do estabelecimento',
        '9' => '9 - Operação não presencial, outros',
    );

    /** As chaves da C031 que gerar() lê. */
    public const CONFIGURACAO = array('atualizarAliquotasDevolucao', 'totalizarPesoNFeDevolucao', 'inserirNumeroNFeAoGerarNFeDevolucao', 'exibirNoDanfeValorTribTransp');

    /** Valores do item emitido na proporção devolvida (VEN003.php:15230-15300). */
    private const PROPORCIONAIS_EMITIDA = array(
        'Valor_Total_Custo', 'Valor_Total_Preco_Sem_Desconto', 'Valor_Total_Preco', 'Valor_Total_Desconto', 'Valor_Total_Custo_Final',
        'Valor_Base_ICMS_Impresso', 'Valor_Base_ICMS', 'Valor_Base_ICMS_Sem_Reducao', 'Valor_Base_ICMS_Diferido', 'Valor_ICMS', 'Valor_Agregado',
        'Valor_Base_ICMS_Substituicao', 'Percentual_Reducao_ICMS_ST', 'Valor_ICMS_Substituicao', 'Valor_ICMS_Substituicao_Retencao',
        'Valor_Base_IPI', 'Valor_IPI', 'Valor_Base_PIS', 'Valor_PIS', 'Valor_Base_COFINS', 'Valor_COFINS',
        'Valor_Base_Imposto_Importacao_Unitario', 'Valor_Total_Base_Imposto_Importacao', 'Valor_Imposto_Importacao_Unitario',
        'Valor_Total_Imposto_Importacao', 'Valor_Total_Despesas_Aduaneira', 'Valor_Total_IOF', 'Valor_Trib_Transparencia',
        'Valor_Base_ICMS_Desonerado', 'Valor_ICMS_Desonerado', 'Valor_Base_ICMS_Substituicao_Retido', 'Valor_ICMS_Substituicao_Retido',
    );

    /** Também proporcionais, mas zerados quando a UF da empresa não tem FCP (VEN003.php:14530). */
    private const FCP_EMITIDA = array('Valor_Base_FCP_ST', 'Valor_Base_FCP', 'Valor_Base_FCP_Ret', 'Valor_FCP_ST', 'Valor_FCP', 'Valor_FCP_Retido');

    /** Copiados sem mudar do item emitido (o INSERT de VEN003.php:15470-15790). */
    private const COPIADOS_EMITIDA = array(
        'D037_Id', 'T006_Id', 'D009_Id', 'D005_Id', 'D040_Id', 'C004_Id', 'D003_Id', 'Unidade', 'Nome_Transportadora',
        'Flag_Nacional_Importado', 'Descricao_Produto', 'Codigo_Substituto', 'Valor_Custo_Unitario', 'Valor_Preco_Sem_Desconto_Unitario',
        'Valor_Preco_Unitario', 'Valor_Desconto_Unitario', 'Valor_Custo_Final_Unitario', 'Codigo_Produto', 'Codigo_Produto_Pendencia',
        'Codigo_Cliente', 'Codigo_Fornecedor', 'Codigo_Fornecedor_Pendencia', 'Classificacao_Fiscal', 'Percentual_Reducao_ICMS', 'Aliquota_ICMS',
        'Aliquota_ICMS_ST', 'Percentual_Reducao_IPI', 'Aliquota_IPI', 'IPV', 'Codigo_Produto_Nota', 'Flag_Preco_Especial', 'Flag_Classificacao',
        'Peso_Unitario', 'Peso_Total', 'Flag_Classificacao_Fiscal', 'Aliquota_PIS', 'Aliquota_COFINS', 'Numero_Documento_Importacao',
        'Data_Registro_Documento_Importacao', 'Local_Desembaraco', 'UF_Desembaraco', 'Data_Desembaraco', 'Codigo_Exportador', 'Numero_Adicao',
        'Numero_Sequencia_Adicao', 'Codigo_Fabricante', 'Valor_Desconto_Item_Adicao', 'Flag_Transporte_DI', 'Flag_Tipo_Intermedio_DI',
        'CNPJ_Importador', 'UF_Importador', 'Codigo_CEST', 'Codigo_Barras', 'Codigo_Barras_Tributavel', 'Numero_Pedido_Compra',
        // O Hardness pedia o destino no formulário; aqui o item leva o da venda, como o cabeçalho.
        'Item_Pedido_Compra', 'Codigo_Enq_Legal_IPI', 'Motivo_Desoneracao_ICMS', 'Flag_Destino_Produto',
    );

    /** O CBS/IBS do item de origem vai igual, sem proporção, como no Hardness (VEN003.php:15760-15815). */
    private const REFORMA = array(
        'Situacao_Tributaria_CBS_IBS', 'Classificacao_Tributaria_CBS_IBS', 'Aliquota_CBS', 'Percentual_Reducao_CBS', 'Aliquota_CBS_Efetiva',
        'Valor_CBS', 'Percentual_Diferimento_CBS', 'Valor_Diferimento_CBS', 'Aliquota_IBS_Municipal', 'Percentual_Reducao_IBS_Municipal',
        'Aliquota_IBS_Municipal_Efetiva', 'Valor_IBS_Municipal', 'Percentual_Diferimento_IBS_Municipal', 'Valor_Diferimento_IBS_Municipal',
        'Aliquota_IBS_UF', 'Percentual_Reducao_IBS_UF', 'Aliquota_IBS_UF_Efetiva', 'Valor_IBS_UF', 'Percentual_Diferimento_IBS_UF',
        'Valor_Diferimento_IBS_UF', 'Valor_Base_CBS_IBS', 'Valor_Total_Reforma', 'Valor_IBS', 'Situacao_Tributaria_CBS_IBS_Regular',
        'Classificacao_Tributaria_CBS_IBS_Regular', 'Aliquota_CBS_Regular', 'Percentual_Reducao_CBS_Regular', 'Aliquota_CBS_Efetiva_Regular',
        'Valor_CBS_Regular', 'Aliquota_IBS_Municipal_Regular', 'Percentual_Reducao_IBS_Municipal_Regular', 'Aliquota_IBS_Municipal_Efetiva_Regular',
        'Valor_IBS_Municipal_Regular', 'Aliquota_IBS_UF_Regular', 'Percentual_Reducao_IBS_UF_Regular', 'Aliquota_IBS_UF_Efetiva_Regular',
        'Valor_IBS_UF_Regular',
    );

    /**
     * @param list<string> $notas as notas de origem (T007_Id, ou T013_Id na recebida), da empresa, com item marcado para devolver
     * @param array{cliente?: string, cfop?: string, presenca: string, ipiDevolucao?: bool, locacao?: string} $opcoes
     *     cliente e cfop vazios = o da nota e a CFOP de devolução vinculada a cada item; locacao é o D004_Local
     * @param array<string, string> $c031 as chaves de CONFIGURACAO
     * @return array{ok: true, nota: string, numero: string}|array{ok: false, motivo: string} numero '' = sai na finalização
     */
    public static function gerar(Conexao $banco, bool $recebida, array $notas, int $empresa, array $opcoes, array $c031): array
    {
        if ($notas === array()) {
            return self::nao(self::SEM_QUANTIDADE);
        }
        if (($c031['atualizarAliquotasDevolucao'] ?? '') !== 'N' || ($c031['totalizarPesoNFeDevolucao'] ?? '') === 'S') {
            return self::nao('A configuração recalcula as alíquotas ou o peso na devolução, o que o sistema novo ainda não faz. Gere a nota pelo sistema antigo.');
        }
        if (!isset(self::PRESENCAS[$opcoes['presenca']])) {
            return self::nao('Escolha o indicador de presença.');
        }
        if (!$banco->iniciar()) {
            return self::nao(self::FALHA);
        }
        $r = self::gravar($banco, $recebida, $notas, $empresa, $opcoes, $c031);
        if (is_string($r) || !$banco->confirmar()) {
            $banco->desfazer();
            return self::nao(is_string($r) ? $r : self::FALHA);
        }
        return array('ok' => true) + $r;
    }

    /** @return array{nota: string, numero: string}|string a nota, ou o motivo (quem chama desfaz) */
    private static function gravar(Conexao $banco, bool $recebida, array $notas, int $empresa, array $opcoes, array $c031): array|string
    {
        // A empresa travada põe as gerações em fila: o número não repete e o segundo clique já acha a quantidade zerada.
        if ($banco->consultar('SELECT C004_Id FROM C004 WHERE C004_Id = ? FOR UPDATE', array((string) $empresa)) === false) {
            return self::FALHA;
        }
        $itens = self::itens($banco, $recebida, $notas, $empresa);
        if ($itens === false || $itens === array()) {
            return $itens === false ? self::FALHA : self::SEM_QUANTIDADE;
        }
        $escolhida = (string) ($opcoes['cfop'] ?? '');
        $primeiro = $itens[0];
        foreach ($itens as &$i) {
            if ((float) $i['Quantidade'] <= 0 || (float) $i['Devolver'] > (float) $i['Quantidade']) {
                return 'A quantidade a devolver do código ' . $i['Codigo'] . ' é maior que a quantidade da nota de origem.';
            }
            $chave = (string) preg_replace('/\D/', '', (string) $i['Chave']);
            // ACP não é documento eletrônico: não há chave para referenciar (VEN003.php:15316).
            $semChave = !$recebida && (int) $i['Acp'] === 3;
            if (!$semChave && (strlen($chave) !== 44 || (int) $i['Sequencia'] <= 0)) {
                return self::SEM_CHAVE;
            }
            $i['Chave'] = $semChave ? '' : $chave;
            $i['Sequencia'] = $semChave ? '0' : (string) $i['Sequencia'];
            if (!$recebida && in_array((int) $i['Acp'], array(4, 8), true)) {
                return 'A nota de origem é um cupom fiscal ou NFC-e. Gere a devolução pelo sistema antigo.';
            }
            // Na emitida, a vinculada ao item vale mais que a escolhida (VEN003.php:15372).
            $vinculada = (int) $i['Vinculada'] > 0 ? (string) $i['Vinculada'] : '';
            $i['Cfop'] = $escolhida === '' || (!$recebida && $vinculada !== '') ? $vinculada : $escolhida;
            if ($i['Cfop'] === '') {
                return 'A CFOP ' . $i['CodigoCfop'] . ' não possui uma CFOP para devolução. ' . self::SEM_CFOP;
            }
        }
        unset($i);

        $cabecalho = $escolhida !== '' ? $escolhida : (string) $primeiro['Vinculada'];
        $cfop = $banco->consultar('SELECT * FROM D006 WHERE D006_Id = ?', array($cabecalho));
        if ($cfop === false) {
            return self::FALHA;
        }
        $cfop = $cfop[0] ?? null;
        if ($cfop === null || (string) ($cfop['D006_Flag_Inativo'] ?? '') === 'S') {
            return 'CFOP de devolução não encontrada ou inativa.';
        }
        if (!in_array((string) $cfop['D006_Flag_Venda_Compra_Outros'], array('DV', 'DC'), true)) {
            return 'A CFOP ' . $cfop['D006_Codigo_CFOP'] . ' não é do tipo devolução, e o Hardness recalcula os impostos nesse caso. Gere a nota pelo sistema antigo.';
        }
        if ($recebida && $escolhida !== '' && (string) $cfop['D006_Flag_Entrada_Saida'] !== 'S') {
            return 'A devolução de nota recebida pede uma CFOP de saída.';
        }
        // Na emitida a CFOP DC escolhida não troca pela vinculada (VEN003.php:15372: só a DV).
        if (!$recebida && $escolhida !== '' && (string) $cfop['D006_Flag_Venda_Compra_Outros'] !== 'DV') {
            foreach ($itens as $n => $i) {
                $itens[$n]['Cfop'] = $escolhida;
            }
        }

        $cliente = (string) ($opcoes['cliente'] ?? '') !== '' ? (string) $opcoes['cliente'] : (string) $primeiro['Cliente'];
        $partes = self::partes($banco, $empresa, $cliente);
        if (is_string($partes)) {
            return $partes;
        }
        $recusa = self::destinatario($partes, $cfop);
        if ($recusa !== null) {
            return $recusa;
        }
        $locacoes = $recebida ? self::locacoes($banco, trim((string) ($opcoes['locacao'] ?? '')), $empresa, $itens) : array();
        if (is_string($locacoes)) {
            return $locacoes;
        }

        // A recebida nasce sem número, que sai na finalização, salvo a configuração (VEN003.php:18013).
        $numeracao = array('numero' => '', 'serie' => '1');
        if (!$recebida || ($c031['inserirNumeroNFeAoGerarNFeDevolucao'] ?? '') === 'S') {
            $numeracao = NumeracaoDaNota::proxima($banco, $empresa, 6, false);
            if (is_string($numeracao)) {
                return $numeracao;
            }
            $trava = NumeracaoDaNota::conferirEmpresa($banco, $empresa, $numeracao['serie'], (string) $partes['C004_Cnpj'], (string) $partes['C004_Banco_Dados']);
            if ($trava !== null) {
                return $trava;
            }
        }

        $numeros = array();
        foreach ($itens as $i) {
            $numeros[(string) $i['Nota']] = array((string) $i['Numero'], date('d/m/Y', (int) strtotime((string) $i['Emissao'])));
        }
        $intermediador = in_array($opcoes['presenca'], array('2', '3', '4', '9'), true) ? '0' : '';
        $fuso = date('P');
        $comuns = array(
            // No PHP: as três colunas têm collations diferentes, e um CASE no banco recusa.
            'T007_Cliente_CNPJ_CPF' => (string) match ((string) $partes['D024_Flag_Pessoa_Fisica_Juridica']) {
                'J' => $partes['D024_Cnpj'],
                'I' => $partes['C004_Cnpj'],
                default => $partes['D024_Cpf'],
            },
            'T007_Numero_Nota_Fiscal' => $numeracao['numero'], 'T007_Serie' => $numeracao['serie'], 'T007_Fuso_Horario_Emissao' => $fuso,
            'T007_Fuso_Horario_Saida' => $fuso, 'T007_Flag_Destino_Operacao' => GeracaoDaNota::destinoOperacao(array(
                'C004_D018_Id' => $partes['empresaUf'], 'D024_D018_Id' => $partes['D018_Id'], 'D024_D018_UF' => $partes['D018_UF'])),
            'T007_Nota_Fiscal_Devolucao' => implode('', array_map(static fn (array $n): string => $n[0] . ';', $numeros)),
            'T007_Nota_Fiscal_Devolucao_Data' => implode('', array_map(static fn (array $n): string => $n[1] . ';', $numeros)),
            'T007_Flag_Indicador_Presenca' => $opcoes['presenca'], 'T007_Flag_Intermediador_Transacao' => $intermediador,
            'T007_Flag_Trib_Transparencia' => ($c031['exibirNoDanfeValorTribTransp'] ?? '') === 'S' ? 'S' : 'N',
        );
        $nota = self::copiar($banco, 'T007', self::cabecalho($recebida), $comuns, ' FROM ' . ($recebida ? 'T013' : 'T007') . ' AS o'
            . ' JOIN D024 ON D024_Id = ? JOIN D006 ON D006_Id = ? JOIN C004 ON C004_Id = ? LEFT JOIN C020 ON C020_C004_Id = C004_Id'
            . ' LEFT JOIN D020 AS cidadeCliente ON cidadeCliente.D020_Id = D024_D020_Id LEFT JOIN D018 AS ufCliente ON ufCliente.D018_Id = cidadeCliente.D020_D018_Id'
            . ' LEFT JOIN D030 ON D030_Id = D024_D030_Id LEFT JOIN D020 AS cidadeEmpresa ON cidadeEmpresa.D020_Id = C004_D020_Id'
            . ' LEFT JOIN D018 AS ufEmpresa ON ufEmpresa.D018_Id = cidadeEmpresa.D020_D018_Id WHERE o.' . ($recebida ? 'T013_Id' : 'T007_Id') . ' = ?',
            array($cliente, $cabecalho, (string) $empresa, (string) $primeiro['Nota']));
        if ($nota === false || $nota === '0'
            || $banco->executar("INSERT INTO T007A (T007A_T007_Id, T007A_Flag_Calcular_Reforma_Tributaria_Nota_Devolucao) VALUES (?, 'N')", array($nota)) === false) {
            return self::FALHA;
        }

        $desconto = 0.0;
        $linhasNovas = array();
        foreach ($itens as $i) {
            $imp = self::impostos($banco, $empresa, $cliente, (string) $i['Produto'], $cabecalho);
            if (is_string($imp)) {
                return 'Produto ' . $i['Codigo'] . ': ' . $imp;
            }
            // Os dados fiscais (CST, PIS, COFINS) de onde o Hardness tirava: na recebida, a CFOP do cabeçalho;
            // na emitida, a de devolução quando se escolheu uma, senão a CFOP da própria venda.
            $fiscal = $recebida ? $cabecalho : ($escolhida !== '' ? (string) $i['Cfop'] : (string) $i['Original']);
            $comuns = array(
                'T008_T007_Id' => $nota, 'T008_Situacao_Tributaria_IPI' => $imp['ipi'], 'T008_Codigo_Beneficio_Fiscal' => $imp['beneficio'],
                'T008_Indicador_Escala' => $imp['escala'],
            );
            if ($recebida) {
                $comuns['T008_Modalidade_ICMS'] = $imp['modalidade'];
                $comuns['T008_Modalidade_ICMS_Substituicao'] = $imp['modalidadeSt'];
            }
            $linha = self::copiar($banco, 'T008', $recebida ? self::itemRecebido(!empty($opcoes['ipiDevolucao'])) : self::itemEmitido($partes['fcp']), $comuns,
                ' FROM ' . ($recebida ? 'T014' : 'T008') . ' AS o LEFT JOIN D009 ON D009_Id = o.' . ($recebida ? 'T014' : 'T008') . '_D009_Id'
                . ' LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id LEFT JOIN D037 ON D037_Id = D001_D037_Id'
                . ' JOIN D006 AS devolucao ON devolucao.D006_Id = ? JOIN D006 AS fiscal ON fiscal.D006_Id = ? LEFT JOIN D059 ON D059_Id = fiscal.D006_D059_Id'
                . ' WHERE o.' . ($recebida ? 'T014_Id' : 'T008_Id') . ' = ?',
                array((string) $i['Cfop'], $fiscal, (string) $i['Id']));
            if ($linha === false || $linha === '0') {
                return 'Erro ao gravar o produto ' . $i['Codigo'] . ' na nota.';
            }
            $extra = $recebida
                ? $banco->executar('INSERT INTO T008A (T008A_T008_Id, T008A_Chave_Acesso_DFe_Referenciado, T008A_Item_DFe_Referenciado) VALUES (?, ?, ?)',
                    array($linha, $i['Chave'], $i['Sequencia']))
                : self::copiar($banco, 'T008A', self::iguais('T008A_', self::REFORMA),
                    array('T008A_T008_Id' => $linha, 'T008A_Chave_Acesso_DFe_Referenciado' => $i['Chave'], 'T008A_Item_DFe_Referenciado' => $i['Sequencia']),
                    ' FROM T008 LEFT JOIN T008A AS o ON o.T008A_T008_Id = T008_Id WHERE T008_Id = ? LIMIT 1', array((string) $i['Id']));
            if ($extra === false) {
                return 'Erro ao gravar o produto ' . $i['Codigo'] . ' na nota.';
            }
            if ($locacoes !== array() && $banco->executar('UPDATE T008 SET T008_D004_Id = ?, T008_T066_Id = ? WHERE T008_Id = ?',
                array(...$locacoes[(string) $i['Produto']], ...array($linha))) === false) {
                return self::FALHA;
            }
            if ($banco->executar(ItensDaNota::ROTINA . 'T008_Gravar_Totalizacao_4(?)', array($linha)) === false) {
                return self::FALHA;
            }
            $linhasNovas[] = $linha;
            $desconto += (float) $i['Desconto'] * (float) $i['Devolver'] / (float) $i['Quantidade'];
        }

        // O desconto entra depois dos itens, e quem o rateia é a rotina do item, sobre o total de produtos da nota
        // (VEN003.php:15251 e 18301). O Hardness não a chamava de novo, e o item ia ao XML sem o desconto.
        $total = array(ItensDaNota::ROTINA . 'T007_Gravar_Totalizacao_4(?)', array($nota));
        $rateio = $desconto > 0 ? array($total, ...array_map(static fn (string $l): array => array(ItensDaNota::ROTINA . 'T008_Gravar_Totalizacao_4(?)', array($l)), $linhasNovas)) : array();
        $marcas = implode(', ', array_fill(0, count($itens), '?'));
        $passos = array(
            array('UPDATE T007 SET T007_Valor_Desconto = ? WHERE T007_Id = ?', array(number_format($desconto, 2, '.', ''), $nota)),
            ...$rateio,
            $total,
            array('UPDATE T008 SET T008_T006_Id = NULL WHERE T008_T007_Id = ?', array($nota)),
            array('UPDATE T007 SET T007_T005_Id = NULL WHERE T007_Id = ?', array($nota)),
            array("UPDATE T007A SET T007A_Flag_Escritura_Sped_Contribuicoes = IF(EXISTS(SELECT 1 FROM T008 LEFT JOIN D006 ON D006_Id = T008_D006_Id"
                . " WHERE T008_T007_Id = ? AND D006_Flag_Escritura_Sped_Contribuicoes = 'S'), 'S', 'N') WHERE T007A_T007_Id = ?", array($nota, $nota)),
            $recebida
                ? array('UPDATE T014 SET T014_Quantidade_Devolucao = 0 WHERE T014_Id IN (' . $marcas . ')', array_column($itens, 'Id'))
                : array('UPDATE T008 SET T008_Quantidade_Devolucao = 0 WHERE T008_Id IN (' . $marcas . ')', array_column($itens, 'Id')),
        );
        if ($numeracao['numero'] !== '') {
            $passos[] = array('UPDATE C004 SET ' . NumeracaoDaNota::COLUNAS[6] . ' = ? WHERE C004_Id = ?', array($numeracao['numero'], (string) $empresa));
        }
        foreach ($passos as [$sql, $valores]) {
            if ($banco->executar($sql, $valores) === false) {
                return self::FALHA;
            }
        }
        if (!$recebida) {
            $linhas = $banco->consultar('SELECT * FROM T007 WHERE T007_Id = ?', array($nota));
            if ($linhas === false || !isset($linhas[0])) {
                return self::FALHA;
            }
            $texto = ObservacaoDaNota::trocar($partes['C004_Observacao_Fiscal'] . $cfop['D006_Observacao'], $linhas[0]);
            if ($banco->executar('UPDATE T007 SET T007_Observacao_Nota_Fiscal_1 = ? WHERE T007_Id = ?', array($texto, $nota)) === false) {
                return self::FALHA;
            }
        }
        return array('nota' => $nota, 'numero' => $numeracao['numero']);
    }

    /** Os itens marcados, travados até o fim da transação, com o número deles na nota de origem. */
    private static function itens(Conexao $banco, bool $recebida, array $notas, int $empresa): array|false
    {
        [$i, $n] = $recebida ? array('T014', 'T013') : array('T008', 'T007');
        return $banco->consultar(
            "SELECT o.{$i}_Id AS Id, {$n}_Id AS Nota, {$n}_Numero_Nota_Fiscal AS Numero, {$n}_Data_Emissao AS Emissao, {$n}_D024_Id AS Cliente,"
            . " {$n}_Chave_Acesso_Nfe AS Chave, " . ($recebida ? '6' : 'T007_Flag_ACP') . " AS Acp, o.{$i}_D009_Id AS Produto, o.{$i}_Codigo_Produto AS Codigo,"
            . " o.{$i}_Quantidade AS Quantidade, o.{$i}_Quantidade_Devolucao AS Devolver, o.{$i}_Valor_Total_Desconto AS Desconto,"
            . " D006_Id AS Original, D006_D006_Id AS Vinculada, D006_Codigo_CFOP AS CodigoCfop,"
            . " (SELECT COUNT(*) FROM {$i} AS ordem WHERE ordem.{$i}_{$n}_Id = {$n}_Id AND ordem.{$i}_Id <= o.{$i}_Id) AS Sequencia"
            . " FROM {$i} AS o JOIN {$n} ON {$n}_Id = o.{$i}_{$n}_Id LEFT JOIN D006 ON D006_Id = o.{$i}_D006_Id"
            . " WHERE {$n}_Id IN (" . implode(', ', array_fill(0, count($notas), '?')) . ") AND {$n}_C004_Id = ? AND {$n}_Flag_Cancelada != 'S'"
            . " AND o.{$i}_Quantidade_Devolucao > 0 ORDER BY {$n}_Id, o.{$i}_Id FOR UPDATE",
            array(...$notas, ...array((string) $empresa))
        );
    }

    /** O destinatário, a empresa e se a UF da empresa cobra FCP. */
    private static function partes(Conexao $banco, int $empresa, string $cliente): array|string
    {
        $linhas = $banco->consultar(
            'SELECT D024_Id, D024_Flag_Pessoa_Fisica_Juridica, D024_Cnpj, D024_Cpf, cidade.D020_Id, uf.D018_Id, uf.D018_UF, D030_Nome_Pais, cidadeEmpresa.D020_D018_Id AS empresaUf, C004_Observacao_Fiscal, C004_Cnpj, C004_Banco_Dados,'
            . ' IFNULL(D053_Percentual_FCP, 0) AS fcp FROM D024 JOIN C004 ON C004_Id = ?'
            . ' LEFT JOIN D020 AS cidade ON cidade.D020_Id = D024_D020_Id LEFT JOIN D018 AS uf ON uf.D018_Id = cidade.D020_D018_Id LEFT JOIN D030 ON D030_Id = D024_D030_Id'
            . ' LEFT JOIN D020 AS cidadeEmpresa ON cidadeEmpresa.D020_Id = C004_D020_Id'
            . ' LEFT JOIN D053 ON D053_C004_Id = C004_Id AND D053_D018_Id = C004_D018_Id WHERE D024_Id = ? LIMIT 1',
            array((string) $empresa, $cliente)
        );
        if ($linhas === false) {
            return self::FALHA;
        }
        if (!isset($linhas[0])) {
            return 'Destinatário não encontrado.';
        }
        return array_merge($linhas[0], array('fcp' => (float) $linhas[0]['fcp'] > 0));
    }

    /** As recusas do destinatário (VEN003.php:14560-14590 e 17965-17990). */
    private static function destinatario(array $p, array $cfop): ?string
    {
        $brasil = (string) $p['D030_Nome_Pais'] === 'BRASIL';
        return match (true) {
            $brasil && (string) $p['D018_UF'] === 'EX' => 'UF do cliente está definido como EX. Verifique o cadastro do cliente!',
            (int) $p['D020_Id'] === 0 => 'Cliente/Fornecedor não tem Cidade cadastrada',
            (int) $p['D018_Id'] === 0 => 'Cliente/Fornecedor não tem Estado cadastrado',
            !$brasil && (string) $cfop['D006_Flag_Estado'] !== 'I' => 'Cliente é internacional e a natureza da operação não confere!',
            default => null,
        };
    }

    /**
     * De onde sai cada produto (validarLocacaoDevolucaoNotaRecebida, VEN003.php:13-176).
     *
     * @return array<string, array{0: string, 1: string}>|string D009_Id => [D004_Id, T066_Id]; vazio sem locação escolhida
     */
    private static function locacoes(Conexao $banco, string $local, int $empresa, array $itens): array|string
    {
        if ($local === '') {
            return array();
        }
        $achadas = $banco->consultar('SELECT D004_Id FROM D004 WHERE D004_Local = ? AND D004_C004_Id = ? LIMIT 2', array($local, (string) $empresa));
        if ($achadas === false) {
            return self::FALHA;
        }
        if (count($achadas) !== 1) {
            return $achadas === array() ? 'Locação ' . $local . ' não encontrada nesta empresa.' : 'Há mais de uma locação ' . $local . ' nesta empresa.';
        }
        $quer = array();
        $codigos = array();
        foreach ($itens as $i) {
            $produto = (string) $i['Produto'];
            $quer[$produto] = ($quer[$produto] ?? 0.0) + (float) $i['Devolver'];
            $codigos[$produto] = (string) $i['Codigo'];
        }
        $saida = array();
        $erros = array();
        foreach ($quer as $produto => $quantidade) {
            $saldo = $banco->consultar('SELECT T066_Id, T066_Quantidade_Estoque AS q FROM T066 WHERE T066_D009_Id = ? AND T066_D004_Id = ?'
                . ' ORDER BY T066_Quantidade_Estoque DESC, T066_Id DESC', array((string) $produto, (string) $achadas[0]['D004_Id']));
            if ($saldo === false) {
                return self::FALHA;
            }
            $tem = array_sum(array_map(static fn (array $s): float => (float) $s['q'], $saldo));
            if ($saldo === array()) {
                $erros[] = $codigos[$produto] . ': sem cadastro nesta locação';
            } elseif ($tem + 0.0000001 < $quantidade) {
                $erros[] = $codigos[$produto] . ': saldo ' . number_format($tem, 3, ',', '.') . ', devolução ' . number_format($quantidade, 3, ',', '.');
            } else {
                $saida[(string) $produto] = array((string) $achadas[0]['D004_Id'], (string) $saldo[0]['T066_Id']);
            }
        }
        return $erros === array() ? $saida : 'A locação ' . $local . " não pode ser usada:\n" . implode("\n", $erros);
    }

    /** O que o Hardness tirava do retornaAliquotas com a CFOP do cabeçalho. */
    private static function impostos(Conexao $banco, int $empresa, string $cliente, string $produto, string $cfop): array|string
    {
        if ((int) $produto <= 0) {
            return 'item sem produto cadastrado.';
        }
        $r = ImpostosDosItens::simular($banco, array('empresa' => $empresa, 'cliente' => $cliente, 'produto' => $produto, 'cfop' => $cfop, 'acp' => '6', 'data' => date('Y-m-d')));
        if (is_string($r)) {
            return $r;
        }
        $extra = $banco->consultar(
            'SELECT D149_Indicador_Escala, D006_Codigo_Beneficio_Fiscal, D006_Valor_Codigo_Beneficio_Fiscal, D024_Codigo_Beneficio_Fiscal'
            . ' FROM D009 JOIN D006 ON D006_Id = ? JOIN D024 ON D024_Id = ? LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id'
            . ' LEFT JOIN D149 ON D149_D005_Id = D001_D005_Id AND D149_C004_Id = ? WHERE D009_Id = ? LIMIT 1',
            array($cfop, $cliente, (string) $empresa, $produto)
        );
        if ($extra === false || !isset($extra[0])) {
            return self::FALHA;
        }
        $numero = static fn (string $chave): ?string => ctype_digit((string) ($r['impostos'][$chave] ?? '')) ? (string) $r['impostos'][$chave] : null;
        return array('ipi' => $numero('Situacao_Tributaria_IPI'), 'modalidade' => $numero('Modalidade_ICMS'), 'modalidadeSt' => $numero('Modalidade_ICMS_Substituicao'),
            'beneficio' => GeracaoDaNota::beneficioFiscal($extra[0]), 'escala' => (string) ($extra[0]['D149_Indicador_Escala'] ?? ''));
    }

    /** @return array<string, string> coluna da T007 => expressão; "o" é a nota de origem */
    private static function cabecalho(bool $recebida): array
    {
        $colunas = array(
            'T007_D024_Id' => 'D024_Id', 'T007_D006_Id' => 'D006_Id', 'T007_C004_Id' => 'C004_Id', 'T007_Flag_Cancelada' => "'N'",
            'T007_Ambiente_NFe' => 'C004_Ambiente_NFe', 'T007_Versao_NFe' => 'C004_Versao_NFe', 'T007_Flag_Contingencia' => "'N'", 'T007_Flag_Denegado' => "'N'",
            'T007_Flag_Inutilizado' => "'N'", 'T007_Flag_SCAN' => "'N'", 'T007_Numero_Nota_Devolvida' => "''", 'T007_Data_Emissao' => 'CURDATE()',
            'T007_Hora_Emissao' => 'CURTIME()', 'T007_Data_Saida' => 'CURDATE()', 'T007_Hora_Saida' => 'CURTIME()', 'T007_Codigo_CFOP' => 'D006_Codigo_CFOP',
            'T007_Descricao_CFOP' => 'D006_Descricao', 'T007_Flag_Entrada_Saida' => 'D006_Flag_Entrada_Saida', 'T007_Flag_ACP' => "'6'",
            'T007_Flag_Finalidade_NFe' => "'4'", 'T007_Casas_Decimais_Quantidade' => 'C020_Casas_Decimais_Quantidade',
            'T007_Valor_Frete' => '0', 'T007_Valor_Despesas_Acessorias' => '0', 'T007_Observacao_Nota_Fiscal_1' => "''", 'T007_Observacao_Nota_Fiscal_2' => "''",
            'T007_Cliente_Razao' => 'D024_Nome_Empresa',
            'T007_Cliente_Inscricao_Estadual' => 'D024_Inscricao_Estadual', 'T007_Cliente_Inscricao_Suframa' => 'D024_Numero_Suframa',
            'T007_Cliente_Endereco' => 'D024_Endereco', 'T007_Cliente_Endereco_Numero' => 'D024_Numero', 'T007_Cliente_Bairro' => 'D024_Bairro',
            'T007_Cliente_CEP' => 'D024_Cep', 'T007_Cliente_Cidade' => 'cidadeCliente.D020_Nome_Cidade', 'T007_Cliente_Codigo_Cidade_IBGE' => 'cidadeCliente.D020_Codigo_IBGE',
            'T007_Cliente_Telefone' => "REGEXP_REPLACE(CONCAT(IFNULL(D024_DDD_Telefone_1, ''), IFNULL(D024_Telefone_1, '')), '[^0-9]', '')",
            'T007_Cliente_Estado' => 'ufCliente.D018_UF', 'T007_Cliente_Codigo_Estado_IBGE' => 'ufCliente.D018_Codigo_IBGE',
            'T007_Cliente_Pais' => 'D030_Nome_Pais', 'T007_Cliente_Codigo_Pais' => 'D030_Codigo_Pais',
        );
        if ($recebida) {
            foreach (array('D022_Id', 'D021_Id', 'Nome_Transportadora', 'Tipo_Transporte', 'Flag_Frete', 'Peso_Bruto', 'Peso_Liquido', 'Valor_Mao_Obra', 'Aliquota_ISS',
                'Valor_ISS', 'Valor_Entrada', 'Numero_Parcelas', 'Numero_Dias_Entrada', 'Numero_Dias', 'Flag_OK_Fiscal', 'Flag_Mao_Obra', 'Numero_Conhecimento',
                'IPV_sem_icms', 'Flag_Classificacao', 'Numero_Controle') as $c) {
                $colunas['T007_' . $c] = 'o.T013_' . $c;
            }
            return $colunas + array(
                'T007_Numero_Total_Parcelas' => 'o.T013_Numero_Parcelas', 'T007_Flag_Expedicao' => "'0'",
                'T007_Empresa_Usuaria_Nome' => 'C004_Nome_Empresa', 'T007_Empresa_Usuaria_Endereco' => 'C004_Logradouro', 'T007_Empresa_Usuaria_Numero' => 'C004_Numero',
                'T007_Empresa_Usuaria_Bairro' => 'C004_Bairro', 'T007_Empresa_Usuaria_Cep' => 'C004_Cep', 'T007_Empresa_Usuaria_Cidade' => 'cidadeEmpresa.D020_Nome_Cidade',
                'T007_Empresa_Usuaria_Codigo_Cidade_IBGE' => 'cidadeEmpresa.D020_Codigo_IBGE', 'T007_Empresa_Usuaria_Uf' => 'ufEmpresa.D018_UF',
                'T007_Empresa_Usuaria_Estado' => 'ufEmpresa.D018_Estado', 'T007_Empresa_Usuaria_Codigo_Estado_IBGE' => 'ufEmpresa.D018_Codigo_IBGE',
                'T007_Empresa_Usuaria_Pais' => "'BR'", 'T007_Empresa_Usuaria_Telefone' => "CONCAT(IFNULL(C004_DDD_Telefone, ''), IFNULL(C004_Telefone, ''))",
                'T007_Empresa_Usuaria_Fax' => 'C004_Fax', 'T007_Empresa_Usuaria_Cnpj' => 'C004_Cnpj', 'T007_Empresa_Usuaria_Inscricao_Estadual' => 'C004_Inscricao_Estadual',
                'T007_Empresa_Usuaria_CNAE_Fiscal' => 'C004_CNAE_Fiscal', 'T007_Empresa_Usuaria_CRT' => 'C004_Codigo_Regime_Tributario',
            );
        }
        return $colunas + array(
            'T007_T007_Id_Transporte' => 'o.T007_Id', 'T007_T007_Id_Nota_Complementar' => '0', 'T007_D027_Id' => '0', 'T007_D027_Id_Entrada' => '0',
            'T007_Valor_Frete_Nao_Cobrado' => '0', 'T007_Flag_Impresso' => "'N'", 'T007_Flag_Travar_Nota' => "'N'", 'T007_Flag_Expedicao' => "'1'",
            'T007_Flag_Almoxarifado' => "'N'", 'T007_Flag_XML_Enviado' => "'N'",
            'T007_C007_Id_Vendedor_Externo' => 'o.T007_C007_Id_Vendedor_Externo', 'T007_C007_Id_Vendedor_Interno' => 'o.T007_C007_Id_Vendedor_Interno',
            'T007_C007_Id_Devolucao' => 'o.T007_C007_Id_Devolucao',
        ) + self::iguais('T007_', array(
            'T128_Id', 'C008_Id', 'T005_Id', 'T054_Id', 'D022_Id', 'D036_Id', 'D021_Id', 'D016_Id', 'D044_Id', 'C007_Id',
            'Flag_Conferencia_Frete', 'Data_Vencimento', 'Numero_Total_Parcelas', 'Nome_Transportadora', 'Tipo_Transporte',
            'Observacao_1', 'Observacao_2', 'Observacao_3', 'Flag_Frete', 'Valor_Total_Custo', 'Valor_Total_Preco', 'Valor_Total_Produtos',
            'Valor_Total_Produtos_Sem_Desconto', 'Valor_Total_Custo_Final', 'Valor_Total', 'Prazo_Parcelas', 'Percentual_Comissao_Representante',
            'Percentual_Desconto', 'Valor_Percentual_Desconto', 'Valor_Dolar', 'Numero_Pedido_Venda', 'Transportadora_CNPJ', 'Transportadora_Inscricao_Estadual',
            'Transportadora_Endereco', 'Transportadora_Cidade', 'Transportadora_Estado', 'Transportadora_Placa_Veiculo', 'Estado_Veiculo', 'Quantidade_Volumes',
            'Especie', 'Marca', 'Numero_Caixas', 'Peso_Bruto', 'Peso_Liquido', 'Mao_Obra_1', 'Mao_Obra_2', 'Mao_Obra_3', 'Mao_Obra_4', 'Valor_Mao_Obra',
            'Inscricao_Municipal', 'Aliquota_ISS', 'Valor_ISS', 'Empresa_Usuaria_Nome', 'Empresa_Usuaria_Endereco', 'Empresa_Usuaria_Numero',
            'Empresa_Usuaria_Bairro', 'Empresa_Usuaria_Cep', 'Empresa_Usuaria_Cidade', 'Empresa_Usuaria_Codigo_Cidade_IBGE', 'Empresa_Usuaria_Uf',
            'Empresa_Usuaria_Estado', 'Empresa_Usuaria_Codigo_Estado_IBGE', 'Empresa_Usuaria_Pais', 'Empresa_Usuaria_Telefone', 'Empresa_Usuaria_Fax',
            'Empresa_Usuaria_Cnpj', 'Empresa_Usuaria_Inscricao_Estadual', 'Empresa_Usuaria_CNAE_Fiscal', 'Empresa_Usuaria_CRT', 'IPV', 'IPV_Cliente',
            'Flag_Venda_Compra_Outros', 'Flag_Revenda_Consumidor', 'Observacao_Cancelamento', 'Valor_Entrada', 'Numero_Parcelas', 'Numero_Dias_Entrada',
            'Numero_Dias', 'Flag_OK_Fiscal', 'Flag_Mao_Obra', 'Numero_Conhecimento', 'IPV_sem_icms', 'Flag_Classificacao', 'Arquivo_PIN', 'Numero_Controle',
            'Obs_Classificacao_Fiscal', 'Flag_Inclusao_Manual', 'Flag_Imprimir_Romaneio', 'Total_Peso', 'Flag_Destino_Produto', 'Valor_Total_Trib_Transparencia',
        ));
    }

    /** @return array<string, string> coluna da T008 => expressão; "devolucao" é a CFOP do item, "fiscal" a dos impostos */
    private static function itemEmitido(bool $fcp): array
    {
        $colunas = self::iguais('T008_', self::COPIADOS_EMITIDA) + self::proporcionais('T008', self::PROPORCIONAIS_EMITIDA) + array(
            'T008_D009_Id_Pendencia' => 'o.T008_D009_Id_Pendencia', 'T008_T008_Id' => 'o.T008_Id', 'T008_T014_Id' => '0', 'T008_T129_Id' => '0', 'T008_T055_Id' => '0', 'T008_Quantidade' => 'o.T008_Quantidade_Devolucao',
            'T008_Modalidade_ICMS_Substituicao' => 'fiscal.D006_Modalidade_ICMS_Substituicao',
            'T008_Flag_Situacao_Tributaria' => "CONCAT(IF(IFNULL(o.T008_Flag_Situacao_Tributaria, '') IN ('', '0'), IFNULL(D049_Origem_Mercadoria, ''),"
                . " LEFT(o.T008_Flag_Situacao_Tributaria, 1)), IFNULL(D059_Codigo_ST, ''))",
        ) + self::fixosDoItem();
        foreach (self::proporcionais('T008', self::FCP_EMITIDA) as $coluna => $expressao) {
            $colunas[$coluna] = $fcp ? $expressao : '0';
        }
        $colunas['T008_Percentual_FCP'] = $fcp ? 'o.T008_Percentual_FCP' : '0';
        return $colunas;
    }

    /** O item da nota recebida (VEN003.php:18395-18590): o custo da compra é o preço da devolução. */
    private static function itemRecebido(bool $ipiDevolucao): array
    {
        $p = static fn (string $coluna): string => self::proporcao('T014', $coluna);
        $colunas = array(
            'T008_T008_Id' => '0', 'T008_T014_Id' => 'o.T014_Id', 'T008_Quantidade' => 'o.T014_Quantidade_Devolucao', 'T008_D009_Id' => 'o.T014_D009_Id',
            // Produto, unidade e NCM são os do cadastro; o código da nota do fornecedor fica no substituto.
            'T008_D037_Id' => 'D001_D037_Id', 'T008_D005_Id' => 'D001_D005_Id', 'T008_Unidade' => 'D037_Unidade', 'T008_Codigo_Produto' => 'D001_Codigo_Produto',
            'T008_Codigo_Substituto' => 'o.T014_Codigo_Produto', 'T008_C004_Id' => 'D009_C004_Id', 'T008_D003_Id' => 'o.T014_D003_Id',
            'T008_Flag_Nacional_Importado' => 'o.T014_Flag_Nacional_Importado', 'T008_Descricao_Produto' => 'o.T014_Descricao_Produto',
            'T008_Valor_Custo_Unitario' => 'o.T014_Valor_Custo_Final_Unitario', 'T008_Valor_Total_Custo' => $p('Valor_Total_Custo_Final'),
            'T008_Valor_Preco_Sem_Desconto_Unitario' => 'o.T014_Valor_Custo_Unitario', 'T008_Valor_Total_Preco_Sem_Desconto' => $p('Valor_Total_Custo'),
            'T008_Valor_Preco_Unitario' => 'o.T014_Valor_Custo_Unitario', 'T008_Valor_Total_Preco' => $p('Valor_Total_Custo'),
            'T008_Valor_Desconto_Unitario' => 'o.T014_Valor_Desconto_Unitario', 'T008_Valor_Total_Desconto' => $p('Valor_Total_Desconto'),
            'T008_Valor_Custo_Final_Unitario' => 'o.T014_Valor_Custo_Final_Unitario', 'T008_Valor_Total_Custo_Final' => $p('Valor_Total_Custo_Final'),
            'T008_Codigo_Cliente' => 'o.T014_Codigo_Cliente', 'T008_Codigo_Fornecedor' => 'o.T014_Codigo_Fornecedor',
            'T008_Classificacao_Fiscal' => 'o.T014_Classificacao_Fiscal', 'T008_Codigo_Fabricante' => 'o.T014_Codigo_Produto_Fornecedor',
            'T008_Valor_Base_ICMS_Impresso' => $p('Valor_Base_ICMS'), 'T008_Valor_Base_ICMS' => $p('Valor_Base_ICMS'), 'T008_Valor_Base_ICMS_Sem_Reducao' => '0',
            'T008_Valor_Base_ICMS_Diferido' => '0', 'T008_Aliquota_ICMS' => 'o.T014_Aliquota_ICMS', 'T008_Valor_ICMS' => $p('Valor_ICMS'), 'T008_Valor_Agregado' => '0',
            'T008_Valor_Base_ICMS_Substituicao' => $p('Valor_Base_ICMS_Substituicao'), 'T008_Percentual_Reducao_ICMS_ST' => 'o.T014_Percentual_Reducao_ICMS_ST',
            'T008_Aliquota_ICMS_ST' => 'o.T014_Aliquota_ICMS_Interno', 'T008_Valor_ICMS_Substituicao' => $p('Valor_ICMS_Substituicao'),
            'T008_Valor_ICMS_Substituicao_Retencao' => $p('Valor_ICMS_Substituicao'), 'T008_Percentual_Reducao_IPI' => 'o.T014_Percentual_Reducao_IPI',
            'T008_Valor_Base_IPI' => $p('Valor_Base_IPI'), 'T008_Aliquota_IPI' => 'o.T014_Aliquota_IPI', 'T008_IPV' => '0',
            'T008_Flag_Classificacao' => 'o.T014_Flag_Classificacao', 'T008_Peso_Total' => $p('Peso_Total_Recebida'),
            'T008_Flag_Situacao_Tributaria' => "CONCAT(LEFT(IFNULL(o.T014_Flag_Situacao_Tributaria, ''), 1), IFNULL(D059_Codigo_ST, ''))",
            'T008_Valor_Base_PIS' => $p('Valor_Base_PIS'), 'T008_Aliquota_PIS' => 'o.T014_Aliquota_PIS', 'T008_Valor_PIS' => $p('Valor_PIS'),
            'T008_Valor_Base_COFINS' => $p('Valor_Base_COFINS'), 'T008_Aliquota_COFINS' => 'o.T014_Aliquota_COFINS', 'T008_Valor_COFINS' => $p('Valor_COFINS'),
            'T008_Percentual_FCP' => 'o.T014_Percentual_FCP', 'T008_Valor_Base_FCP' => $p('Valor_Base_FCP'), 'T008_Valor_FCP' => $p('Valor_FCP'),
            'T008_Valor_Base_FCP_ST' => $p('Valor_Base_FCP_ST'), 'T008_Valor_FCP_ST' => $p('Valor_FCP_ST'), 'T008_Valor_Base_FCP_Ret' => $p('Valor_Base_FCP_Ret'),
            'T008_Valor_FCP_Retido' => $p('Valor_FCP_Ret'), 'T008_Valor_Base_FCP_Dest' => $p('Valor_Base_FCP_Dest'),
        );
        $colunas[$ipiDevolucao ? 'T008_Valor_IPI_Devolucao' : 'T008_Valor_IPI'] = $p('Valor_IPI');
        return $colunas + self::fixosDoItem();
    }

    /** @return array<string, string> */
    private static function fixosDoItem(): array
    {
        return array(
            'T008_D006_Id' => 'devolucao.D006_Id', 'T008_Codigo_CFOP' => 'devolucao.D006_Codigo_CFOP', 'T008_Flag_Entrada_Saida' => 'devolucao.D006_Flag_Entrada_Saida',
            'T008_D059_Id' => 'fiscal.D006_D059_Id', 'T008_Situacao_Tributaria_PIS' => 'fiscal.D006_Situacao_Tributaria_PIS', 'T008_Flag_Isento_PIS' => 'fiscal.D006_Flag_Isento_PIS',
            'T008_Situacao_Tributaria_COFINS' => 'fiscal.D006_Situacao_Tributaria_COFINS', 'T008_Flag_Isento_COFINS' => 'fiscal.D006_Flag_Isento_COFINS',
            // Sem recálculo: a devolução leva os impostos da origem (atualizarAliquotasDevolucao = 'N').
            'T008_Flag_Calculo_Manual' => "'S'", 'T008_Flag_ST' => "'N'", 'T008_Flag_Excluir' => "'N'", 'T008_ICMS_Inter_Estadual' => '0', 'T008_ST_ICMS_Interno' => '0',
            'T008_ST_VA' => '0', 'T008_Aliquota_Imposto_Importacao' => '0', 'T008_Valor_Despesas_Unitario' => '0', 'T008_Valor_Total_Despesas' => '0',
            'T008_Valor_Frete_Unitario' => '0', 'T008_Valor_Total_Frete' => '0', 'T008_Valor_Despesas_Acessorias_Unitario' => '0', 'T008_Valor_Total_Despesas_Acessorias' => '0',
        );
    }

    private static function proporcao(string $tabela, string $coluna): string
    {
        return "IFNULL(o.{$tabela}_{$coluna}, 0) * o.{$tabela}_Quantidade_Devolucao / o.{$tabela}_Quantidade";
    }

    /** @return array<string, string> */
    private static function proporcionais(string $tabela, array $nomes): array
    {
        $colunas = array();
        foreach ($nomes as $nome) {
            $colunas[$tabela . '_' . $nome] = self::proporcao($tabela, $nome);
        }
        return $colunas;
    }

    /** @return array<string, string> */
    private static function iguais(string $prefixo, array $nomes): array
    {
        $colunas = array();
        foreach ($nomes as $nome) {
            $colunas[$prefixo . $nome] = 'o.' . $prefixo . $nome;
        }
        return $colunas;
    }

    /**
     * INSERT ... SELECT em NO_ENGINE_SUBSTITUTION, como o Hardness (ADR 0044): NULL da origem em coluna que não aceita vira o padrão.
     *
     * @param array<string, string> $expressoes
     * @param array<string, ?string> $valores
     */
    private static function copiar(Conexao $banco, string $tabela, array $expressoes, array $valores, string $de, array $chaves): string|false
    {
        $modo = $banco->consultar('SELECT @@SESSION.sql_mode AS Modo');
        if ($modo === false || $banco->executar("SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION'") === false) {
            return false;
        }
        $id = $banco->executar(
            'INSERT INTO ' . $tabela . ' (' . implode(', ', array(...array_keys($expressoes), ...array_keys($valores))) . ') SELECT '
            . implode(', ', array(...array_values($expressoes), ...array_fill(0, count($valores), '?'))) . $de,
            array(...array_values($valores), ...$chaves)
        );
        return $banco->executar('SET SESSION sql_mode = ?', array((string) ($modo[0]['Modo'] ?? ''))) === false ? false : $id;
    }

    /** @return array{ok: false, motivo: string} */
    private static function nao(string $motivo): array
    {
        return array('ok' => false, 'motivo' => $motivo);
    }
}
