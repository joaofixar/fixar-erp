<?php

namespace Fx\Prog\Est\Cotacaoprodutos;

use Fx\Dominio\Fiscal\ReformaTributaria;
use Fx\Framework\Contexto;
use Fx\Framework\Literal;

/**
 * As alíquotas do item da cotação: EST015::atualizarAliquotas sem a tabela do fornecedor
 * (src/hardness3/bibliotecas/classes/EST015.php:2365-2687), com o retornaAliquotas do ramo da cotação
 * (6475-6650 e 7000-7449) e o CAD002::retornaICMSCompra (CAD002.php:4423-4526).
 *
 * Diferenças: a NCM vai também em T219_Classificacao_Fiscal (o legado lê uma chave que o retornaAliquotas
 * não devolve e grava vazio, EST015.php:2491 e 7340). Ficam de fora a tabela do fornecedor
 * (r_usarTabelaFornecedor), a escolha dos impostos a atualizar ($opcoes) e o demonstrativo da NCM
 * (T219_D005_Id_Info). O DIFAL vai zero: o retornaAliquotas nunca o calcula (7376).
 */
final class Aliquotas
{
    private const IMPORTADO = array('1', '2', '3', '7');

    /**
     * Os passos que gravam as alíquotas do item, ou o erro. $cfop vale no lugar do do item, para a
     * inclusão, que ainda não gravou o CFOP da regra.
     *
     * @return array{passos: list<string>, erro: string}
     */
    public static function doItem(Contexto $contexto, string $id, ?string $cfop = null): array
    {
        $banco = $contexto->banco;
        $nada = array('passos' => array(), 'erro' => '');
        if ($banco === null || !ctype_digit($id)) {
            return $nada;
        }
        // O cabeçalho (6481-6500), o item (6506) e o que o retornaICMSCompra lê do fornecedor (CAD002.php:4441-4460).
        $linhas = $banco->consultar('SELECT T219_Id, T219_D009_Id, T219_D006_Id, T219_Flag_Origem_Produto, T219_Item, T218_Id, T218_D006_Id,'
            . ' T218_D024_Id, T218_C004_Id, T218_Flag_Acp, T218_Percentual_Comissao, T218_Flag_Calcular_IPI, T218_Flag_Calcular_ICMS,'
            . ' T218_Flag_Calcular_ST, D024_D018_Id, D024_Flag_Revenda_Consumidor, D024_Flag_Pessoa_Fisica_Juridica, D018_UF,'
            . ' D053_ST_ICMS_Inter_Estadual_Compra, D053_ST_ICMS_Interno_Compra, D053_Percentual_FCP_Compra, D053_Aliquota_ICMS_Compra,'
            . ' D053_Aliquota_ICMS_Importado_Compra, D020_Flag_ICMS, C004_Percentual_PIS, C004_Percentual_COFINS, D001_Codigo_Produto,'
            . ' D001_D037_Id, D001_Peso_Unitario_Kg FROM T219 JOIN T218 ON T218_Id = T219_T218_Id'
            . ' LEFT JOIN D024 ON D024_Id = T218_D024_Id LEFT JOIN D018 ON D018_Id = D024_D018_Id LEFT JOIN D020 ON D020_Id = D024_D020_Id'
            . ' LEFT JOIN D053 ON D053_D018_Id = D024_D018_Id AND D053_C004_Id = T218_C004_Id LEFT JOIN C004 ON C004_Id = T218_C004_Id'
            . ' LEFT JOIN D009 ON D009_Id = T219_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id'
            . ' WHERE T219_Id = ' . $id . ' AND T218_C004_Id = ' . $contexto->empresa);
        $cab = is_array($linhas) ? ($linhas[0] ?? null) : null;
        if ($cab === null || !ctype_digit((string) $cab['T219_D009_Id'])) {
            return $nada;
        }
        $empresa = (string) $cab['T218_C004_Id'];
        $fornecedor = (string) (int) $cab['T218_D024_Id'];
        $acp = (string) ($cab['T218_Flag_Acp'] ?? '');
        $origem = (string) ($cab['T219_Flag_Origem_Produto'] ?? '');
        $d006 = $cfop ?? (string) ($cab['T219_D006_Id'] ?? '');
        $d006 = $d006 === '' || $d006 === '0' ? (string) ($cab['T218_D006_Id'] ?? '') : $d006;
        $d006 = ctype_digit($d006) ? $d006 : '0';
        // 6598-6612: o CFOP, a situação tributária e o código do IPI com e sem alíquota.
        $cfops = $banco->consultar('SELECT D006.*, D059_Id, D059_Codigo_ST, Com.D088_Codigo_ST AS D088_Codigo_ST,'
            . ' Sem.D088_Codigo_ST AS D088_Codigo_ST_Sem_Aliquota FROM D006 LEFT JOIN D059 ON D059_Id = D006_D059_Id'
            . ' LEFT JOIN D088 AS Com ON Com.D088_Id = D006_D088_Id LEFT JOIN D088 AS Sem ON Sem.D088_Id = D006_D088_Id_Sem_Aliquota'
            . ' WHERE D006_Id = ' . $d006);
        $c = is_array($cfops) ? ($cfops[0] ?? array()) : array();
        // 6613-6648: o produto, com o IPI de compra pela função do banco.
        $q = static fn (string $v): string => Literal::texto($v);
        $produtos = $banco->consultar('SELECT *, D009_IPI_compra(' . $q($empresa) . ',D009_Id,' . $q($fornecedor) . ',' . $q($d006) . ",'1'," . $q($acp) . ',NULL) AS Aliquota_IPI,'
            . ' D009_IPI_compra(' . $q($empresa) . ',D009_Id,' . $q($fornecedor) . ',' . $q($d006) . ",'2'," . $q($acp) . ',NULL) AS Percentual_Reducao_IPI,'
            . " IFNULL(D009_Origem_Mercadoria, '') AS D009_Origem_Mercadoria FROM D001"
            . ' LEFT JOIN D049 ON D001_Id=D049_D001_Id LEFT JOIN D009 ON D049_Id=D009_D049_Id LEFT JOIN D037 ON D037_Id=D001_D037_Id'
            . ' LEFT JOIN D005 ON D005_Id=D001_D005_Id OR D005_Id = (SELECT T025_D005_Id FROM D001 LEFT JOIN T025 ON T025_D015_Id=D001_D015_Id AND T025_D002_Id=D001_D002_Id WHERE D001_Id=D001_Id LIMIT 1)'
            . ' LEFT JOIN D149 ON D005_Id=D149_D005_Id AND D149_C004_Id=' . $empresa . ' LEFT JOIN D088 ON D088_Id=D149_D088_Id'
            . ' WHERE D009_Id=' . $cab['T219_D009_Id'] . ' LIMIT 1');
        $p = is_array($produtos) ? ($produtos[0] ?? null) : null;
        if ($p === null) {
            return array('passos' => array(), 'erro' => 'Não foram encontrados dados fiscais para o produto ' . $cab['D001_Codigo_Produto'] . '.');
        }
        // 2408-2411.
        if ((string) ($p['D005_Id'] ?? '') === '' && $contexto->configuracao('AtualizarAliquotasExigeNCM') === 'S') {
            return array('passos' => array(), 'erro' => 'Não foi encontrada NCM para o item ' . $cab['D001_Codigo_Produto'] . ' da cotação ' . $cab['T218_Id'] . '.');
        }
        $a = self::calcular($cab, $c, $p, $origem, $acp);
        // 2430: a origem gravada é a do item, quando ele tem; a situação tributária fica com a calculada.
        if ($origem !== '' && $origem !== '0') {
            $a['Origem_Mercadoria'] = $origem;
        }
        return array('passos' => self::gravar($id, $cab, $a), 'erro' => '');
    }

