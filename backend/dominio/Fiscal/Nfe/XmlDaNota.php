<?php

namespace Fx\Dominio\Fiscal\Nfe;

use Fx\Dominio\Fiscal\ReformaTributaria;
use Fx\Framework\Banco\Conexao;
use NFePHP\NFe\Make;
use stdClass;

/**
 * O XML da NF-e (modelo 55, leiaute 4.00) montado pela biblioteca sped-nfe a partir da nota gravada
 * (T007/T007A, T008/T008A, títulos T002 ou parcelas T118). Porta o nfe4::criarArquivoXML do legado
 * (src/hardness3/hardness/class/nfe4.class.php:86-5952), que montava o XML à mão: os valores já
 * vêm calculados na nota (GeracaoDaNota + rotinas do banco); aqui só se escolhe o grupo de cada
 * imposto e se formata. A biblioteca soma os totais a partir dos itens.
 *
 * Fica de fora, recusado com aviso: NFC-e (65), devolução e complementar de importação, exportação com
 * registro, medicamento, combustível e rastreabilidade. Notas referenciadas só por chave (refNFe).
 */
final class XmlDaNota
{
    public const FALHA = 'Não foi possível ler a nota para montar o XML.';
    public const SEM_NOTA = 'Nota fiscal não encontrada.';
    /** Está em toda recusa de nota que o sistema novo ainda não monta: a fila deixa para o emissor do legado. */
    public const NAO_ATENDE = 'ainda não transmite';
    /** O CST do ICMS pelo D059_Id (nfe4.class.php:2577-3925). */
    private const CST_ICMS = array(1 => '00', 2 => '10', 3 => '20', 4 => '30', 5 => '40', 6 => '41', 7 => '50', 8 => '51', 9 => '60',
        10 => '70', 11 => '90', 12 => '10', 14 => '90');
    private const CSOSN = array(15 => '101', 16 => '102', 17 => '103', 21 => '300', 22 => '400', 18 => '201', 19 => '202', 20 => '203',
        23 => '500', 24 => '900');

