<?php

namespace Fx\Prog\Est\Ordemprodutos;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Prog\Est\Cotacaoprodutos\Aliquotas as DaCotacao;

/**
 * As alíquotas do item da OC: EST016::atualizarAliquotasProduto (src/hardness3/bibliotecas/classes/EST016.php:4920-5048),
 * com o retornaAliquotas do ramo da OC (EST015.php:6653-6800), que é o da cotação com a T224 e a T225:
 * a conta é a mesma (Cotacaoprodutos\Aliquotas::calcular).
 *
 * Diferença: sem a tabela do fornecedor (r_usarTabelaFornecedor), como na cotação.
 */
final class Aliquotas
{
    /**
     * Os passos que gravam as alíquotas do item, ou o erro. $cfop vale no lugar do do item.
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
        // O cabeçalho (EST015.php:6654-6680), o item e o que o retornaICMSCompra lê do fornecedor.
        $linhas = $banco->consultar('SELECT T225_Id, T225_D009_Id, T225_D006_Id, T225_Flag_Origem_Produto, T224_Id, T224_D006_Id,'
            . ' T224_D024_Id, T224_C004_Id, T224_Flag_ACP, T224_Flag_Calcular_IPI, T224_Flag_Calcular_ICMS, T224_Flag_Calcular_ST,'
            . ' D024_Situacao_Tributaria_PIS_COFINS, D024_Flag_Isento_PIS_COFINS, D024_Flag_Pessoa_Fisica_Juridica, D018_UF,'
            . ' D053_ST_ICMS_Inter_Estadual_Compra, D053_ST_ICMS_Interno_Compra, D053_Percentual_FCP_Compra, D053_Aliquota_ICMS_Compra,'
            . ' D053_Aliquota_ICMS_Importado_Compra, D020_Flag_ICMS, C004_Percentual_PIS, C004_Percentual_COFINS, D001_Codigo_Produto,'
            . ' D001_Peso_Unitario_Kg FROM T225 JOIN T224 ON T224_Id = T225_T224_Id'
            . ' LEFT JOIN D024 ON D024_Id = T224_D024_Id LEFT JOIN D018 ON D018_Id = D024_D018_Id LEFT JOIN D020 ON D020_Id = D024_D020_Id'
            . ' LEFT JOIN D053 ON D053_D018_Id = D024_D018_Id AND D053_C004_Id = T224_C004_Id LEFT JOIN C004 ON C004_Id = T224_C004_Id'
            . ' LEFT JOIN D009 ON D009_Id = T225_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id'
            . ' WHERE T225_Id = ' . $id . ' AND T224_C004_Id = ' . $contexto->empresa);
        if (!is_array($linhas)) {
            return array('passos' => array(), 'erro' => Itens::FALHA);
        }
        $cab = $linhas[0] ?? null;
        if ($cab === null || !ctype_digit((string) $cab['T225_D009_Id'])) {
            return $nada;
        }
        $empresa = (string) $cab['T224_C004_Id'];
        $fornecedor = (string) (int) $cab['T224_D024_Id'];
        $acp = (string) ($cab['T224_Flag_ACP'] ?? '');
        $origem = (string) ($cab['T225_Flag_Origem_Produto'] ?? '');
        // 6688-6692: o CFOP do item, senão o da OC.
        $d006 = $cfop ?? (string) ($cab['T225_D006_Id'] ?? '');
        $d006 = $d006 === '' || $d006 === '0' ? (string) ($cab['T224_D006_Id'] ?? '') : $d006;
        $d006 = ctype_digit($d006) ? $d006 : '0';
        // 6767-6800: o CFOP e o produto, como na cotação.
        $cfops = $banco->consultar('SELECT D006.*, D059_Id, D059_Codigo_ST, Com.D088_Codigo_ST AS D088_Codigo_ST,'
            . ' Sem.D088_Codigo_ST AS D088_Codigo_ST_Sem_Aliquota FROM D006 LEFT JOIN D059 ON D059_Id = D006_D059_Id'
            . ' LEFT JOIN D088 AS Com ON Com.D088_Id = D006_D088_Id LEFT JOIN D088 AS Sem ON Sem.D088_Id = D006_D088_Id_Sem_Aliquota'
            . ' WHERE D006_Id = ' . $d006);
        $q = static fn (string $v): string => Literal::texto($v);
        $produtos = $banco->consultar('SELECT *, D009_IPI_compra(' . $q($empresa) . ',D009_Id,' . $q($fornecedor) . ',' . $q($d006) . ",'1'," . (int) $acp . ',NULL) AS Aliquota_IPI,'
            . ' D009_IPI_compra(' . $q($empresa) . ',D009_Id,' . $q($fornecedor) . ',' . $q($d006) . ",'2'," . (int) $acp . ',NULL) AS Percentual_Reducao_IPI,'
            . " IFNULL(D009_Origem_Mercadoria, '') AS D009_Origem_Mercadoria FROM D001"
            . ' LEFT JOIN D049 ON D001_Id=D049_D001_Id LEFT JOIN D009 ON D049_Id=D009_D049_Id LEFT JOIN D037 ON D037_Id=D001_D037_Id'
            . ' LEFT JOIN D005 ON D005_Id=D001_D005_Id OR D005_Id = (SELECT T025_D005_Id FROM D001 LEFT JOIN T025 ON T025_D015_Id=D001_D015_Id AND T025_D002_Id=D001_D002_Id WHERE D001_Id=D001_Id LIMIT 1)'
            . ' LEFT JOIN D149 ON D005_Id=D149_D005_Id AND D149_C004_Id=' . $empresa . ' LEFT JOIN D088 ON D088_Id=D149_D088_Id'
            . ' WHERE D009_Id=' . $cab['T225_D009_Id'] . ' LIMIT 1');
        if (!is_array($cfops) || !is_array($produtos)) {
            return array('passos' => array(), 'erro' => Itens::FALHA);
        }
        $c = $cfops[0] ?? array();
        $p = $produtos[0] ?? null;
        if ($p === null) {
            return array('passos' => array(), 'erro' => 'Não foram encontrados dados fiscais para o produto ' . $cab['D001_Codigo_Produto'] . '.');
        }
        return array('passos' => self::gravar($id, $cab, DaCotacao::calcular($cab, $c, $p, $origem, $acp)), 'erro' => '');
    }

    /** O UPDATE da T225 e da T224 (EST016.php:4934-4991) e a T225A (4993-5046). */
    private static function gravar(string $id, array $cab, array $a): array
    {
        $num = static fn (mixed $v): string => is_numeric($v) ? (string) $v : '0';
        $txt = static fn (mixed $v): string => Literal::texto((string) $v);
        $campos = array();
        if (($cab['T224_Flag_Calcular_IPI'] ?? '') === 'S') {
            $campos += array('T225_Aliquota_IPI' => $num($a['Aliquota_IPI']), 'T225_Percentual_Reducao_IPI' => $num($a['Percentual_Reducao_IPI']),
                'T225_Situacao_Tributaria_IPI' => $num($a['Situacao_Tributaria_IPI']));
        }
        if (($cab['T224_Flag_Calcular_ICMS'] ?? '') === 'S') {
            $campos += array('T225_Aliquota_ICMS' => $num($a['Aliquota_ICMS']), 'T225_Percentual_Reducao_ICMS' => $num($a['Percentual_Reducao_ICMS']),
                'T224_Aliquota_ICMS' => $num($a['Aliquota_ICMS']), 'T224_Percentual_Reducao_ICMS' => $num($a['Percentual_Reducao_ICMS']));
        }
        if (($cab['T224_Flag_Calcular_ST'] ?? '') === 'S') {
            $campos += array('T225_Percentual_Reducao_ICMS_ST' => $num($a['Percentual_Reducao_ICMS_ST']), 'T225_Flag_ST' => 'D006_Flag_Substituicao_Tributaria',
                'T225_ST_VA' => $num($a['ST_VA']), 'T225_ST_ICMS_Interno' => $num($a['ST_ICMS_Interno']), 'T225_ICMS_Inter_Estadual' => $num($a['ICMS_Inter_Estadual']),
                'T225_ICMS_Inter_Estadual_MVA' => $num($a['ST_ICMS_Inter_Estadual_MVA']), 'T225_ST_ICMS_Interno_MVA' => $num($a['ST_ICMS_Interno_MVA']));
        }
        $campos += array('T225_D005_Id' => $num($a['D005_Id']), 'T225_D059_Id' => $num($a['D059_Id']));
        // 4966-4986: o PIS e a COFINS do fornecedor, quando ele tem situação própria; senão os do CFOP.
        $pisCofins = (string) ($cab['D024_Situacao_Tributaria_PIS_COFINS'] ?? '');
        $daEmpresa = array('T225_Flag_Isento_PIS' => 'D006_Flag_Isento_PIS', 'T225_Aliquota_PIS' => 'if(D149_Aliquota_PIS>0,D149_Aliquota_PIS,C004_Percentual_PIS)',
            'T225_Flag_Isento_COFINS' => 'D006_Flag_Isento_COFINS', 'T225_Aliquota_COFINS' => 'if(D149_Aliquota_COFINS>0,D149_Aliquota_COFINS,C004_Percentual_COFINS)');
        if ($pisCofins !== '') {
            $campos += array('T225_Situacao_Tributaria_PIS' => $txt($pisCofins), 'T225_Situacao_Tributaria_COFINS' => $txt($pisCofins));
            $campos += ($cab['D024_Flag_Isento_PIS_COFINS'] ?? '') === 'S'
                ? array('T225_Flag_Isento_PIS' => "'S'", 'T225_Aliquota_PIS' => '0', 'T225_Flag_Isento_COFINS' => "'S'", 'T225_Aliquota_COFINS' => '0')
                : $daEmpresa;
        } else {
            $campos += $daEmpresa + array('T225_Situacao_Tributaria_PIS' => 'D006_Situacao_Tributaria_PIS', 'T225_Situacao_Tributaria_COFINS' => 'D006_Situacao_Tributaria_COFINS');
        }
        $campos += array('T225_Classificacao_Fiscal' => $txt($a['Classificacao_Fiscal']), 'T225_Flag_Situacao_Tributaria' => $txt($a['Flag_Situacao_Tributaria']),
            'T225_Peso_Unitario' => $num($cab['D001_Peso_Unitario_Kg'] ?? 0));
        $auxiliar = array(
            'T225A_Percentual_Reducao_ICMS_IE_ST' => $num($a['Percentual_Reducao_ICMS_IE_ST']),
            'T225A_Percentual_Reducao_ICMS_INT_ST' => $num($a['Percentual_Reducao_ICMS_INT_ST']),
            'T225A_Aliquota_FCP' => $num($a['Percentual_FCP']),
        );
        foreach (array('', '_Regular') as $s) {
            $auxiliar += array(
                'T225A_Situacao_Tributaria_CBS_IBS' . $s => $txt($a['Situacao_Tributaria_CBS_IBS' . $s]),
                'T225A_Classificacao_Tributaria_CBS_IBS' . $s => $txt($a['Classificacao_Tributaria_CBS_IBS' . $s]),
                'T225A_Aliquota_CBS' . $s => $num($a['Aliquota_CBS' . $s]), 'T225A_Aliquota_IBS_UF' . $s => $num($a['Aliquota_IBS_UF' . $s]),
                'T225A_Aliquota_IBS_Municipal' . $s => $num($a['Aliquota_IBS_Municipal' . $s]), 'T225A_Percentual_Reducao_CBS' . $s => $num($a['Percentual_Reducao_CBS' . $s]),
                'T225A_Percentual_Reducao_IBS_UF' . $s => $num($a['Percentual_Reducao_IBS_UF' . $s]),
                'T225A_Percentual_Reducao_IBS_Municipal' . $s => $num($a['Percentual_Reducao_IBS_Municipal' . $s]),
            );
            if ($s === '') {
                $auxiliar += array('T225A_Percentual_Diferimento_CBS' => $num($a['Percentual_Diferimento_CBS']),
                    'T225A_Percentual_Diferimento_IBS_UF' => $num($a['Percentual_Diferimento_IBS_UF']),
                    'T225A_Percentual_Diferimento_IBS_Municipal' => $num($a['Percentual_Diferimento_IBS_Municipal']));
            }
        }
        $pares = implode(', ', array_map(static fn (string $k, string $v): string => $k . ' = ' . $v, array_keys($campos), $campos));
        return array(
            'UPDATE T225 LEFT JOIN D006 ON D006_Id=T225_D006_Id LEFT JOIN T224 ON T224_Id=T225_T224_Id LEFT JOIN C004 ON C004_Id=T224_C004_Id'
            . ' LEFT JOIN D005 ON D005_Id=T225_D005_Id LEFT JOIN D149 ON D005_Id=D149_D005_Id AND D149_C004_Id=C004_Id'
            . ' SET ' . $pares . ' WHERE T225_Id = ' . $id,
            'INSERT INTO T225A (T225A_T225_Id, T225A_T006_Id, ' . implode(', ', array_keys($auxiliar)) . ') VALUES (' . $id . ', 0, ' . implode(', ', $auxiliar) . ')'
            . ' ON DUPLICATE KEY UPDATE ' . implode(', ', array_map(static fn (string $k): string => $k . ' = VALUES(' . $k . ')', array_keys($auxiliar))),
        );
    }
}