    /** O retornaAliquotas, do 7000 ao 7449, sem a tabela do fornecedor. A OC usa a mesma conta (ordemprodutos/Aliquotas). */
    public static function calcular(array $cab, array $c, array $p, string $origem, string $acp): array
    {
        $n = static fn (mixed $v): float => (float) $v;
        $uf = (string) ($cab['D018_UF'] ?? '');
        $origemProduto = (string) ($p['D049_Origem_Mercadoria'] ?? '');
        // 7004-7009: o !empty do legado deixa a origem 0 do item de fora.
        if ($origem !== '' && $origem !== '0') {
            $origemProduto = (string) ($p['D009_Origem_Mercadoria'] ?? '') !== '' ? (string) $p['D009_Origem_Mercadoria'] : $origem;
        }
        [$icms, $reducaoIcms] = self::icmsCompra($cab, $c, $origem, $acp);
        $ie = $cab['D053_ST_ICMS_Inter_Estadual_Compra'] ?? 0;
        $interno = $cab['D053_ST_ICMS_Interno_Compra'] ?? 0;
        $va = $p['D149_Valor_VA'] ?? 0;
        $ipi = $p['Aliquota_IPI'] ?? 0;
        $reducaoIeSt = $p['Percentual_Reducao_ICMS_IE_ST'] ?? 0;
        $reducaoIntSt = $p['Percentual_Reducao_ICMS_INT_ST'] ?? 0;
        $reducaoSt = $c['D006_ST_ICMS_Interno_Reducao'] ?? 0;
        if (in_array($origemProduto, self::IMPORTADO, true)) {
            $ie = $icms;
        }
        // 7021-7146: as exceções da NCM por UF, texto livre como "ICM SP 12".
        $texto = (string) ($p['D149_Regras_MVA_Compra'] ?? '');
        if ($texto !== '') {
            $va = self::regra($texto, 'MVA|MVAA', $uf, false) ?? $va;
            $icms = self::regra($texto, 'ICM|ICMS', $uf) ?? $icms;
            $ie = self::regra($texto, 'ICMIE|ICMSIE', $uf) ?? $ie;
            $interno = self::regra($texto, 'ICMINT|ICMSINT', $uf) ?? $interno;
            $reducaoIcms = self::regra($texto, 'REDICM|REDICMS', $uf) ?? $reducaoIcms;
            $reducaoIeSt = self::regra($texto, 'REDICMIEST|REDICMSIEST', $uf) ?? $reducaoIeSt;
            $reducaoIntSt = self::regra($texto, 'REDICMINTST|REDICMSINTST', $uf) ?? $reducaoIntSt;
            $reducaoSt = self::regra($texto, 'REDICMST|REDICMSST', $uf) ?? $reducaoSt;
            if ($n($ipi) > 0) {
                $ipi = self::regra($texto, 'IPI|IPI', $uf) ?? $ipi;
            }
        }
        if ($n($p['D149_Aliquota_ICMS_Interno_Compra'] ?? 0) > 0) {
            $interno = $p['D149_Aliquota_ICMS_Interno_Compra'];
        }
        // 7150-7212: as exceções do importado.
        if (in_array($origemProduto, self::IMPORTADO, true)) {
            $importado = self::regra($texto, 'ICMIMP|ICMSIMP', $uf);
            if ($importado !== null) {
                $icms = $importado;
                $ie = $importado;
            }
            $ie = self::regra($texto, 'ICMIEIMP|ICMSIEIMP', $uf) ?? $ie;
            $interno = self::regra($texto, 'ICMINTIMP|ICMSINTIMP', $uf) ?? $interno;
            $va = self::regra($texto, 'MVAIMP|MVAAIMP', $uf) ?? $va;
        }
        // 7213-7222: o FCP.
        $fcp = '';
        if (in_array('S', array($c['D006_Flag_Calcula_FCP'] ?? '', $c['D006_Flag_Calcula_FCP_ST'] ?? '', $c['D006_Flag_Calcula_FCP_Retido'] ?? ''), true)) {
            $fcp = $n($c['D006_Percentual_FCP'] ?? 0) > 0 ? $c['D006_Percentual_FCP'] : ($cab['D053_Percentual_FCP_Compra'] ?? 0);
        }
        if (($c['D006_Somar_FCP_ICMS_Interno'] ?? '') === 'S') {
            $interno = $n($interno) + $n($cab['D053_Percentual_FCP_Compra'] ?? 0);
        }
        if (($c['D006_Flag_Isento_ICMS'] ?? '') === 'S') {
            $icms = 0;
        }
        // 7230-7250: o MVA e o ICMS de ST que o CFOP impõe.
        if ($n($c['D006_ST_MVA'] ?? 0) > 0) {
            $va = $c['D006_ST_MVA'];
        }
        if ($n($c['D006_ST_ICMS_Inter_Estadual'] ?? 0) > 0) {
            $ie = $c['D006_ST_ICMS_Inter_Estadual'];
        }
        if ($n($c['D006_ST_ICMS_Interno'] ?? 0) > 0) {
            $interno = $c['D006_ST_ICMS_Interno'];
        }
        if (($c['D006_Flag_ST_VA'] ?? '') === 'N') {
            $va = 0;
        }
        // 7253-7266: só documento 1 ou 6 com CFOP de ST e NCM com ST tem ST.
        $stDoCfop = ($c['D006_Flag_Substituicao_Tributaria'] ?? '') === 'S';
        $flagSt = $stDoCfop && in_array($acp, array('1', '6'), true) && ($p['D149_Flag_ST'] ?? '') === 'S' ? 'S' : 'N';
        if ($flagSt === 'N') {
            $va = 0;
        }
        if ($n($c['D006_Reducao_MVA'] ?? 0) > 0 && $n($va) > 0) {
            $va = $n($va) * ((100 - $n($c['D006_Reducao_MVA'])) / 100);
        }
        // 7275-7296: a situação tributária leva a origem na frente.
        $st = (string) ($c['D059_Codigo_ST'] ?? '');
        $nacional = (string) ($p['D049_Flag_Nacional_Importado'] ?? '');
        $situacao = match (true) {
            $origemProduto !== '' => $origemProduto . $st,
            $nacional !== '' => ($nacional === 'N' ? '0' : '1') . $st,
            (string) ($p['D001_Flag_Tipo'] ?? '') !== '' => ($p['D001_Flag_Tipo'] === 'PRODUZIDO' ? '1' : '0') . $st,
            default => '0' . $st,
        };
        if ($n($ipi) > 0 && $n($c['D006_Reducao_Aliquota_IPI'] ?? 0) > 0) {
            $ipi = $n($ipi) * ((100 - $n($c['D006_Reducao_Aliquota_IPI'])) / 100);
        }
        $pis = $n($p['D149_Aliquota_PIS'] ?? 0) > 0 ? $p['D149_Aliquota_PIS'] : 0;
        $cofins = $n($p['D149_Aliquota_COFINS'] ?? 0) > 0 ? $p['D149_Aliquota_COFINS'] : 0;
        $codigoIpi = $n($ipi) <= 0 && (int) ($c['D006_D088_Id_Sem_Aliquota'] ?? 0) > 0 ? ($c['D088_Codigo_ST_Sem_Aliquota'] ?? '') : ($c['D088_Codigo_ST'] ?? '');
        $transparencia = $n($p['D149_Percentual_Trib_Transparencia'] ?? 0) > 0 ? $p['D149_Percentual_Trib_Transparencia']
            : ($n($c['D006_Percentual_Trib_Transparencia'] ?? 0) > 0 ? $c['D006_Percentual_Trib_Transparencia'] : 0);
        $a = array(
            'D005_Id' => $p['D005_Id'] ?? '', 'Classificacao_Fiscal' => $p['D005_Classificacao_Fiscal'] ?? '',
            'Aliquota_IPI' => $ipi, 'Percentual_Reducao_IPI' => $p['Percentual_Reducao_IPI'] ?? 0,
            'Aliquota_ICMS' => $icms, 'Percentual_Reducao_ICMS' => $reducaoIcms,
            'Percentual_Reducao_ICMS_ST' => $reducaoSt, 'Percentual_Reducao_ICMS_IE_ST' => $reducaoIeSt, 'Percentual_Reducao_ICMS_INT_ST' => $reducaoIntSt,
            'ST_VA' => $va, 'Flag_ST' => $flagSt, 'Origem_Mercadoria' => $origemProduto, 'Flag_Situacao_Tributaria' => $situacao,
            'ICMS_Inter_Estadual' => $ie, 'ST_ICMS_Interno' => $interno,
            'ST_ICMS_Inter_Estadual_MVA' => $c['D006_ST_ICMS_Inter_Estadual_MVA'] ?? 0, 'ST_ICMS_Interno_MVA' => $c['D006_ST_ICMS_Interno_MVA'] ?? 0,
            'Aliquota_PIS' => $pis, 'Aliquota_COFINS' => $cofins,
            'Flag_Isento_PIS' => $c['D006_Flag_Isento_PIS'] ?? '', 'Situacao_Tributaria_PIS' => $c['D006_Situacao_Tributaria_PIS'] ?? '',
            'Flag_Isento_COFINS' => $c['D006_Flag_Isento_COFINS'] ?? '', 'Situacao_Tributaria_COFINS' => $c['D006_Situacao_Tributaria_COFINS'] ?? '',
            'Situacao_Tributaria_IPI' => $codigoIpi, 'D059_Id' => $c['D059_Id'] ?? '',
            'Peso_Bruto' => $p['D001_Peso_Unitario_Bruto'] ?? 0, 'Percentual_Trib_Transparencia' => $transparencia, 'Percentual_FCP' => $fcp,
        );
        // 7379-7408: fornecedor internacional não tem IPI, ICMS nem ST, e o PIS e a COFINS são os da empresa.
        if (($cab['D024_Flag_Pessoa_Fisica_Juridica'] ?? '') === 'I') {
            $a = array_merge($a, array('Aliquota_IPI' => 0, 'Aliquota_ICMS' => 0, 'Percentual_Reducao_ICMS' => 0, 'Percentual_Reducao_ICMS_ST' => 0,
                'ST_VA' => 0, 'Aliquota_PIS' => $cab['C004_Percentual_PIS'] ?? 0, 'Aliquota_COFINS' => $cab['C004_Percentual_COFINS'] ?? 0));
        }
        // 7410-7449: CBS e IBS pela classificação do CFOP, ou pela da NCM.
        $doCfop = ($c['D006_Situacao_Tributaria_CBS_IBS'] ?? '') !== '' && ($c['D006_Classificacao_Tributaria_CBS_IBS'] ?? '') !== '';
        $fonte = $doCfop ? $c : $p;
        $prefixo = $doCfop ? 'D006_' : 'D005_';
        $reforma = new ReformaTributaria();
        foreach (array('' => '', '_Regular' => '_Regular') as $sufixo) {
            $classificacao = (string) ($fonte[$prefixo . 'Classificacao_Tributaria_CBS_IBS' . $sufixo] ?? '');
            $r = $reforma->aliquotas($classificacao);
            $a += array(
                'Situacao_Tributaria_CBS_IBS' . $sufixo => (string) ($fonte[$prefixo . 'Situacao_Tributaria_CBS_IBS' . $sufixo] ?? ''),
                'Classificacao_Tributaria_CBS_IBS' . $sufixo => $classificacao,
                'Aliquota_CBS' . $sufixo => $r['aliquotaCbs'], 'Aliquota_IBS_UF' . $sufixo => $r['aliquotaIbsUf'],
                'Aliquota_IBS_Municipal' . $sufixo => $r['aliquotaIbsMunicipal'], 'Percentual_Reducao_CBS' . $sufixo => $r['percentualReducaoCbs'],
                'Percentual_Reducao_IBS_UF' . $sufixo => $r['percentualReducaoIbsUf'], 'Percentual_Reducao_IBS_Municipal' . $sufixo => $r['percentualReducaoIbsMunicipal'],
            );
            if ($sufixo === '') {
                $a += array('Percentual_Diferimento_CBS' => $r['percentualDiferimentoCbs'], 'Percentual_Diferimento_IBS_UF' => $r['percentualDiferimentoIbsUf'],
                    'Percentual_Diferimento_IBS_Municipal' => $r['percentualDiferimentoIbsMunicipal']);
            }
        }
        return $a;
    }