    /**
     * @param array<string, string> $responsavel o responsável técnico: a configuração de ResponsavelTecnico::doAmbiente
     *     (com o CSRT por ambiente) ou, nos testes, o infRespTec pronto (CNPJ, xContato, email, fone)
     * @return array{xml: string, chave: string}|string o XML sem assinatura, ou o motivo
     */
    public static function montar(Conexao $banco, string $nota, array $responsavel): array|string
    {
        $linhas = $banco->consultar(
            'SELECT T007.*, T007A.*, C004.*, C020_Atualizacao_Lei_Transparencia, D024_Flag_Pessoa_Fisica_Juridica, D024_Flag_Contribuinte,'
            . ' D024_E_Mail, D053_Inscricao_Estadual_ST'
            . ' FROM T007 LEFT JOIN T007A ON T007A_T007_Id = T007_Id LEFT JOIN C004 ON C004_Id = T007_C004_Id'
            . ' LEFT JOIN C020 ON C020_C004_Id = C004_Id LEFT JOIN D024 ON D024_Id = T007_D024_Id'
            . ' LEFT JOIN D053 ON D053_D018_Id = D024_D018_Id AND D053_C004_Id = T007_C004_Id WHERE T007_Id = ?',
            array($nota)
        );
        if ($linhas === false) {
            return self::FALHA;
        }
        $n = $linhas[0] ?? null;
        if ($n === null) {
            return self::SEM_NOTA;
        }
        if ((int) $n['T007_Flag_ACP'] !== 6) {
            return 'Este modelo de documento o sistema novo ' . self::NAO_ATENDE . ' (só NF-e, modelo 55).';
        }
        $infRespTec = ResponsavelTecnico::infRespTec($responsavel, $n);
        if (is_string($infRespTec)) {
            return $infRespTec;
        }
        $itens = $banco->consultar(
            'SELECT T008.*, T008A.*, D059_Codigo_ST, D006_Descricao, D006_Deduz_ICMS_Desonerado_Valor_Total, D006_Flag_Destaca_Reducao_ICMS_XML,'
            . ' D001_CNPJ_Fabricante, D082_Marca, D037_Unidade AS UnidadeTributavel'
            . ' FROM T008 LEFT JOIN T008A ON T008A_T008_Id = T008_Id LEFT JOIN D059 ON D059_Id = T008_D059_Id'
            . ' LEFT JOIN D006 ON D006_Id = T008_D006_Id LEFT JOIN D009 ON D009_Id = T008_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id'
            . ' LEFT JOIN D001 ON D001_Id = D049_D001_Id LEFT JOIN D082 ON D082_Id = D049_D082_Id'
            . ' LEFT JOIN D037 ON D037_Id = T008_D037_Id_Tributavel WHERE T008_T007_Id = ? ORDER BY T008_Id',
            array($nota)
        );
        if ($itens === false) {
            return self::FALHA;
        }
        if ($itens === array()) {
            return 'A nota não tem itens.';
        }
        $devolucao = (string) $n['T007_Flag_Finalidade_NFe'] === '4';
        $entradaNormal = (string) $n['T007_Flag_Entrada_Saida'] === 'E' && (string) $n['T007_Flag_Finalidade_NFe'] === '1';
        $importacao = false;
        foreach ($itens as $i) {
            $importado = self::importado($i);
            $importacao = $importacao || $importado;
            $fora = match (true) {
                $importado && !$entradaNormal => 'devolução ou complementar de importação (DI)',
                trim((string) ($i['T008_Numero_Drawback_Exportacao'] ?? '')) !== '' => 'exportação com registro',
                trim((string) ($i['T008A_Codigo_Produto_ANVISA'] ?? '')) !== '' => 'medicamento',
                trim((string) ($i['T008A_Codigo_Produto_ANP'] ?? '')) !== '' => 'combustível',
                trim((string) ($i['T008A_Numero_Lote'] ?? '')) !== '' => 'rastreabilidade por lote',
                // Fora da devolução, a referência por item é da nota de crédito ou débito, com regra própria (nfe4.class.php:4760-4772).
                !$devolucao && (trim((string) ($i['T008A_Chave_Acesso_DFe_Referenciado'] ?? '')) !== '' || (float) ($i['T008_Valor_IPI_Devolucao'] ?? 0) > 0) => 'nota de crédito ou débito',
                default => null,
            };
            if ($fora !== null) {
                return 'O item ' . $i['T008_Codigo_Produto'] . ' é de ' . $fora . ', que o sistema novo ' . self::NAO_ATENDE . '.';
            }
        }

        $referencias = $banco->consultar("SELECT T132_Tipo, T132_Chave_Acesso, T132_Cupom_Modelo FROM T132 WHERE T132_T007_Id = ? AND IFNULL(T132_Tipo, '') <> ''", array($nota));
        if ($referencias === false) {
            return self::FALHA;
        }
        $porItem = self::referenciasDosItens($itens, $referencias);
        if (is_string($porItem)) {
            return $porItem;
        }

        $reforma = (string) ($n['C004_Flag_Tipo_Preenchimento_Reforma_Tributaria'] ?? '') === '1';
        // A biblioteca só escreve a referência por item no esquema novo; no antigo, ela some sem erro. Ver Autorizacao::empresa.
        $mk = new Make($reforma || $porItem !== array() ? 'PL_010' : 'PL_009');
        $mk->setOnlyAscii(false);
        $mk->setCheckGtin(false);
        $mk->taginfNFe(self::std(array('Id' => null, 'versao' => '4.00')));

        $tipo = (string) $n['D024_Flag_Pessoa_Fisica_Juridica'];
        $documento = self::digitos((string) $n['T007_Cliente_CNPJ_CPF']);
        $ie = strtoupper(str_replace(array('-', '/', '.', '_', ' '), '', (string) $n['T007_Cliente_Inscricao_Estadual']));
        $indIEDest = self::indIEDest($tipo, (string) $n['D024_Flag_Contribuinte'], $ie);
        $indFinal = in_array((string) $n['D024_Flag_Contribuinte'], array('0', '1'), true) ? 1 : 0;
        $saida = (string) $n['T007_Flag_Entrada_Saida'] !== 'E';
        $naturezas = array();
        foreach ($itens as $i) {
            $naturezas[(string) $i['D006_Descricao']] = true;
        }
        $presenca = (int) $n['T007_Flag_Indicador_Presenca'];
        $mk->tagide(self::std(array(
            'cUF' => (int) $n['T007_Empresa_Usuaria_Codigo_Estado_IBGE'],
            'cNF' => null,
            'natOp' => mb_substr(implode(' - ', array_keys($naturezas)), 0, 60),
            'mod' => 55,
            'serie' => (int) $n['T007_Serie'],
            'nNF' => (int) $n['T007_Numero_Nota_Fiscal'],
            'dhEmi' => $n['T007_Data_Emissao'] . 'T' . $n['T007_Hora_Emissao'] . $n['T007_Fuso_Horario_Emissao'],
            'dhSaiEnt' => self::vazio((string) $n['T007_Data_Saida']) ? null
                : $n['T007_Data_Saida'] . 'T' . $n['T007_Hora_Saida'] . $n['T007_Fuso_Horario_Saida'],
            'tpNF' => $saida ? 1 : 0,
            'idDest' => (int) $n['T007_Flag_Destino_Operacao'],
            'cMunFG' => (int) $n['T007_Empresa_Usuaria_Codigo_Cidade_IBGE'],
            'cMunFGIBS' => $reforma ? (int) $n['T007_Empresa_Usuaria_Codigo_Cidade_IBGE'] : null,
            'tpImp' => 1,
            'tpEmis' => 1,
            'cDV' => null,
            'tpAmb' => (int) $n['T007_Ambiente_NFe'] === 1 ? 1 : 2,
            'finNFe' => max(1, (int) ($n['T007_Flag_Finalidade_NFe'] ?? 1)),
            'indFinal' => $indFinal,
            'indPres' => $presenca,
            'indIntermed' => in_array($presenca, array(2, 3, 4, 9), true) ? (int) $n['T007_Flag_Intermediador_Transacao'] : null,
            'procEmi' => 0,
            'verProc' => 'FX ERP',
        )));
        foreach ($referencias as $r) {
            if ((string) $r['T132_Tipo'] === 'NFe' && (string) $r['T132_Cupom_Modelo'] !== 'PA') {
                $mk->tagrefNFe(self::std(array('refNFe' => (string) $r['T132_Chave_Acesso'])));
            }
        }

        // NT 2026.005: empresa do Simples (CRT 1/2) apura IBS/CBS pelo Simples ('S') ou pelo regime
        // regular ('R'); o regime é o da empresa quando a nota foi gerada (T007A).
        $crt = (int) $n['T007_Empresa_Usuaria_CRT'];
        $simples = in_array($crt, array(1, 2), true);
        $regime = strtoupper(trim((string) ($n['T007A_Regime_Apuracao_IBS_CBS'] ?? '')));
        $tribSn = $reforma && $simples && $regime === 'S';
        // CRT 1 pelo Simples deixa de destacar o gIBSCBS a partir de 2027.
        $semGrupoRegular = $tribSn && $crt === 1 && (string) $n['T007_Data_Emissao'] >= '2027-01-01';
        $mk->tagemit(self::std(array(
            'xNome' => (string) $n['T007_Empresa_Usuaria_Nome'],
            'xFant' => (string) $n['T007_Empresa_Usuaria_Nome'],
            'IE' => self::digitos((string) $n['T007_Empresa_Usuaria_Inscricao_Estadual']),
            'IEST' => self::digitos((string) ($n['D053_Inscricao_Estadual_ST'] ?? '')) ?: null,
            'IM' => trim((string) ($n['T007_Inscricao_Municipal'] ?? '')) ?: null,
            'CNAE' => trim((string) ($n['T007_Inscricao_Municipal'] ?? '')) !== '' ? (self::digitos((string) $n['T007_Empresa_Usuaria_CNAE_Fiscal']) ?: null) : null,
            'CRT' => (int) $n['T007_Empresa_Usuaria_CRT'],
            'tpRegimeIBSCBS' => $reforma && $simples && $regime === 'R' ? 1 : null,
            'CNPJ' => self::digitos((string) $n['T007_Empresa_Usuaria_Cnpj']),
        )));
        $mk->tagenderEmit(self::std(array(
            'xLgr' => (string) $n['T007_Empresa_Usuaria_Endereco'],
            'nro' => (string) $n['T007_Empresa_Usuaria_Numero'],
            'xBairro' => (string) $n['T007_Empresa_Usuaria_Bairro'],
            'cMun' => (string) $n['T007_Empresa_Usuaria_Codigo_Cidade_IBGE'],
            'xMun' => (string) $n['T007_Empresa_Usuaria_Cidade'],
            'UF' => (string) $n['T007_Empresa_Usuaria_Uf'],
            'CEP' => self::digitos((string) $n['T007_Empresa_Usuaria_Cep']) ?: null,
            'cPais' => '1058',
            'xPais' => 'BRASIL',
            'fone' => self::digitos((string) $n['T007_Empresa_Usuaria_Telefone']) ?: null,
        )));

        $homologacao = (int) $n['T007_Ambiente_NFe'] !== 1;
        $mk->tagdest(self::std(array(
            // Em homologação a Sefaz exige este nome (rejeição 598).
            'xNome' => $homologacao ? 'NF-E EMITIDA EM AMBIENTE DE HOMOLOGACAO - SEM VALOR FISCAL' : (string) $n['T007_Cliente_Razao'],
            'CNPJ' => $tipo !== 'I' && strlen($documento) === 14 ? $documento : null,
            'CPF' => $tipo !== 'I' && strlen($documento) === 11 ? $documento : null,
            'idEstrangeiro' => $tipo === 'I' ? '' : null,
            'indIEDest' => $indIEDest,
            'IE' => ($indIEDest === 1 || ($indIEDest === 9 && $ie !== '' && $ie !== 'ISENTO')) ? $ie : null,
            'ISUF' => trim((string) $n['T007_Cliente_Inscricao_Suframa']) ?: null,
            'email' => trim((string) ($n['D024_E_Mail'] ?? '')) ?: null,
        )));
        if (trim((string) $n['T007_Cliente_Endereco']) !== '') {
            $mk->tagenderDest(self::std(array(
                'xLgr' => (string) $n['T007_Cliente_Endereco'],
                'nro' => (string) $n['T007_Cliente_Endereco_Numero'],
                'xCpl' => trim((string) $n['T007_Cliente_Complemento']) ?: null,
                'xBairro' => (string) $n['T007_Cliente_Bairro'],
                // O exportador pode não ter cidade nem UF no cadastro; o código postal de fora só cabe no CEP com 8 dígitos.
                'cMun' => (string) $n['T007_Cliente_Codigo_Cidade_IBGE'] ?: ($tipo === 'I' ? '9999999' : ''),
                'xMun' => (string) $n['T007_Cliente_Cidade'] ?: ($tipo === 'I' ? 'EXTERIOR' : ''),
                'UF' => (string) $n['T007_Cliente_Estado'] ?: ($tipo === 'I' ? 'EX' : ''),
                'CEP' => $tipo === 'I' && strlen(self::digitos((string) $n['T007_Cliente_CEP'])) !== 8 ? null : (self::digitos((string) $n['T007_Cliente_CEP']) ?: null),
                'cPais' => (string) $n['T007_Cliente_Codigo_Pais'],
                'xPais' => (string) $n['T007_Cliente_Pais'],
                'fone' => self::digitos((string) $n['T007_Cliente_Telefone']) ?: null,
            )));
        }
        $erro = self::entrega($banco, $mk, $n);
        if ($erro !== null) {
            return $erro;
        }

        $partilha = $saida && (int) $n['T007_Flag_Destino_Operacao'] === 2 && $indIEDest === 9 && $indFinal === 1;
        $transparencia = (float) ($n['T007_Valor_Total_Trib_Transparencia'] ?? 0) > 0 && ($n['C020_Atualizacao_Lei_Transparencia'] ?? '') === 'N';
        $rt = new ReformaTributaria();
        foreach ($itens as $k => $i) {
            $item = $k + 1;
            self::produto($mk, $item, $i, $n, $tribSn);
            $mk->tagimposto(self::std(array('item' => $item, 'vTotTrib' => $transparencia ? self::v($i['T008_Valor_Trib_Transparencia']) : null)));
            $erro = self::icms($mk, $item, $i, $indIEDest, $indFinal, $tipo);
            if ($erro !== null) {
                return $erro;
            }
            self::ipiPisCofins($mk, $item, $i);
            if (self::importado($i)) {
                self::importacao($mk, $item, $i);
            }
            if ($partilha && (float) $i['T008_Valor_Base_Partilha_ICMS'] > 0) {
                $mk->tagICMSUFDest(self::std(array(
                    'item' => $item,
                    'vBCUFDest' => self::v($i['T008_Valor_Base_Partilha_ICMS']),
                    'vBCFCPUFDest' => self::v($i['T008_Valor_Base_FCP_Dest']),
                    'pFCPUFDest' => self::v($i['T008_Percentual_FCP']),
                    'pICMSUFDest' => self::v($i['T008_ST_ICMS_Interno']),
                    'pICMSInter' => self::v($i['T008_Aliquota_ICMS_Oculto']),
                    'pICMSInterPart' => self::v($i['T008_Percentual_Partilha_ICMS_Destino']),
                    'vFCPUFDest' => self::v($i['T008_Valor_FCP_Partilha']),
                    'vICMSUFDest' => self::v($i['T008_Valor_Partilha_ICMS_Destino']),
                    'vICMSUFRemet' => self::v($i['T008_Valor_Partilha_ICMS_Origem']),
                )));
            }
            if ($reforma) {
                self::ibsCbs($mk, $item, $i, $rt, $semGrupoRegular);
                if ($tribSn) {
                    self::tribSimples($mk, $item, $i, $crt);
                }
            }
            if ($devolucao && (float) ($i['T008_Valor_IPI_Devolucao'] ?? 0) > 0) {
                $mk->tagimpostoDevol(self::std(array('item' => $item, 'pDevol' => 100, 'vIPIDevol' => self::v($i['T008_Valor_IPI_Devolucao']))));
            }
            if (isset($porItem[$k])) {
                $mk->tagDFeReferenciado(self::std(array('item' => $item) + $porItem[$k]));
            }
            if (trim((string) $i['T008_Informacoes_Adicionais']) !== '') {
                $mk->taginfAdProd(self::std(array('item' => $item, 'infAdProd' => mb_substr(trim((string) $i['T008_Informacoes_Adicionais']), 0, 500))));
            }
        }

        if ($reforma) {
            // Sem o gIBSCBS nos itens (CRT 1 pelo Simples, 2027 em diante), os totais regulares vão zerados.
            $t = $semGrupoRegular ? array() : $n;
            $mk->tagIBSCBSTot(self::std(array(
                'vBCIBSCBS' => self::v($t['T007A_Valor_Total_Base_CBS_IBS'] ?? 0),
                'gIBS_vIBS' => self::v($t['T007A_Valor_Total_IBS'] ?? 0),
                'gIBS_vCredPres' => 0, 'gIBS_vCredPresCondSus' => 0,
                'gIBSUF_vDif' => self::v($t['T007A_Valor_Total_Diferimento_IBS_UF'] ?? 0), 'gIBSUF_vDevTrib' => 0,
                'gIBSUF_vIBSUF' => self::v($t['T007A_Valor_Total_IBS_UF'] ?? 0),
                'gIBSMun_vDif' => self::v($t['T007A_Valor_Total_Diferimento_IBS_Municipal'] ?? 0), 'gIBSMun_vDevTrib' => 0,
                'gIBSMun_vIBSMun' => self::v($t['T007A_Valor_Total_IBS_Municipal'] ?? 0),
                'gCBS_vDif' => self::v($t['T007A_Valor_Total_Diferimento_CBS'] ?? 0), 'gCBS_vDevTrib' => 0,
                'gCBS_vCBS' => self::v($t['T007A_Valor_Total_CBS'] ?? 0),
                'gCBS_vCredPres' => 0, 'gCBS_vCredPresCondSus' => 0,
                'gTribSN_vIBSSN' => $tribSn && $crt === 1 ? self::v($n['T007A_Valor_Total_IBS_SN'] ?? 0) : null,
                'gTribSN_vCBSSN' => $tribSn ? self::v($n['T007A_Valor_Total_CBS_SN'] ?? 0) : null,
            )));
        }

        self::transporte($mk, $n);
        $erro = self::cobrancaEPagamento($banco, $mk, $nota, $n);
        if ($erro !== null) {
            return $erro;
        }
        $fisco = trim((string) $n['T007_Observacao_Nota_Fiscal_1']);
        $complementar = trim((string) $n['T007_Observacao_Nota_Fiscal_2']);
        if ($fisco !== '' || $complementar !== '') {
            $mk->taginfAdic(self::std(array('infAdFisco' => $fisco !== '' ? mb_substr($fisco, 0, 2000) : null,
                'infCpl' => $complementar !== '' ? mb_substr($complementar, 0, 5000) : null)));
        }
        if (trim((string) ($n['T007A_Ordem_Compra'] ?? '')) !== '') {
            $mk->tagcompra(self::std(array('xPed' => trim((string) $n['T007A_Ordem_Compra']))));
        }
        $mk->taginfRespTec(self::std($infRespTec));

        try {
            $xml = $mk->render();
        } catch (\Throwable $e) {
            $erros = $mk->getErrors();
            return 'XML da nota com erro: ' . ($erros !== array() ? implode('; ', $erros) : $e->getMessage());
        }
        $erros = $mk->getErrors();
        if ($erros !== array()) {
            return 'XML da nota com erro: ' . implode('; ', $erros);
        }
        // A biblioteca soma os itens; o Hardness mandava o total da nota e a Sefaz recusava a diferença. Sem conferir, a
        // devolução com desconto só no cabeçalho sairia autorizada por outro valor.
        $xml = self::comTotalDesonerado($xml);
        if ($importacao) {
            $xml = self::semImpostoDeImportacaoNoTotal($xml);
        }
        preg_match('#<vNF>([\d.]+)</vNF>#', $xml, $m);
        // Na D.I., a despesa acessória vem rateada com mais casas: cada item pode sobrar um centavo.
        $folga = $importacao ? 0.01 * count($itens) : 0.0;
        if (($devolucao || $importacao) && self::v(abs((float) ($m[1] ?? 0) - (float) $n['T007_Valor_Total'])) > $folga) {
            return 'O total da nota (' . number_format((float) $n['T007_Valor_Total'], 2, ',', '.') . ') não bate com a soma dos itens ('
                . number_format((float) ($m[1] ?? 0), 2, ',', '.') . '). Confira o desconto, o frete, as despesas e o ST dos itens.';
        }
        return array('xml' => $xml, 'chave' => $mk->getChave());
    }

