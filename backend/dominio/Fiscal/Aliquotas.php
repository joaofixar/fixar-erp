<?php

namespace Fx\Dominio\Fiscal;

/**
 * Os impostos de um item de venda: ICMS, ST e MVA, FCP, IPI, PIS/COFINS, IRPJ/CSLL, CST, partilha,
 * IBPT e a CBS/IBS da Reforma. Reescrito do VEN001::retornaAliquotas (VEN001.php:10380-11478), que
 * não é chamado (ADR 0021). Aqui é só a conta: quem lê o banco monta os dados (ImpostosDoItem).
 *
 * As chaves do resultado são as do legado (Aliquota_ICMS, ST_VA...), para a gravação e a
 * comparação com o legado lerem do mesmo jeito.
 */
final class Aliquotas
{
    /**
     * @param array<string, mixed> $cab o cabeçalho: cliente (D024_*), UF (D018_UF), tabela de ICMS
     *   da UF (D053_*), empresa (C004_*), crédito (T134_ICMS), ACP, comissão e a UF de entrega
     *   (entrega_UF, entrega_ICMS_Interno) quando há endereço de entrega
     * @param array<string, mixed> $cfop a linha da D006 com D059_Codigo_ST e as D088
     * @param array<string, mixed> $produto D009/D049/D001/D005/D149 e Aliquota_IPI/Percentual_Reducao_IPI
     *   (da função D009_IPI_3 do banco)
     * @param string $origem a origem da mercadoria que vale para o item
     * @param array<string, mixed>|null $ibpt a linha da D165 (UF do cliente e NCM)
     * @param Trilha|null $trilha recebe, imposto por imposto, de onde veio cada número (simulador)
     * @return array<string, mixed>
     */
    public static function calcular(array $cab, array $cfop, array $produto, string $origem, ?array $ibpt, ?Trilha $trilha = null): array
    {
        $t = $trilha ?? new Trilha();
        $acp = (string) ($cab['acp'] ?? '');
        $uf = (string) ($cab['D018_UF'] ?? '');
        $regras = (string) ($produto['D149_Regras_MVA'] ?? '');
        $contribuinte = (string) ($cab['D024_Flag_Contribuinte'] ?? '');
        $crt = (string) ($cab['D024_Codigo_Regime_Tributario'] ?? '');
        $isentoIcmsCfop = (string) ($cfop['D006_Flag_Isento_ICMS'] ?? '');

        $dadosIcms = $cab + $cfop + $produto;
        $normal = Icms::calcular($dadosIcms, $origem, $acp, false);
        $oculto = Icms::calcular($dadosIcms, $origem, $acp, true);
        $aliquotaIcms = $normal['aliquota'];
        $reducaoIcms = $normal['reducao'];
        $aliquotaOculto = $oculto['aliquota'];
        $t->anota('ICMS', $normal['fonte'] . ': ' . self::pct($aliquotaIcms) . ($reducaoIcms > 0 ? ', redução de ' . self::pct($reducaoIcms) . ' na base' : ''));

        $aliquotaIpi = (float) ($produto['Aliquota_IPI'] ?? 0);
        $reducaoAliquotaIpi = (float) ($cfop['D006_Reducao_Aliquota_IPI'] ?? 0);
        $va = (float) ($produto['D149_Valor_VA'] ?? 0);
        $interno = (float) ($cab['D053_ST_ICMS_Interno'] ?? 0);
        $interestadual = (float) ($cab['D053_ST_ICMS_Inter_Estadual'] ?? 0);

        // O ICMS interno da UF de entrega, quando a CFOP manda usar a dela no DIFAL (VEN001.php:10837).
        if (isset($cab['entrega_UF']) && (string) ($cfop['D006_Flag_Endereco_Aliquota_Icms_Interno_Difal'] ?? '') === 'E'
            && (float) ($cfop['D006_Percentual_Partilha_ICMS_Destino'] ?? 0) > 0 && $uf !== (string) $cab['entrega_UF']) {
            $interno = (float) ($cab['entrega_ICMS_Interno'] ?? 0);
            $t->anota('DIFAL', 'interna da UF de entrega ' . $cab['entrega_UF'] . ' (a CFOP manda usar o endereço de entrega): ' . self::pct($interno));
        }

        // Sem interestadual na tabela da UF, vale a alíquota da operação (VEN001.php:10861).
        if ($interestadual <= 0) {
            $inscricao = (string) ($cab['D024_Inscricao_Estadual'] ?? '');
            $semInscricao = $inscricao === '' || $inscricao === 'ISENTO' || (string) ($cab['D024_Flag_Pessoa_Fisica_Juridica'] ?? '') === 'F';
            $importado = in_array($origem, array('1', '2', '3', '8'), true)
                && (string) ($cab['D024_D018_Id'] ?? '') !== (string) ($cab['C004_D018_Id'] ?? '')
                && $isentoIcmsCfop !== 'S';
            if ($importado) {
                $coluna = $semInscricao ? 'D053_Aliquota_ICMS_Importado' : 'D053_Aliquota_ICMS_Importado_2';
            } else {
                $coluna = $semInscricao ? 'D053_Aliquota_ICMS_1' : 'D053_Aliquota_ICMS_2';
            }
            $interestadual = (float) ($cab[$coluna] ?? 0);
            $t->anota('ST', 'sem interestadual de ST na UF (D053_ST_ICMS_Inter_Estadual), vale a da operação (' . $coluna . '): ' . self::pct($interestadual));
        }

        // As exceções da NCM por UF (VEN001.php:10891-11117).
        if (trim($regras) !== '') {
            $antes = array('va' => $va, 'icms' => $aliquotaIcms, 'ie' => $interestadual, 'int' => $interno, 'ipi' => $aliquotaIpi);
            $va = RegrasDaNcm::valor($regras, array('MVA', 'MVAA'), $uf) ?? $va;
            $va = RegrasDaNcm::valor($regras, array('MVACRT' . $crt, 'MVAA'), $uf) ?? $va;
            if ($aliquotaIcms > 0) {
                $aliquotaIcms = RegrasDaNcm::valor($regras, array('ICM', 'ICMS'), $uf) ?? $aliquotaIcms;
            }
            $interestadual = RegrasDaNcm::valor($regras, array('ICMIE', 'ICMSIE'), $uf) ?? $interestadual;
            $interno = RegrasDaNcm::valor($regras, array('ICMINT', 'ICMSINT'), $uf) ?? $interno;
            if ($aliquotaIcms > 0) {
                $aliquotaIcms = RegrasDaNcm::valor($regras, array('ICM' . $contribuinte, 'ICMS' . $contribuinte), $uf) ?? $aliquotaIcms;
            }
            $interestadual = RegrasDaNcm::valor($regras, array('ICMIE' . $contribuinte, 'ICMSIE' . $contribuinte), $uf) ?? $interestadual;
            $interno = RegrasDaNcm::valor($regras, array('ICMINT' . $contribuinte, 'ICMSINT' . $contribuinte), $uf) ?? $interno;
            if ($aliquotaIpi > 0) {
                $reducaoAliquotaIpi = RegrasDaNcm::valor($regras, array('REDIPIALI'), $uf) ?? $reducaoAliquotaIpi;
                $aliquotaIpi = RegrasDaNcm::valor($regras, array('IPI'), $uf) ?? $aliquotaIpi;
            }
            if (in_array($origem, array('1', '2', '3'), true)
                && (string) ($cab['D024_D018_Id'] ?? '') !== (string) ($cab['C004_D018_Id'] ?? '')
                && $isentoIcmsCfop !== 'S') {
                if ($aliquotaIcms > 0) {
                    $importada = RegrasDaNcm::valor($regras, array('ICMIMP', 'ICMSIMP'), $uf);
                    if ($importada !== null) {
                        $aliquotaIcms = $importada;
                        $interestadual = $importada;
                    }
                    $aliquotaOculto = $aliquotaIcms;
                }
                $va = RegrasDaNcm::valor($regras, array('MVAIMP', 'MVAAIMP'), $uf) ?? $va;
            }
            $trocas = array('icms' => array('ICMS', 'alíquota'), 'ie' => array('ST', 'interestadual'), 'int' => array('ST', 'interna'),
                'va' => array('ST', 'MVA original'), 'ipi' => array('IPI', 'alíquota'));
            $depois = array('va' => $va, 'icms' => $aliquotaIcms, 'ie' => $interestadual, 'int' => $interno, 'ipi' => $aliquotaIpi);
            foreach ($trocas as $chave => [$imposto, $nome]) {
                if (abs($depois[$chave] - $antes[$chave]) > 0.00001) {
                    $t->anota($imposto, 'exceção da NCM para ' . $uf . ' no texto D149_Regras_MVA troca a ' . $nome . ' de ' . self::pct($antes[$chave]) . ' para ' . self::pct($depois[$chave]));
                }
            }
        }

        // FCP: só com a CFOP que calcula (VEN001.php:11122).
        $fcp = (float) ($cab['D053_Percentual_FCP'] ?? 0);
        if (($cfop['D006_Flag_Calcula_FCP'] ?? '') === 'S' || ($cfop['D006_Flag_Calcula_FCP_ST'] ?? '') === 'S' || ($cfop['D006_Flag_Calcula_FCP_Retido'] ?? '') === 'S') {
            if ((float) ($cfop['D006_Percentual_FCP'] ?? 0) > 0) {
                $fcp = (float) $cfop['D006_Percentual_FCP'];
            }
        } else {
            $fcp = 0.0;
        }
        $t->anota('FCP', $fcp > 0 ? 'a CFOP calcula FCP: ' . self::pct($fcp) . ((float) ($cfop['D006_Percentual_FCP'] ?? 0) > 0 ? ' (D006_Percentual_FCP)' : ' (D053_Percentual_FCP da UF)')
            : 'sem FCP: a CFOP não calcula (D006_Flag_Calcula_FCP / _ST / _Retido)');

        // As alíquotas de ST da CFOP mandam; o MVA ajustado usa as "_MVA" (VEN001.php:11133-11175).
        if ((float) ($cfop['D006_ST_ICMS_Inter_Estadual'] ?? 0) > 0) {
            $interestadual = (float) $cfop['D006_ST_ICMS_Inter_Estadual'];
        }
        if ((float) ($cfop['D006_ST_ICMS_Interno'] ?? 0) > 0) {
            $interno = (float) $cfop['D006_ST_ICMS_Interno'];
        }
        if (($cfop['D006_Somar_FCP_ICMS_Interno'] ?? '') === 'S') {
            $interno += $fcp;
        }
        $interestadualMva = (float) ($cfop['D006_ST_ICMS_Inter_Estadual_MVA'] ?? 0) > 0 ? (float) $cfop['D006_ST_ICMS_Inter_Estadual_MVA'] : $interestadual;
        $internoMva = (float) ($cfop['D006_ST_ICMS_Interno_MVA'] ?? 0) > 0 ? (float) $cfop['D006_ST_ICMS_Interno_MVA'] : $interno;
        if ((float) ($cfop['D006_ST_MVA'] ?? 0) > 0) {
            $va = (float) $cfop['D006_ST_MVA'];
        }
        if ($va > 0 && ($cfop['D006_Flag_Ajustar_MVA'] ?? '') !== 'N' && ($cab['D053_Flag_Ajusta_MVA'] ?? '') !== 'N' && $internoMva < 100) {
            $va = ((1 + $va / 100) * ((1 - $interestadualMva / 100) / (1 - $internoMva / 100)) - 1) * 100;
        }
        if (($cfop['D006_Flag_ST_VA'] ?? '') === 'N') {
            $va = 0.0;
        }
        $stNaNcm = (string) ($produto['D149_Flag_ST'] ?? '');
        $stNaCfop = ($cfop['D006_Flag_Substituicao_Tributaria'] ?? '') === 'S';
        if (($acp !== '1' && $acp !== '6') || !$stNaCfop) {
            $stNaNcm = 'N';
            $va = 0.0;
        }
        $flagSt = $stNaCfop && $stNaNcm === 'S' ? 'S' : 'N';
        if ((float) ($cfop['D006_Reducao_MVA'] ?? 0) > 0) {
            $va = $va * ((100 - (float) $cfop['D006_Reducao_MVA']) / 100);
        }
        if ($flagSt === 'S') {
            $t->anota('ST', 'tem ST: a CFOP pede (D006_Flag_Substituicao_Tributaria) e a NCM tem (D149_Flag_ST); MVA ' . self::pct($va)
                . ', interestadual ' . self::pct($interestadual) . ', interna ' . self::pct($interno));
        } else {
            $t->anota('ST', match (true) {
                $acp !== '1' && $acp !== '6' => 'sem ST: o documento não é NF-e nem pedido comum (ACP ' . $acp . ')',
                !$stNaCfop => 'sem ST: a CFOP não pede substituição (D006_Flag_Substituicao_Tributaria)',
                default => 'sem ST: a NCM não tem ST na empresa (D149_Flag_ST)',
            });
        }
        $t->anota('DIFAL', 'interna usada no DIFAL/ST: ' . self::pct($interno) . ((float) ($cfop['D006_ST_ICMS_Interno'] ?? 0) > 0 ? ' (da CFOP, D006_ST_ICMS_Interno)' : ' (da UF, D053_ST_ICMS_Interno)'));

        // CST do ICMS: a origem e o código da situação tributária da CFOP (VEN001.php:11201).
        $codigoSt = (string) ($cfop['D059_Codigo_ST'] ?? '');
        if ($origem !== '') {
            $cst = $origem . $codigoSt;
        } elseif (($produto['D049_Flag_Nacional_Importado'] ?? '') !== '' && ($produto['D049_Flag_Nacional_Importado'] ?? null) !== null) {
            $cst = ($produto['D049_Flag_Nacional_Importado'] === 'N' ? '0' : '1') . $codigoSt;
        } elseif (($produto['D001_Flag_Tipo'] ?? '') !== '' && ($produto['D001_Flag_Tipo'] ?? null) !== null) {
            $cst = ($produto['D001_Flag_Tipo'] === 'PRODUZIDO' ? '1' : '0') . $codigoSt;
        } else {
            $cst = '0' . $codigoSt;
        }
        if ($isentoIcmsCfop === 'D' && in_array((string) ($cfop['D006_D059_Id'] ?? ''), array('5', '6', '7'), true)) {
            $aliquotaIcms = 0.0;
        }
        $t->anota('ICMS', 'CST ' . $cst . ' = origem ' . ($origem !== '' ? $origem : '(do cadastro)') . ' + situação ' . $codigoSt . ' da CFOP (D059)');
        $credito = (float) ($cab['T134_ICMS'] ?? 0);
        if (($cfop['D006_Flag_Isento_ICMS_Credito'] ?? '') === 'S' && $credito > 0) {
            $credito = 0.0;
        }

        // PIS/COFINS e IRPJ/CSLL: a NCM manda, depois a CFOP, depois a empresa (VEN001.php:11228).
        $pis = self::primeiroPositivo($produto['D149_Aliquota_PIS'] ?? 0, $cfop['D006_Aliquota_PIS'] ?? 0, $cab['C004_Percentual_PIS'] ?? 0);
        $cofins = self::primeiroPositivo($produto['D149_Aliquota_COFINS'] ?? 0, $cfop['D006_Aliquota_COFINS'] ?? 0, $cab['C004_Percentual_COFINS'] ?? 0);
        $irpj = self::primeiroPositivo($produto['D149_Aliquota_IRPJ'] ?? 0, $cab['C004_Percentual_IRPJ'] ?? 0);
        $csll = self::primeiroPositivo($produto['D149_Aliquota_CSLL'] ?? 0, $cab['C004_Percentual_CSLL'] ?? 0);
        $transparencia = self::primeiroPositivo($produto['D149_Percentual_Trib_Transparencia'] ?? 0, $cfop['D006_Percentual_Trib_Transparencia'] ?? 0, 0);

        $t->anota('PIS', 'alíquota ' . self::pct($pis) . ' ' . self::origemDe(array('NCM na empresa (D149_Aliquota_PIS)' => $produto['D149_Aliquota_PIS'] ?? 0,
            'CFOP (D006_Aliquota_PIS)' => $cfop['D006_Aliquota_PIS'] ?? 0, 'empresa (C004_Percentual_PIS)' => $cab['C004_Percentual_PIS'] ?? 0)));
        $t->anota('COFINS', 'alíquota ' . self::pct($cofins) . ' ' . self::origemDe(array('NCM na empresa (D149_Aliquota_COFINS)' => $produto['D149_Aliquota_COFINS'] ?? 0,
            'CFOP (D006_Aliquota_COFINS)' => $cfop['D006_Aliquota_COFINS'] ?? 0, 'empresa (C004_Percentual_COFINS)' => $cab['C004_Percentual_COFINS'] ?? 0)));
        $t->anota('IPI', 'alíquota da NCM pela função D009_IPI_3 (produto, cliente, CFOP): ' . self::pct((float) ($produto['Aliquota_IPI'] ?? 0)));

        // CST do IPI: na venda a da NCM; sem alíquota, a "sem alíquota" da CFOP (VEN001.php:11263).
        $cstIpi = (string) ($cfop['D088_Codigo_ST'] ?? '');
        if (($cfop['D006_Flag_Venda_Compra_Outros'] ?? '') === 'V' && (int) ($produto['D088_Id'] ?? 0) > 0) {
            $cstIpi = (string) ($produto['D088_Codigo_ST'] ?? '');
        } elseif ($aliquotaIpi <= 0 && (int) ($cfop['D006_D088_Id_Sem_Aliquota'] ?? 0) > 0) {
            $cstIpi = (string) ($cfop['D088_Codigo_ST_Sem_Aliquota'] ?? '');
        }
        if ($aliquotaIpi > 0 && $reducaoAliquotaIpi > 0) {
            $aliquotaIpi = $aliquotaIpi * ((100 - $reducaoAliquotaIpi) / 100);
            $t->anota('IPI', 'redução de ' . self::pct($reducaoAliquotaIpi) . ' na alíquota (D006_Reducao_Aliquota_IPI ou REDIPIALI da NCM): ' . self::pct($aliquotaIpi));
        }
        $t->anota('IPI', 'CST ' . ($cstIpi !== '' ? $cstIpi : '(vazia)') . (($cfop['D006_Flag_Venda_Compra_Outros'] ?? '') === 'V' && (int) ($produto['D088_Id'] ?? 0) > 0
            ? ' da NCM na empresa (D149_D088_Id)' : ' da CFOP (D006_D088_Id' . ($aliquotaIpi <= 0 && (int) ($cfop['D006_D088_Id_Sem_Aliquota'] ?? 0) > 0 ? '_Sem_Aliquota' : '') . ')'));

        // IBPT (lei da transparência, D165): nacional para as origens 0, 3, 4, 5 e 8.
        $federal = (float) ($ibpt[in_array($origem, array('0', '3', '4', '5', '8'), true) ? 'D165_Percentual_Trib_Federal_Nacional' : 'D165_Percentual_Trib_Federal_Importado'] ?? 0);
        $estadual = (float) ($ibpt['D165_Percentual_Trib_Estadual'] ?? 0);
        $municipal = (float) ($ibpt['D165_Percentual_Trib_Municipal'] ?? 0);

        // Na venda, isenção e CST de PIS/COFINS da NCM têm preferência (chamado 34796, VEN001.php:11283).
        $isentoPis = (string) ($cfop['D006_Flag_Isento_PIS'] ?? '');
        $cstPis = (string) ($cfop['D006_Situacao_Tributaria_PIS'] ?? '');
        $isentoCofins = (string) ($cfop['D006_Flag_Isento_COFINS'] ?? '');
        $cstCofins = (string) ($cfop['D006_Situacao_Tributaria_COFINS'] ?? '');
        if (($cfop['D006_Flag_Venda_Compra_Outros'] ?? '') === 'V') {
            $isentoPis = self::preenchido($produto['D149_Flag_Isento_PIS'] ?? '', $isentoPis);
            $cstPis = self::preenchido($produto['D149_Situacao_Tributaria_PIS'] ?? '', $cstPis);
            $isentoCofins = self::preenchido($produto['D149_Flag_Isento_COFINS'] ?? '', $isentoCofins);
            $cstCofins = self::preenchido($produto['D149_Situacao_Tributaria_COFINS'] ?? '', $cstCofins);
        }
        $reducaoPis = $isentoPis === 'S' ? 0.0 : (float) ($cfop['D006_Percentual_Reducao_PIS'] ?? 0);
        $reducaoCofins = $isentoCofins === 'S' ? 0.0 : (float) ($cfop['D006_Percentual_Reducao_COFINS'] ?? 0);

        $t->anota('PIS', 'CST ' . $cstPis . ($isentoPis === 'S' ? ', isento' : '') . (trim((string) ($produto['D149_Situacao_Tributaria_PIS'] ?? '')) !== '' && ($cfop['D006_Flag_Venda_Compra_Outros'] ?? '') === 'V' ? ' (da NCM, D149)' : ' (da CFOP, D006)'));
        $t->anota('COFINS', 'CST ' . $cstCofins . ($isentoCofins === 'S' ? ', isento' : '') . (trim((string) ($produto['D149_Situacao_Tributaria_COFINS'] ?? '')) !== '' && ($cfop['D006_Flag_Venda_Compra_Outros'] ?? '') === 'V' ? ' (da NCM, D149)' : ' (da CFOP, D006)'));
        if ($ibpt !== null) {
            $t->anota('IBPT', 'tabela da transparência (D165) para ' . $uf . ': federal ' . self::pct($federal) . ', estadual ' . self::pct($estadual) . ', municipal ' . self::pct($municipal));
        }

        $ufDevido = (string) ($cfop['D006_UF_ICMS_Substituicao_Devido'] ?? '');
        if ($ufDevido === 'VD') {
            $ufDevido = $uf;
        }

        $resultado = array(
            'D005_Id' => (string) ($produto['D005_Id'] ?? ''),
            'D149_Id' => (string) ($produto['D149_Id'] ?? ''),
            'Classificacao_Fiscal' => (string) ($produto['D005_Classificacao_Fiscal'] ?? ''),
            'Aliquota_IPI' => $aliquotaIpi,
            'Aliquota_ICMS' => $aliquotaIcms,
            'Aliquota_ICMS_Oculto' => $aliquotaOculto,
            'Percentual_Reducao_ICMS' => $reducaoIcms,
            'Percentual_Reducao_ICMS_Oculto' => $oculto['reducao'],
            'Percentual_Reducao_ICMS_ST' => (float) ($cfop['D006_ST_ICMS_Interno_Reducao'] ?? 0),
            'ST_VA' => $va,
            'Flag_ST' => $flagSt,
            'Flag_Situacao_Tributaria' => $cst,
            'ICMS_Inter_Estadual' => $interestadual,
            'ST_ICMS_Interno' => $interno,
            'ST_ICMS_Inter_Estadual_MVA' => (float) ($cfop['D006_ST_ICMS_Inter_Estadual_MVA'] ?? 0),
            'ST_ICMS_Interno_MVA' => (float) ($cfop['D006_ST_ICMS_Interno_MVA'] ?? 0),
            'Flag_Isento_PIS' => $isentoPis,
            'Aliquota_PIS' => $pis,
            'Percentual_Reducao_PIS' => $reducaoPis,
            'Situacao_Tributaria_PIS' => $cstPis,
            'Flag_Isento_COFINS' => $isentoCofins,
            'Aliquota_COFINS' => $cofins,
            'Percentual_Reducao_COFINS' => $reducaoCofins,
            'Percentual_Reducao_Base_DIFAL' => (float) ($cfop['D006_Percentual_Reducao_Base_DIFAL'] ?? 0),
            'Situacao_Tributaria_COFINS' => $cstCofins,
            'Situacao_Tributaria_IPI' => $cstIpi,
            'D059_Id' => (string) ($cfop['D059_Id'] ?? ''),
            'Percentual_Reducao_IPI' => (float) ($produto['Percentual_Reducao_IPI'] ?? 0),
            'Aliquota_ICMS_Credito' => $credito,
            'Percentual_Trib_Transparencia' => $transparencia,
            'Motivo_Desoneracao_ICMS' => (string) ($cfop['D006_Motivo_Desoneracao_ICMS'] ?? ''),
            'IPV_Sem_Lucro' => (float) ($cab['C004_IPV_Padrao_Sem_Lucro'] ?? 0),
            'Aliquota_IRPJ' => $irpj,
            'Flag_Isento_IRPJ' => (string) ($cfop['D006_Flag_Isento_IRPJ'] ?? ''),
            'Aliquota_CSLL' => $csll,
            'Flag_Isento_CSLL' => (string) ($cfop['D006_Flag_Isento_CSLL'] ?? ''),
            'Percentual_Partilha_ICMS_Destino' => (float) ($cfop['D006_Percentual_Partilha_ICMS_Destino'] ?? 0),
            'Percentual_Partilha_ICMS_Origem' => (float) ($cfop['D006_Percentual_Partilha_ICMS_Origem'] ?? 0),
            'Codigo_CEST' => (string) ($produto['D149_Codigo_CEST'] ?? ''),
            'Percentual_FCP' => $fcp,
            'Codigo_Enq_Legal_IPI' => (string) ($cfop['D006_Codigo_Enq_Legal_IPI'] ?? ''),
            'UF_ICMS_Substituicao_Devido' => $ufDevido,
            'Percentual_Base_Operacao_Propria' => (float) ($cfop['D006_Percentual_Base_Operacao_Propria'] ?? 0),
            'Percentual_Trib_Federal' => $federal,
            'Percentual_Trib_Estadual' => $estadual,
            'Percentual_Trib_Municipal' => $municipal,
            'Modalidade_ICMS_Substituicao' => (string) ($cfop['D006_Modalidade_ICMS_Substituicao'] ?? ''),
            'Modalidade_ICMS' => (string) ($cfop['D006_Modalidade_ICMS'] ?? ''),
        ) + self::reforma($cab, $cfop, $produto, $t);

        // ACP 3 (documento sem nota) zera os tributos e mantém a origem na CST (VEN001.php:11428).
        if ($acp === '3') {
            foreach (array('Aliquota_IPI', 'Aliquota_ICMS', 'Aliquota_ICMS_Oculto', 'Percentual_Reducao_ICMS', 'Percentual_Reducao_ICMS_Oculto',
                'Percentual_Reducao_ICMS_ST', 'ST_VA', 'ICMS_Inter_Estadual', 'ST_ICMS_Interno', 'ST_ICMS_Inter_Estadual_MVA',
                'ST_ICMS_Interno_MVA', 'Aliquota_PIS', 'Percentual_Reducao_PIS', 'Aliquota_COFINS', 'Percentual_Reducao_COFINS',
                'Percentual_Reducao_IPI', 'Aliquota_ICMS_Credito', 'Percentual_Trib_Transparencia', 'Aliquota_IRPJ', 'Aliquota_CSLL',
                'Percentual_Partilha_ICMS_Destino', 'Percentual_Partilha_ICMS_Origem', 'Percentual_FCP') as $chave) {
                $resultado[$chave] = 0.0;
            }
            $resultado['Flag_ST'] = 'N';
            foreach (array('Flag_Isento_PIS', 'Flag_Isento_COFINS', 'Flag_Isento_IRPJ', 'Flag_Isento_CSLL') as $chave) {
                $resultado[$chave] = 'S';
            }
            $resultado['UF_ICMS_Substituicao_Devido'] = '';
            $t->anota('ICMS', 'documento sem nota (ACP 3): todos os tributos zerados');
        }
        return $resultado;
    }