    /**
     * CAD002::retornaICMSCompra, tipos 2 e 3: a alíquota de compra da UF do fornecedor; zero com CFOP
     * isento, fornecedor de atividade isenta (D020) ou documento 3; a do CFOP quando ele tem; a de
     * importado para origem 1, 2 ou 3. O excessoesIcms.php incluído no fim está vazio.
     *
     * @return array{0: mixed, 1: mixed}
     */
    private static function icmsCompra(array $cab, array $c, string $origem, string $acp): array
    {
        $aliquota = $cab['D053_Aliquota_ICMS_Compra'] ?? 0;
        $reducao = $c['D006_Percentual_Reducao_ICMS'] ?? 0;
        if (($c['D006_Flag_Isento_ICMS'] ?? '') === 'S' || ($cab['D020_Flag_ICMS'] ?? '') === 'S') {
            [$aliquota, $reducao] = array(0, 0);
        } elseif ((float) ($c['D006_Aliquota_ICMS'] ?? 0) > 0) {
            $aliquota = $c['D006_Aliquota_ICMS'];
        } elseif (in_array($origem, array('1', '2', '3'), true)) {
            $aliquota = $cab['D053_Aliquota_ICMS_Importado_Compra'] ?? 0;
        }
        return $acp === '3' ? array(0, 0) : array($aliquota, $reducao);
    }