    /**
     * O vNF com a desoneração abatida só dos itens que a deduzem. A sped-nfe abate a soma de todos, ou nada, conforme
     * o último item (Make::indDeduzDeson).
     */
    private static function comTotalDesonerado(string $xml): string
    {
        if (!str_contains($xml, '<indDeduzDeson>')) {
            return $xml;
        }
        $dom = new \DOMDocument();
        $dom->loadXML($xml);
        $valor = static fn (\DOMElement $grupo, string $tag): float => (float) $grupo->getElementsByTagName($tag)->item(0)?->textContent;
        $total = $dom->getElementsByTagName('ICMSTot')->item(0);
        $vNF = -$valor($total, 'vDesc');
        foreach (array('vProd', 'vST', 'vFCPST', 'vICMSMonoReten', 'vFrete', 'vSeg', 'vOutro', 'vII', 'vIPI', 'vIPIDevol') as $tag) {
            $vNF += $valor($total, $tag);
        }
        foreach ($dom->getElementsByTagName('det') as $item) {
            $vNF -= $valor($item, 'indDeduzDeson') === 1.0 ? $valor($item, 'vICMSDeson') : 0;
        }
        return (string) preg_replace('#<vNF>[^<]*</vNF>#', '<vNF>' . number_format($vNF, 2, '.', '') . '</vNF>', $xml);
    }