    /**
     * CBS/IBS: a classificação da CFOP tem preferência sobre a da NCM (VEN001.php:11378). As alíquotas
     * cheias são as do ano da conta ($cab['data'], senão hoje). A CFOP pode zerar a CBS ou o IBS
     * normais, sem mexer na tributação regular nem no Simples (D006_Flag_Zerar_Aliquota_*).
     *
     * Simples Nacional (NT 2026.005): a atividade (cAtivSN) vem da CFOP e as alíquotas SN da faixa do
     * Simples escolhida no documento (T134). Empresa no regime S sem faixa escolhida usa zero; NULL
     * numa faixa escolhida continua ausente. As rotinas do banco só calculam o valor SN no regime S.
     *
     * @return array<string, mixed>
     */
    private static function reforma(array $cab, array $cfop, array $produto, Trilha $t): array
    {
        $daCfop = trim((string) ($cfop['D006_Situacao_Tributaria_CBS_IBS'] ?? '')) !== ''
            && trim((string) ($cfop['D006_Classificacao_Tributaria_CBS_IBS'] ?? '')) !== '';
        $fonte = $daCfop ? $cfop : $produto;
        $prefixo = $daCfop ? 'D006_' : 'D005_';
        $data = isset($cab['data']) ? substr((string) $cab['data'], 0, 10) : null;
        $reforma = new ReformaTributaria($data);
        $normal = $reforma->aliquotas((string) ($fonte[$prefixo . 'Classificacao_Tributaria_CBS_IBS'] ?? ''));
        $regular = $reforma->aliquotas((string) ($fonte[$prefixo . 'Classificacao_Tributaria_CBS_IBS_Regular'] ?? ''));
        $zerarIbs = (string) ($cfop['D006_Flag_Zerar_Aliquota_IBS'] ?? '') === 'S';
        $simplesSemFaixa = (string) ($cab['C004_Regime_Apuracao_IBS_CBS'] ?? '') === 'S' && (int) ($cab['faixaSimples'] ?? 0) <= 0;
        $atividade = trim((string) ($cfop['D006_Codigo_Atividade_SN'] ?? ''));
        $classe = (string) ($fonte[$prefixo . 'Classificacao_Tributaria_CBS_IBS'] ?? '');
        if ($classe === '') {
            $t->anota('IBS/CBS', 'sem classificação: nem a CFOP nem a NCM têm cClassTrib');
        } else {
            $periodo = $reforma->aliquotasDoPeriodo();
            [$cbsCheia, $ibsUfCheia, $ibsMunCheia] = array((float) $periodo['cbs'], (float) $periodo['ibsUf'], (float) $periodo['ibsMunicipal']);
            $t->anota('IBS/CBS', 'CST ' . (string) ($fonte[$prefixo . 'Situacao_Tributaria_CBS_IBS'] ?? '') . ' e cClassTrib ' . $classe . ($daCfop ? ' da CFOP (D006), que manda sobre a NCM' : ' da NCM (D005)')
                . '; alíquotas do período ' . ($data ?? 'de hoje') . ': CBS ' . self::pct($cbsCheia) . ', IBS UF ' . self::pct($ibsUfCheia) . ', IBS mun. ' . self::pct($ibsMunCheia)
                . ($normal['percentualReducaoCbs'] > 0 ? '; redução da classificação ' . self::pct($normal['percentualReducaoCbs']) : ''));
        }
        if ((string) ($cfop['D006_Flag_Zerar_Aliquota_CBS'] ?? '') === 'S' || $zerarIbs) {
            $t->anota('IBS/CBS', 'a CFOP zera ' . ($zerarIbs && (string) ($cfop['D006_Flag_Zerar_Aliquota_CBS'] ?? '') === 'S' ? 'IBS e CBS' : ($zerarIbs ? 'o IBS' : 'a CBS')) . ' (D006_Flag_Zerar_Aliquota_*)');
        }
        if ((string) ($cab['C004_Regime_Apuracao_IBS_CBS'] ?? '') === 'S') {
            $t->anota('IBS/CBS', 'empresa apura IBS/CBS pelo Simples (C004_Regime_Apuracao_IBS_CBS = S)' . ($simplesSemFaixa ? '; sem faixa do Simples no documento, alíquotas SN zero' : '; alíquotas SN da faixa (T134)'));
        }
        return array(
            'Situacao_Tributaria_CBS_IBS' => (string) ($fonte[$prefixo . 'Situacao_Tributaria_CBS_IBS'] ?? ''),
            'Classificacao_Tributaria_CBS_IBS' => (string) ($fonte[$prefixo . 'Classificacao_Tributaria_CBS_IBS'] ?? ''),
            'Situacao_Tributaria_CBS_IBS_Regular' => (string) ($fonte[$prefixo . 'Situacao_Tributaria_CBS_IBS_Regular'] ?? ''),
            'Classificacao_Tributaria_CBS_IBS_Regular' => (string) ($fonte[$prefixo . 'Classificacao_Tributaria_CBS_IBS_Regular'] ?? ''),
            'Aliquota_CBS' => (string) ($cfop['D006_Flag_Zerar_Aliquota_CBS'] ?? '') === 'S' ? 0.0 : $normal['aliquotaCbs'],
            'Aliquota_IBS_UF' => $zerarIbs ? 0.0 : $normal['aliquotaIbsUf'],
            'Aliquota_IBS_Municipal' => $zerarIbs ? 0.0 : $normal['aliquotaIbsMunicipal'],
            'Percentual_Reducao_CBS' => $normal['percentualReducaoCbs'],
            'Percentual_Reducao_IBS_UF' => $normal['percentualReducaoIbsUf'],
            'Percentual_Reducao_IBS_Municipal' => $normal['percentualReducaoIbsMunicipal'],
            'Percentual_Diferimento_CBS' => $normal['percentualDiferimentoCbs'],
            'Percentual_Diferimento_IBS_UF' => $normal['percentualDiferimentoIbsUf'],
            'Percentual_Diferimento_IBS_Municipal' => $normal['percentualDiferimentoIbsMunicipal'],
            'Aliquota_CBS_Regular' => $regular['aliquotaCbs'],
            'Aliquota_IBS_UF_Regular' => $regular['aliquotaIbsUf'],
            'Aliquota_IBS_Municipal_Regular' => $regular['aliquotaIbsMunicipal'],
            'Percentual_Reducao_CBS_Regular' => $regular['percentualReducaoCbs'],
            'Percentual_Reducao_IBS_UF_Regular' => $regular['percentualReducaoIbsUf'],
            'Percentual_Reducao_IBS_Municipal_Regular' => $regular['percentualReducaoIbsMunicipal'],
            'Codigo_Atividade_SN' => $atividade === '' ? null : $atividade,
            'Aliquota_IBS_SN' => $simplesSemFaixa ? 0.0 : self::opcional($cab['T134_Aliquota_IBS_SN'] ?? null),
            'Aliquota_CBS_SN' => $simplesSemFaixa ? 0.0 : self::opcional($cab['T134_Aliquota_CBS_SN'] ?? null),
            'Regime_Apuracao_IBS_CBS' => trim((string) ($cab['C004_Regime_Apuracao_IBS_CBS'] ?? '')),
        );
    }

    private static function pct(float $valor): string
    {
        return number_format($valor, 2, ',', '.') . '%';
    }

    /** @param array<string, mixed> $candidatas rótulo => valor, na ordem de preferência */
    private static function origemDe(array $candidatas): string
    {
        foreach ($candidatas as $rotulo => $valor) {
            if ((float) $valor > 0) {
                return 'da ' . $rotulo;
            }
        }
        return '(nenhuma fonte com valor)';
    }

    private static function opcional(mixed $valor): ?float
    {
        return $valor === null || trim((string) $valor) === '' ? null : (float) $valor;
    }

    private static function primeiroPositivo(mixed ...$valores): float
    {
        foreach ($valores as $valor) {
            if ((float) $valor > 0) {
                return (float) $valor;
            }
        }
        return (float) ($valores[count($valores) - 1] ?? 0);
    }

    private static function preenchido(mixed $valor, string $padrao): string
    {
        return trim((string) $valor) !== '' && (string) $valor !== '0' ? (string) $valor : $padrao;
    }
}