    /**
     * Uma exceção da NCM para a UF (ou XX, quando $todas): as mesmas expressões do legado, que
     * também acham "ICM SP" dentro de "REDICM SP". Nada achado devolve null.
     */
    private static function regra(string $texto, string $chaves, string $uf, bool $todas = true): ?string
    {
        if ($texto === '' || preg_match_all('/(' . $chaves . ') +([a-z]{2}) *[^[0-9]]? *(([0-9]|\,|\.)+)( |\n|\r|)/ims', $texto, $achados) === false) {
            return null;
        }
        $ufs = $achados[2];
        $posicao = array_search($uf, $ufs, true);
        if ($posicao === false && $todas) {
            $posicao = array_search('XX', $ufs, true);
        }
        $valor = $posicao === false ? '' : (string) $achados[3][$posicao];
        return $valor === '' ? null : str_replace(',', '.', $valor);
    }

    /** O UPDATE da T219 (2490-2545), a T219A (2568-2650), a T218A (2651-2661) e a totalização do item. */
    private static function gravar(string $id, array $cab, array $a): array
    {
        $num = static fn (mixed $v): string => is_numeric($v) ? (string) $v : '0';
        $txt = static fn (mixed $v): string => Literal::texto((string) $v);
        $campos = array(
            'T219_D005_Id' => $num($a['D005_Id']), 'T219_Classificacao_Fiscal' => $txt($a['Classificacao_Fiscal']),
            'T219_D037_Id' => $num($cab['D001_D037_Id'] ?? 0),
        );
        if (($cab['T218_Flag_Calcular_IPI'] ?? '') === 'S') {
            $campos += array('T219_Aliquota_IPI' => $num($a['Aliquota_IPI']), 'T219_Percentual_Reducao_IPI' => $num($a['Percentual_Reducao_IPI']));
        }
        if (($cab['T218_Flag_Calcular_ICMS'] ?? '') === 'S') {
            $campos['T219_Aliquota_ICMS'] = $num($a['Aliquota_ICMS']);
        }
        if (($cab['T218_Flag_Calcular_ST'] ?? '') === 'S') {
            $campos += array('T219_Flag_ST' => $txt($a['Flag_ST']), 'T219_ST_VA' => $num($a['ST_VA']),
                'T219_ICMS_Inter_Estadual_MVA' => $num($a['ST_ICMS_Inter_Estadual_MVA']), 'T219_ST_ICMS_Interno_MVA' => $num($a['ST_ICMS_Interno_MVA']));
        }
        $campos += array(
            'T219_Percentual_Reducao_ICMS' => $num($a['Percentual_Reducao_ICMS']), 'T219_Percentual_Reducao_ICMS_ST' => $num($a['Percentual_Reducao_ICMS_ST']),
            'T219_ST_ICMS_Interno' => $num($a['ST_ICMS_Interno']), 'T219_ICMS_Inter_Estadual' => $num($a['ICMS_Inter_Estadual']),
            'T219_Flag_Origem_Produto' => $txt($a['Origem_Mercadoria']), 'T219_D059_Id' => $num($a['D059_Id']),
            'T219_Flag_Situacao_Tributaria' => $txt($a['Flag_Situacao_Tributaria']),
            'T219_Flag_Isento_PIS' => $txt($a['Flag_Isento_PIS']), 'T219_Aliquota_PIS' => $num($a['Aliquota_PIS']),
            'T219_Situacao_Tributaria_PIS' => $txt($a['Situacao_Tributaria_PIS']), 'T219_Aliquota_COFINS' => $num($a['Aliquota_COFINS']),
            'T219_Situacao_Tributaria_COFINS' => $txt($a['Situacao_Tributaria_COFINS']), 'T219_Flag_Isento_COFINS' => $txt($a['Flag_Isento_COFINS']),
            'T219_Situacao_Tributaria_IPI' => $txt($a['Situacao_Tributaria_IPI']), 'T219_Peso_Unitario' => $num($cab['D001_Peso_Unitario_Kg'] ?? 0),
            'T219_Peso_Bruto' => $num($a['Peso_Bruto']), 'T219_Percentual_Trib_Transparencia' => $num($a['Percentual_Trib_Transparencia']),
            'T219_Percentual_ST' => '0', 'T219_Aliquota_ICMS_Diferenca_Aliquotas' => '0',
        );
        $auxiliar = array(
            'T219A_Percentual_Reducao_ICMS_IE_ST' => $num($a['Percentual_Reducao_ICMS_IE_ST']),
            'T219A_Percentual_Reducao_ICMS_INT_ST' => $num($a['Percentual_Reducao_ICMS_INT_ST']),
            'T219A_Aliquota_FCP' => $num($a['Percentual_FCP']),
        );
        foreach (array('', '_Regular') as $s) {
            $auxiliar += array(
                'T219A_Situacao_Tributaria_CBS_IBS' . $s => $txt($a['Situacao_Tributaria_CBS_IBS' . $s]),
                'T219A_Classificacao_Tributaria_CBS_IBS' . $s => $txt($a['Classificacao_Tributaria_CBS_IBS' . $s]),
                'T219A_Aliquota_CBS' . $s => $num($a['Aliquota_CBS' . $s]), 'T219A_Aliquota_IBS_UF' . $s => $num($a['Aliquota_IBS_UF' . $s]),
                'T219A_Aliquota_IBS_Municipal' . $s => $num($a['Aliquota_IBS_Municipal' . $s]), 'T219A_Percentual_Reducao_CBS' . $s => $num($a['Percentual_Reducao_CBS' . $s]),
                'T219A_Percentual_Reducao_IBS_UF' . $s => $num($a['Percentual_Reducao_IBS_UF' . $s]),
                'T219A_Percentual_Reducao_IBS_Municipal' . $s => $num($a['Percentual_Reducao_IBS_Municipal' . $s]),
            );
            if ($s === '') {
                $auxiliar += array('T219A_Percentual_Diferimento_CBS' => $num($a['Percentual_Diferimento_CBS']),
                    'T219A_Percentual_Diferimento_IBS_UF' => $num($a['Percentual_Diferimento_IBS_UF']),
                    'T219A_Percentual_Diferimento_IBS_Municipal' => $num($a['Percentual_Diferimento_IBS_Municipal']));
            }
        }
        $pares = static fn (array $lista): string => implode(', ', array_map(static fn (string $k, string $v): string => $k . ' = ' . $v, array_keys($lista), $lista));
        return array(
            'UPDATE T219 SET ' . $pares($campos) . ' WHERE T219_Id = ' . $id,
            'INSERT INTO T219A (T219A_T219_Id, ' . implode(', ', array_keys($auxiliar)) . ') VALUES (' . $id . ', ' . implode(', ', $auxiliar) . ')'
            . ' ON DUPLICATE KEY UPDATE ' . implode(', ', array_map(static fn (string $k): string => $k . ' = VALUES(' . $k . ')', array_keys($auxiliar))),
            'INSERT INTO T218A (T218A_T218_Id) SELECT ' . $cab['T218_Id'] . ' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM T218A WHERE T218A_T218_Id = ' . $cab['T218_Id'] . ')',
            "CALL T219_Gravar_Totalizacao('" . $id . "')",
        );
    }
}