    private static function importado(array $i): bool
    {
        return trim((string) ($i['T008_Numero_Documento_Importacao'] ?? '')) !== '';
    }

    /**
     * O preço do item da D.I. já inclui o II, e o T007_Valor_Total não o soma de novo (T007_Valor_Total.sql). A sped-nfe
     * soma, e a Sefaz não confere o vNF da importação: sairia autorizada com o II em dobro.
     */
    private static function semImpostoDeImportacaoNoTotal(string $xml): string
    {
        $valor = static fn (string $tag): float => preg_match('#<ICMSTot>.*?<' . $tag . '>([\d.]+)</' . $tag . '>#s', $xml, $m) === 1 ? (float) $m[1] : 0.0;
        return (string) preg_replace('#<vNF>[^<]*</vNF>#', '<vNF>' . number_format($valor('vNF') - $valor('vII'), 2, '.', '') . '</vNF>', $xml);
    }

    /** A D.I., a adição e o Imposto de Importação do item (nfe4.class.php:2330-2429 e 4057-4078). */
    private static function importacao(Make $mk, int $item, array $i): void
    {
        $di = trim((string) $i['T008_Numero_Documento_Importacao']);
        $intermedio = trim((string) $i['T008_Flag_Tipo_Intermedio_DI']);
        $mk->tagDI(self::std(array(
            'item' => $item,
            'nDI' => $di,
            'dDI' => (string) $i['T008_Data_Registro_Documento_Importacao'],
            'xLocDesemb' => trim((string) $i['T008_Local_Desembaraco']),
            'UFDesemb' => (string) $i['T008_UF_Desembaraco'],
            'dDesemb' => (string) $i['T008_Data_Desembaraco'],
            'tpViaTransp' => trim((string) $i['T008_Flag_Transporte_DI']),
            'vAFRMM' => self::v($i['T008_Valor_Total_AFRMM']),
            'tpIntermedio' => $intermedio,
            'CNPJ' => $intermedio !== '1' ? (self::digitos((string) $i['T008_CNPJ_Importador']) ?: null) : null,
            'UFTerceiro' => $intermedio !== '1' ? (trim((string) $i['T008_UF_Importador']) ?: null) : null,
            'cExportador' => (string) $i['T008_Codigo_Exportador'],
        )));
        $mk->tagadi(self::std(array(
            'item' => $item,
            'nDI' => $di,
            // A DUIMP não tem adição.
            'nAdicao' => (int) $i['T008_Numero_Adicao'] > 0 ? (int) $i['T008_Numero_Adicao'] : null,
            'nSeqAdic' => (int) $i['T008_Numero_Sequencia_Adicao'],
            'cFabricante' => (string) $i['T008_Codigo_Fabricante'],
            'vDescDI' => (float) $i['T008_Valor_Desconto_Item_Adicao'] > 0 ? self::v($i['T008_Valor_Desconto_Item_Adicao']) : null,
            'nDraw' => trim((string) $i['T008_Numero_Drawback_Importacao']) ?: null,
        )));
        $mk->tagII(self::std(array(
            'item' => $item,
            'vBC' => self::v($i['T008_Valor_Total_Base_Imposto_Importacao']),
            'vDespAdu' => self::v($i['T008_Valor_Total_Despesas_Aduaneira']),
            'vII' => self::v($i['T008_Valor_Total_Imposto_Importacao']),
            'vIOF' => self::v($i['T008_Valor_Total_IOF']),
        )));
    }

    /**
     * A nota de origem de cada item da devolução (nfe4.class.php:4773-4807).
     *
     * @return array<int, array{chaveAcesso: string, nItem: int}>|string pela posição do item, ou o motivo
     */
    private static function referenciasDosItens(array $itens, array $doCabecalho): array|string
    {
        $referencias = array();
        foreach ($itens as $k => $i) {
            $chave = self::digitos((string) ($i['T008A_Chave_Acesso_DFe_Referenciado'] ?? ''));
            if ($chave === '') {
                continue;
            }
            $origem = array('chaveAcesso' => $chave, 'nItem' => (int) ($i['T008A_Item_DFe_Referenciado'] ?? 0));
            $erro = match (true) {
                strlen($chave) !== 44 => 'precisa da chave da nota de origem com 44 dígitos.',
                $origem['nItem'] <= 0 => 'precisa do número do item da nota de origem.',
                in_array($origem, $referencias, true) => 'devolve duas vezes o mesmo item da nota de origem.',
                default => null,
            };
            if ($erro !== null) {
                return 'O item ' . $i['T008_Codigo_Produto'] . ' ' . $erro;
            }
            $referencias[$k] = $origem;
        }
        // PA é pagamento antecipado, não referência (nfe4.class.php:716-720).
        $noCabecalho = array_filter($doCabecalho, static fn (array $r): bool => (string) $r['T132_Cupom_Modelo'] !== 'PA');
        return $referencias !== array() && $noCabecalho !== array() ? 'A nota tem referência no cabeçalho e nos itens. Deixe só a dos itens.' : $referencias;
    }

    /**
     * O responsável técnico (infRespTec): o legado mandava o do Hardness; o sistema agora é da própria
     * empresa, então vai o cadastro dela (C004).
     */
    public static function responsavel(array $empresa): array
    {
        return array(
            'CNPJ' => self::digitos((string) ($empresa['C004_Cnpj'] ?? '')),
            'xContato' => mb_substr(trim((string) ($empresa['C004_Responsavel_Contato'] ?? '')) ?: (string) ($empresa['C004_Nome_Empresa'] ?? ''), 0, 60),
            'email' => trim((string) ($empresa['C004_E_Mail'] ?? '')) ?: 'nfe@empresa.com.br',
            'fone' => self::digitos(($empresa['C004_DDD_Telefone'] ?? '') . ($empresa['C004_Telefone'] ?? '')) ?: '0000000000',
        );
    }

    /** O indIEDest (nfe4.class.php:1243-1270): não contribuinte 9, isento ou sem IE 2, contribuinte 1. */
    public static function indIEDest(string $tipo, string $contribuinte, string $ie): int
    {
        if ($tipo !== 'J' && $tipo !== 'F') {
            return 9;
        }
        if ($contribuinte === '0') {
            return 9;
        }
        return ($ie === '' || $ie === 'ISENTO') ? 2 : 1;
    }

    private static function entrega(Conexao $banco, Make $mk, array $n): ?string
    {
        if ((int) ($n['T007_D148_Id_Entrega'] ?? 0) <= 0) {
            return null;
        }
        $linhas = $banco->consultar(
            'SELECT D148.*, D020_Codigo_IBGE, D020_Nome_Cidade, D018_UF, D030_Nome_Pais, D030_Codigo_Pais FROM D148'
            . ' LEFT JOIN D020 ON D020_Id = D148_D020_Id LEFT JOIN D018 ON D018_Id = D148_D018_Id LEFT JOIN D030 ON D030_Id = D148_D030_Id'
            . ' WHERE D148_Id = ?',
            array((string) $n['T007_D148_Id_Entrega'])
        );
        if ($linhas === false) {
            return self::FALHA;
        }
        $e = $linhas[0] ?? null;
        // Como o legado: só quando o endereço é outro e tem documento e endereço completos.
        if ($e === null || ((string) $n['T007_Cliente_Endereco'] === (string) $e['D148_Rua'] && (string) $n['T007_Cliente_Endereco_Numero'] === (string) $e['D148_Numero'])) {
            return null;
        }
        $cnpj = self::digitos((string) $e['D148_Cnpj']);
        $cpf = self::digitos((string) $e['D148_Cpf']);
        if (($cnpj === '' && $cpf === '') || trim((string) $e['D148_Rua']) === '' || trim((string) $e['D148_Numero']) === ''
            || trim((string) $e['D148_Bairro']) === '' || trim((string) $e['D020_Nome_Cidade']) === '') {
            return null;
        }
        $mk->tagentrega(self::std(array(
            'CNPJ' => $cnpj !== '' ? $cnpj : null,
            'CPF' => $cnpj === '' ? $cpf : null,
            'xNome' => trim((string) $e['D148_Nome']) ?: null,
            'xLgr' => (string) $e['D148_Rua'],
            'nro' => (string) $e['D148_Numero'],
            'xCpl' => trim((string) $e['D148_Complemento']) ?: null,
            'xBairro' => (string) $e['D148_Bairro'],
            'cMun' => (string) $e['D020_Codigo_IBGE'],
            'xMun' => (string) $e['D020_Nome_Cidade'],
            'UF' => (string) $e['D018_UF'],
            'CEP' => self::digitos((string) $e['D148_Cep']) ?: null,
            'cPais' => trim((string) $e['D030_Codigo_Pais']) ?: null,
            'xPais' => trim((string) $e['D030_Nome_Pais']) ?: null,
            'fone' => self::digitos($e['D148_DDD_Telefone'] . $e['D148_Telefone']) ?: null,
            'email' => trim((string) $e['D148_Email']) ?: null,
            'IE' => self::digitos((string) $e['D148_Inscricao_Estadual']) ?: null,
        )));
        return null;
    }

    private static function produto(Make $mk, int $item, array $i, array $n, bool $tribSn): void
    {
        $gtin = static function (string $codigo): string {
            $codigo = trim($codigo);
            return in_array(strlen($codigo), array(8, 12, 13, 14), true) && ctype_digit($codigo) ? $codigo : 'SEM GTIN';
        };
        $conversao = (int) ($i['T008A_D184_Id'] ?? 0) > 0;
        $qCom = $conversao && (float) $i['T008A_Quantidade_Comercial'] > 0 ? (float) $i['T008A_Quantidade_Comercial'] : (float) $i['T008_Quantidade'];
        $vUnCom = $conversao && (float) $i['T008A_Preco_Unitario_Comercial'] > 0 ? (float) $i['T008A_Preco_Unitario_Comercial']
            : (float) $i['T008_Valor_Preco_Sem_Desconto_Unitario'];
        $qTrib = (float) ($i['T008_Quantidade_Tributavel'] ?? 0) > 0 ? (float) $i['T008_Quantidade_Tributavel'] : (float) $i['T008_Quantidade'];
        $vUnTrib = (float) ($i['T008_Valor_Preco_Sem_Desconto_Unitario_Tributavel'] ?? 0) > 0
            ? (float) $i['T008_Valor_Preco_Sem_Desconto_Unitario_Tributavel'] : (float) $i['T008_Valor_Preco_Sem_Desconto_Unitario'];
        $unidade = mb_substr(trim((string) $i['T008_Unidade']), 0, 6);
        $mk->tagprod(self::std(array(
            'item' => $item,
            'cProd' => (string) $i['T008_Codigo_Produto'],
            'cEAN' => $gtin((string) $i['T008_Codigo_Barras']),
            'xProd' => mb_substr((string) $i['T008_Descricao_Produto'], 0, 120),
            'NCM' => str_replace('.', '', (string) $i['T008_Classificacao_Fiscal']),
            'CEST' => trim((string) $i['T008_Codigo_CEST']) ?: null,
            'indEscala' => trim((string) $i['T008_Indicador_Escala']) ?: null,
            'CNPJFab' => (string) $i['T008_Indicador_Escala'] === 'N' ? (self::digitos((string) $i['D001_CNPJ_Fabricante']) ?: null) : null,
            'cBenef' => trim((string) $i['T008_Codigo_Beneficio_Fiscal']) ?: null,
            'CFOP' => str_replace('.', '', (string) $i['T008_Codigo_CFOP']),
            'uCom' => $unidade,
            'qCom' => round($qCom, 4),
            'vUnCom' => round($vUnCom, 10),
            'vProd' => self::v($i['T008_Valor_Total_Preco_Sem_Desconto']),
            'cEANTrib' => $gtin((string) $i['T008_Codigo_Barras_Tributavel']),
            'uTrib' => mb_substr(trim((string) ($i['UnidadeTributavel'] ?? '')) ?: $unidade, 0, 6),
            'qTrib' => round($qTrib, 4),
            'vUnTrib' => round($vUnTrib, 10),
            'vFrete' => (float) $i['T008_Valor_Total_Frete'] > 0 ? self::v($i['T008_Valor_Total_Frete']) : null,
            'vSeg' => (float) $i['T008_Valor_Total_Seguro'] > 0 ? self::v($i['T008_Valor_Total_Seguro']) : null,
            'vDesc' => (float) $i['T008_Valor_Total_Desconto'] > 0 ? self::v($i['T008_Valor_Total_Desconto']) : null,
            'vOutro' => round((float) $i['T008_Valor_Total_Despesas_Acessorias'], 2) > 0 ? self::v($i['T008_Valor_Total_Despesas_Acessorias']) : null,
            'indTot' => 1,
            // Tabela do cAtivSN: 01 a 04 e 90, sempre com dois dígitos.
            'cAtivSN' => $tribSn && trim((string) ($i['T008A_Codigo_Atividade_SN'] ?? '')) !== ''
                ? str_pad(trim((string) $i['T008A_Codigo_Atividade_SN']), 2, '0', STR_PAD_LEFT) : null,
            'xPed' => trim((string) $i['T008_Numero_Pedido_Compra']) ?: null,
            'nItemPed' => trim((string) $i['T008_Item_Pedido_Compra']) ?: null,
            'nFCI' => trim((string) ($i['T008A_Ficha_Conteudo_Importacao'] ?? '')) ?: null,
            'vItem' => (string) ($i['T008A_Situacao_Tributaria_CBS_IBS'] ?? '') !== '' ? self::v($i['T008A_Valor_Total_Reforma'] ?? 0) : null,
        )));
        if (trim((string) ($i['T008A_Codigo_Beneficio_Credito_Presumido'] ?? '')) !== '') {
            $mk->taggCred(self::std(array('item' => $item, 'cCredPresumido' => (string) $i['T008A_Codigo_Beneficio_Credito_Presumido'],
                'pCredPresumido' => self::v($i['T008A_Percentual_Beneficio_Credito_Presumido'], 4),
                'vCredPresumido' => self::v($i['T008A_Valor_Beneficio_Credito_Presumido'] ?? 0))));
        }
    }

    /** O grupo do ICMS pelo D059_Id da nota (nfe4.class.php:2577-3925). */
    private static function icms(Make $mk, int $item, array $i, int $indIEDest, int $indFinal, string $tipo): ?string
    {
        $id = (int) $i['T008_D059_Id'];
        $orig = substr((string) $i['T008_Flag_Situacao_Tributaria'], 0, 1);
        $st = max(0.0, (float) $i['T008_ST_ICMS_Interno']);
        $desonera = trim((string) $i['T008_Motivo_Desoneracao_ICMS']) !== '';
        $base = array(
            'item' => $item, 'orig' => $orig,
            'modBC' => (string) $i['T008_Modalidade_ICMS'],
            'vBC' => self::v($i['T008_Valor_Base_ICMS_Impresso']),
            'pICMS' => self::v($i['T008_Aliquota_ICMS']),
            'vICMS' => self::v($i['T008_Valor_ICMS']),
            'pRedBC' => (float) $i['T008_Percentual_Reducao_ICMS'] > 0 ? self::v($i['T008_Percentual_Reducao_ICMS']) : null,
        );
        $fcp = (float) $i['T008_Valor_FCP'] > 0
            ? array('vBCFCP' => self::v($i['T008_Valor_Base_FCP']), 'pFCP' => self::v($i['T008_Percentual_FCP']), 'vFCP' => self::v($i['T008_Valor_FCP']))
            : array();
        $substituicao = array(
            'modBCST' => (string) $i['T008_Modalidade_ICMS_Substituicao'],
            'pMVAST' => (float) $i['T008_ST_VA'] > 0 ? self::v($i['T008_ST_VA']) : null,
            'pRedBCST' => (float) $i['T008_Percentual_Reducao_ICMS_ST'] > 0 ? self::v($i['T008_Percentual_Reducao_ICMS_ST']) : null,
            'vBCST' => self::v($i['T008_Valor_Base_ICMS_Substituicao']),
            'pICMSST' => self::v($st),
            'vICMSST' => self::v($i['T008_Valor_ICMS_Substituicao_Retencao']),
        );
        if ((float) $i['T008_Valor_FCP_ST'] > 0) {
            $substituicao += array('vBCFCPST' => self::v($i['T008_Valor_Base_FCP_ST']), 'pFCPST' => self::v($i['T008_Percentual_FCP']),
                'vFCPST' => self::v($i['T008_Valor_FCP_ST']));
        }
        $retido = array(
            'vBCSTRet' => self::v($i['T008_Valor_Base_ICMS_Substituicao_Retido']),
            'pST' => self::v($i['T008_Aliquota_ST_FCP']),
            'vICMSSubstituto' => self::v($i['T008_Valor_ICMS_Substituto']),
            'vICMSSTRet' => self::v($i['T008_Valor_ICMS_Substituicao_Retido']),
        );
        if ((float) $i['T008_Valor_FCP_Retido'] > 0) {
            $retido += array('vBCFCPSTRet' => self::v($i['T008_Valor_Base_FCP_Ret']), 'pFCPSTRet' => self::v($i['T008_Percentual_FCP']),
                'vFCPSTRet' => self::v($i['T008_Valor_FCP_Retido']));
        }
        $desoneracao = $desonera ? array(
            'vICMSDeson' => self::v($i['T008_Valor_ICMS_Desonerado']),
            'motDesICMS' => (string) $i['T008_Motivo_Desoneracao_ICMS'],
            'indDeduzDeson' => trim((string) $i['D006_Deduz_ICMS_Desonerado_Valor_Total']) !== ''
                ? ((string) $i['D006_Deduz_ICMS_Desonerado_Valor_Total'] === 'S' ? 1 : 0) : null,
        ) : array();

        if (isset(self::CSOSN[$id])) {
            $csosn = self::CSOSN[$id];
            $sn = array('item' => $item, 'orig' => $orig, 'CSOSN' => $csosn,
                'pCredSN' => self::v($i['T008_Aliquota_ICMS_Credito']), 'vCredICMSSN' => self::v($i['T008_Valor_ICMS_Credito']));
            $sn += match ($csosn) {
                '201', '202', '203' => $substituicao,
                '500' => $retido,
                '900' => $base + $substituicao,
                default => array(),
            };
            $mk->tagICMSSN(self::std($sn));
            return null;
        }
        if (!isset(self::CST_ICMS[$id])) {
            return 'O item ' . $i['T008_Codigo_Produto'] . ' está sem situação tributária do ICMS.';
        }
        $cst = self::CST_ICMS[$id];
        if ($id === 12 || $id === 14) {
            $mk->tagICMSPart(self::std($base + $substituicao + array('CST' => (string) $i['D059_Codigo_ST'],
                'pBCOp' => self::v($i['T008_Percentual_Base_Operacao_Propria']), 'UFST' => (string) $i['T008_UF_ICMS_Substituicao_Devido'])));
            return null;
        }
        if ($id === 13) {
            $mk->tagICMSST(self::std($retido + array('item' => $item, 'orig' => $orig, 'CST' => '41',
                'vBCSTDest' => self::v($i['T008_Valor_Base_ICMS_Substituicao_Destino']),
                'vICMSSTDest' => self::v($i['T008_Valor_ICMS_Substituicao_Destino']))));
            return null;
        }
        // O FCP próprio do 00 vai para contribuinte ou estrangeiro; o do 10 e do 20, só sem consumidor final.
        $fcpVai = match ($cst) {
            '00' => $indIEDest !== 9 || $tipo === 'I',
            '10', '20' => $indIEDest !== 9 && $indFinal !== 1,
            default => true,
        };
        if (!$fcpVai) {
            $fcp = array();
        }
        $dados = array('CST' => $cst) + match ($cst) {
            '00' => $base + array_diff_key($fcp, array('vBCFCP' => 1)),
            '10' => $base + $fcp + $substituicao,
            '20' => array_merge($base + $fcp + $desoneracao, array('pRedBC' => self::v($i['T008_Percentual_Reducao_ICMS']))),
            '30' => array('item' => $item, 'orig' => $orig) + $substituicao + $desoneracao,
            '40', '41', '50' => array('item' => $item, 'orig' => $orig, 'CST' => (string) $i['D059_Codigo_ST']) + $desoneracao,
            '51' => self::diferimento($i, $base) + $fcp,
            '60' => array('item' => $item, 'orig' => $orig) + $retido,
            '70' => array_merge($base + $fcp + $substituicao + $desoneracao, array('pRedBC' => self::v($i['T008_Percentual_Reducao_ICMS']))),
            default => $base + $fcp + ((float) $i['T008_Valor_ICMS_Substituicao_Retencao'] > 0 || (float) $i['T008_Valor_Base_ICMS_Substituicao'] > 0
                ? $substituicao : array()) + $desoneracao,
        };
        if ($cst === '00') {
            unset($dados['pRedBC']);
        }
        $mk->tagICMS(self::std($dados));
        return null;
    }

    /** O ICMS 51 (nfe4.class.php:2970-3030): a operação inteira, o percentual e o valor diferidos. */
    private static function diferimento(array $i, array $base): array
    {
        $operacao = (float) $i['T008_Valor_Base_ICMS_Sem_Reducao'] * (float) $i['T008_Aliquota_ICMS'] / 100;
        $diferido = $operacao - (float) $i['T008_Valor_ICMS'];
        return array_merge($base, array(
            'pRedBC' => (string) $i['D006_Flag_Destaca_Reducao_ICMS_XML'] === 'N' ? self::v(0) : self::v($i['T008_Percentual_Reducao_ICMS']),
            'cBenefRBC' => trim((string) ($i['T008A_Codigo_Beneficio_Reducao_Base_ICMS'] ?? '')) ?: null,
            'vICMSOp' => self::v($operacao),
            'pDif' => self::v($i['T008_Percentual_Reducao_ICMS']),
            // Negativo vira 0, como o legado (nfe4.class.php:3011-3014); o esquema não aceita valor negativo.
            'vICMSDif' => self::v(max(0.0, $diferido)),
        ));
    }

    private static function ipiPisCofins(Make $mk, int $item, array $i): void
    {
        $cstIpi = trim((string) $i['T008_Situacao_Tributaria_IPI']);
        if ($cstIpi !== '' && (string) $i['T008_Classificacao_Fiscal'] !== '00') {
            $tributado = in_array($cstIpi, array('00', '49', '50', '99'), true);
            $mk->tagIPI(self::std(array(
                'item' => $item,
                'cEnq' => trim((string) $i['T008_Codigo_Enq_Legal_IPI']) ?: '999',
                'CST' => $cstIpi,
                'vBC' => $tributado ? self::v($i['T008_Valor_Base_IPI']) : null,
                'pIPI' => $tributado ? self::v($i['T008_Aliquota_IPI']) : null,
                'vIPI' => $tributado ? self::v($i['T008_Valor_IPI']) : null,
            )));
        }
        foreach (array('PIS', 'COFINS') as $imposto) {
            $cst = str_pad(trim((string) $i['T008_Situacao_Tributaria_' . $imposto]), 2, '0', STR_PAD_LEFT);
            if ($cst === '00') {
                continue;
            }
            $dados = array('item' => $item, 'CST' => $cst);
            if (in_array($cst, array('01', '02', '05', '49', '50', '51', '52', '53', '54', '55', '56', '60', '61', '62', '63', '64', '65',
                '66', '67', '70', '71', '72', '73', '74', '75', '98', '99'), true)) {
                $dados += array('vBC' => self::v($i['T008_Valor_Base_' . $imposto]), 'p' . $imposto => self::v($i['T008_Aliquota_' . $imposto], 4),
                    'v' . $imposto => self::v($i['T008_Valor_' . $imposto]));
            } elseif ($cst === '03') {
                $dados += array('qBCProd' => round((float) $i['T008_Quantidade'], 4), 'vAliqProd' => 0, 'v' . $imposto => self::v($i['T008_Valor_' . $imposto]));
            }
            $imposto === 'PIS' ? $mk->tagPIS(self::std($dados)) : $mk->tagCOFINS(self::std($dados));
        }
    }

    /** O grupo IBSCBS (nfe4.class.php:4488-4730). */
    private static function ibsCbs(Make $mk, int $item, array $i, ReformaTributaria $rt, bool $semGrupoRegular = false): void
    {
        $cst = trim((string) ($i['T008A_Situacao_Tributaria_CBS_IBS'] ?? ''));
        $classe = trim((string) ($i['T008A_Classificacao_Tributaria_CBS_IBS'] ?? ''));
        if ($cst === '' || $classe === '') {
            return;
        }
        $dados = array('item' => $item, 'CST' => $cst, 'cClassTrib' => $classe);
        $grupo = $rt->indicadorDaCst($cst, 'ind_gIBSCBS') && !$semGrupoRegular;
        if ($grupo) {
            $dif = static fn (string $sufixo, string $grupo): array => (float) ($i['T008A_Percentual_Diferimento_' . $sufixo] ?? 0) > 0
                ? array($grupo . '_pDif' => self::v($i['T008A_Percentual_Diferimento_' . $sufixo], 4), $grupo . '_vDif' => self::v($i['T008A_Valor_Diferimento_' . $sufixo]))
                : array();
            $red = static fn (string $sufixo, string $grupo): array => (float) ($i['T008A_Percentual_Reducao_' . $sufixo] ?? 0) > 0
                ? array($grupo . '_pRedAliq' => self::v($i['T008A_Percentual_Reducao_' . $sufixo], 4), $grupo . '_pAliqEfet' => self::v($i['T008A_Aliquota_' . $sufixo . '_Efetiva'], 4))
                : array();
            $dados += array(
                'vBC' => self::v($i['T008A_Valor_Base_CBS_IBS']),
                'gIBSUF_pIBSUF' => self::v($i['T008A_Aliquota_IBS_UF'], 4), 'gIBSUF_vIBSUF' => self::v($i['T008A_Valor_IBS_UF']),
                'gIBSMun_pIBSMun' => self::v($i['T008A_Aliquota_IBS_Municipal'], 4), 'gIBSMun_vIBSMun' => self::v($i['T008A_Valor_IBS_Municipal']),
                'vIBS' => self::v($i['T008A_Valor_IBS']),
                'gCBS_pCBS' => self::v($i['T008A_Aliquota_CBS'], 4), 'gCBS_vCBS' => self::v($i['T008A_Valor_CBS']),
            ) + $dif('IBS_UF', 'gIBSUF') + $red('IBS_UF', 'gIBSUF') + $dif('IBS_Municipal', 'gIBSMun') + $red('IBS_Municipal', 'gIBSMun')
                + $dif('CBS', 'gCBS') + $red('CBS', 'gCBS');
        }
        $mk->tagIBSCBS(self::std($dados));
        if ($grupo && $rt->indicadorDaClassificacao($classe, 'ind_gTribRegular')) {
            $mk->tagIBSCBSTribRegular(self::std(array(
                'item' => $item,
                'CSTReg' => (string) $i['T008A_Situacao_Tributaria_CBS_IBS_Regular'],
                'cClassTribReg' => (string) $i['T008A_Classificacao_Tributaria_CBS_IBS_Regular'],
                'pAliqEfetRegIBSUF' => self::v($i['T008A_Aliquota_IBS_UF_Efetiva_Regular'], 4), 'vTribRegIBSUF' => self::v($i['T008A_Valor_IBS_UF_Regular']),
                'pAliqEfetRegIBSMun' => self::v($i['T008A_Aliquota_IBS_Municipal_Efetiva_Regular'], 4), 'vTribRegIBSMun' => self::v($i['T008A_Valor_IBS_Municipal_Regular']),
                'pAliqEfetRegCBS' => self::v($i['T008A_Aliquota_CBS_Efetiva_Regular'], 4), 'vTribRegCBS' => self::v($i['T008A_Valor_CBS_Regular']),
            )));
        } elseif ($rt->indicadorDaCst($cst, 'ind_gTransfCred')) {
            $mk->taggTransfCred(self::std(array('item' => $item, 'vIBS' => self::v($i['T008A_Valor_IBS_Transferido'] ?? 0),
                'vCBS' => self::v($i['T008A_Valor_CBS_Transferido'] ?? 0))));
        }
    }

    /**
     * O grupo gTribSN do item (NT 2026.005): CRT 1 leva IBS e CBS do Simples; CRT 2 só a CBS. Não vai
     * na CST 620 nem sem alíquota do Simples (a rotina da reforma deixa NULL).
     */
    private static function tribSimples(Make $mk, int $item, array $i, int $crt): void
    {
        $cst = trim((string) ($i['T008A_Situacao_Tributaria_CBS_IBS'] ?? ''));
        if ($cst === '' || $cst === '620' || ($i['T008A_Aliquota_CBS_SN'] ?? null) === null) {
            return;
        }
        $mk->taggTribSN(self::std(array(
            'item' => $item,
            'pIBSSN' => $crt === 1 ? self::v($i['T008A_Aliquota_IBS_SN'] ?? 0, 4) : null,
            'vIBSSN' => $crt === 1 ? self::v($i['T008A_Valor_IBS_SN'] ?? 0) : null,
            'pCBSSN' => self::v($i['T008A_Aliquota_CBS_SN'], 4),
            'vCBSSN' => self::v($i['T008A_Valor_CBS_SN'] ?? 0),
        )));
    }

    private static function transporte(Make $mk, array $n): void
    {
        $mk->tagtransp(self::std(array('modFrete' => (int) $n['T007_Flag_Frete'])));
        $nome = trim((string) $n['T007_Nome_Transportadora']);
        if ($nome !== '') {
            $doc = self::digitos((string) $n['T007_Transportadora_CNPJ']);
            $mk->tagtransporta(self::std(array(
                'CNPJ' => strlen($doc) === 14 ? $doc : null,
                'CPF' => strlen($doc) === 11 ? $doc : null,
                'xNome' => mb_substr($nome, 0, 60),
                'IE' => self::digitos((string) $n['T007_Transportadora_Inscricao_Estadual']) ?: null,
                'xEnder' => mb_substr(trim((string) $n['T007_Transportadora_Endereco']), 0, 60) ?: null,
                'xMun' => trim((string) $n['T007_Transportadora_Cidade']) ?: null,
                'UF' => trim((string) $n['T007_Transportadora_Estado']) ?: null,
            )));
        }
        $placa = strtoupper(str_replace(array('-', ' '), '', (string) $n['T007_Transportadora_Placa_Veiculo']));
        if ($placa !== '') {
            $mk->tagveicTransp(self::std(array('placa' => $placa, 'UF' => (string) $n['T007_Estado_Veiculo'])));
        }
        $volumes = (int) $n['T007_Quantidade_Volumes'];
        if ($volumes > 0 || trim((string) $n['T007_Especie']) !== '' || (float) $n['T007_Peso_Bruto'] > 0 || (float) $n['T007_Peso_Liquido'] > 0) {
            $mk->tagvol(self::std(array(
                'item' => 1,
                'qVol' => $volumes > 0 ? $volumes : null,
                'esp' => trim((string) $n['T007_Especie']) ?: null,
                'marca' => trim((string) $n['T007_Marca']) ?: null,
                'nVol' => trim((string) $n['T007_Numero_Caixas']) ?: null,
                'pesoL' => (float) $n['T007_Peso_Liquido'] > 0 ? round((float) $n['T007_Peso_Liquido'], 3) : null,
                'pesoB' => (float) $n['T007_Peso_Bruto'] > 0 ? round((float) $n['T007_Peso_Bruto'], 3) : null,
            )));
        }
    }

    /**
     * Fatura, duplicatas e pagamento (nfe4.class.php:5395-5750): os títulos da nota (T002), ou as
     * parcelas (T118) quando não há título. Uma parcela só, vencendo no dia da emissão, não vira
     * duplicata (NT 2025.001). Sem parcela nenhuma, o pagamento é "90 - sem pagamento".
     */
    private static function cobrancaEPagamento(Conexao $banco, Make $mk, string $nota, array $n): ?string
    {
        $titulos = $banco->consultar(
            'SELECT T002_Numero_Parcela AS Parcela, T002_Data_Vencimento AS Vencimento, T002_Valor_Duplicata AS Valor,'
            . ' D027_Portador, D027_Flag_Tipo, D027_Tipo_Forma_Pagamento_NFCE, D027_Codigo_Bandeira_NFCE, D027_Cnpj_Instituicao_Pagamento,'
            . ' D027_Cnpj_Intermediador_Transacao, D027_Id_Usuario_Intermediador_Transacao'
            . " FROM T002 LEFT JOIN D027 ON D027_Id = T002_D027_Id WHERE T002_T007_Id = ? AND T002_Flag_Cancelada != 'S'"
            . ' AND (T002_T002_Id_Agrupado <= 0 OR T002_T002_Id_Agrupado IS NULL) ORDER BY T002_Numero_Parcela',
            array($nota)
        );
        if ($titulos === false) {
            return self::FALHA;
        }
        if ($titulos === array()) {
            $titulos = $banco->consultar(
                'SELECT T118_Numero_Parcela AS Parcela, T118_Data_Vencimento AS Vencimento, T118_Valor_Parcela AS Valor,'
                . ' D027_Portador, D027_Flag_Tipo, D027_Tipo_Forma_Pagamento_NFCE, D027_Codigo_Bandeira_NFCE, D027_Cnpj_Instituicao_Pagamento,'
                . ' D027_Cnpj_Intermediador_Transacao, D027_Id_Usuario_Intermediador_Transacao'
                . ' FROM T118 LEFT JOIN D027 ON D027_Id = T118_D027_Id WHERE T118_T007_Id = ? ORDER BY T118_Numero_Parcela',
                array($nota)
            );
            if ($titulos === false) {
                return self::FALHA;
            }
        }
        $comValor = array_values(array_filter($titulos, static fn (array $t): bool => (float) $t['Valor'] > 0));
        $duplicatas = array_values(array_filter($comValor, static fn (array $t): bool => !(count($comValor) === 1 && (string) $t['Vencimento'] === (string) $n['T007_Data_Emissao'])));
        if ($comValor !== array()) {
            // Com o total da Reforma como valor comercial, a fatura vale o total RT (como as parcelas).
            $totalFatura = (string) ($n['T007A_Flag_Usar_Total_Reforma'] ?? '') === 'S' && (float) ($n['T007A_Valor_Total_Reforma'] ?? 0) > 0
                ? $n['T007A_Valor_Total_Reforma'] : $n['T007_Valor_Total'];
            $mk->tagfat(self::std(array('nFat' => (string) $n['T007_Numero_Nota_Fiscal'], 'vOrig' => self::v($totalFatura),
                'vDesc' => 0, 'vLiq' => self::v($totalFatura))));
            foreach ($duplicatas as $t) {
                $mk->tagdup(self::std(array('nDup' => str_pad((string) (int) $t['Parcela'], 3, '0', STR_PAD_LEFT),
                    'dVenc' => (string) $t['Vencimento'], 'vDup' => self::v($t['Valor']))));
            }
        }
        $mk->tagpag(self::std(array('vTroco' => null)));
        if ($titulos === array()) {
            $mk->tagdetPag(self::std(array('tPag' => '90', 'vPag' => 0)));
            return null;
        }
        $intermediador = null;
        foreach ($titulos as $t) {
            $forma = str_pad(trim((string) $t['D027_Tipo_Forma_Pagamento_NFCE']), 2, '0', STR_PAD_LEFT);
            if ($forma === '00') {
                $forma = '15';
            }
            $cartao = in_array($forma, array('03', '04', '17'), true);
            $mk->tagdetPag(self::std(array(
                'tPag' => $forma,
                'xPag' => $forma === '99' ? mb_substr((string) $t['D027_Portador'], 0, 60) : null,
                'vPag' => $forma === '90' ? 0 : self::v($t['Valor']),
                'tpIntegra' => $cartao ? 2 : null,
                'CNPJ' => $cartao ? (self::digitos((string) $t['D027_Cnpj_Instituicao_Pagamento']) ?: null) : null,
                'tBand' => $cartao ? (trim((string) $t['D027_Codigo_Bandeira_NFCE']) ?: null) : null,
            )));
            if (trim((string) $t['D027_Cnpj_Intermediador_Transacao']) !== '') {
                $intermediador = $t;
            }
        }
        if ((string) $n['T007_Flag_Intermediador_Transacao'] === '1' && $intermediador !== null) {
            $mk->tagIntermed(self::std(array('CNPJ' => self::digitos((string) $intermediador['D027_Cnpj_Intermediador_Transacao']),
                'idCadIntTran' => (string) $intermediador['D027_Id_Usuario_Intermediador_Transacao'])));
        }
        return null;
    }

    private static function std(array $dados): stdClass
    {
        return (object) $dados;
    }

    private static function v(mixed $valor, int $casas = 2): float
    {
        return round((float) $valor, $casas);
    }

    private static function digitos(string $texto): string
    {
        return (string) preg_replace('/\D/', '', $texto);
    }

    private static function vazio(string $data): bool
    {
        return trim($data) === '' || str_starts_with($data, '0000');
    }
}
