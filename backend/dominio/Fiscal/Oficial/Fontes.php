<?php

declare(strict_types=1);

namespace Fx\Dominio\Fiscal\Oficial;

use Fx\Framework\Banco\Conexao;

/**
 * Lê as fontes do modelo fiscal novo e devolve as linhas no formato das tabelas fx_fis_*:
 *
 * - NCM: o JSON do Portal Único Siscomex (classif/api/publico/nomenclatura/download/json), com
 *   Data_Ultima_Atualizacao_NCM ("Vigente em DD/MM/AAAA"), Ato e a lista Nomenclaturas.
 * - TIPI e CEST: planilha salva em CSV (; ou ,) com cabeçalho. A Receita publica a TIPI em
 *   planilha e o CEST sai do Convênio ICMS 142/18; nenhum dos dois tem arquivo de máquina estável.
 * - Interestaduais: a regra das Resoluções do Senado 22/1989 (7% do Sul e Sudeste, menos o ES,
 *   para Norte, Nordeste, Centro-Oeste e ES; 12% no resto) e 13/2012 (4% no importado).
 * - Internas por UF: não há fonte única; o ponto de partida é a D053 da empresa (a alíquota
 *   interna da UF de destino que o cálculo de hoje usa).
 */
final class Fontes
{
    public const SUL_SUDESTE_MENOS_ES = array('MG', 'PR', 'RJ', 'RS', 'SC', 'SP');
    public const UFS = array('AC', 'AL', 'AM', 'AP', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MG', 'MS', 'MT', 'PA', 'PB', 'PE', 'PI',
        'PR', 'RJ', 'RN', 'RO', 'RR', 'RS', 'SC', 'SE', 'SP', 'TO');
    public const URL_NCM = 'https://portalunico.siscomex.gov.br/classif/api/publico/nomenclatura/download/json?perfil=PUBLICO';

    /** @return array{vigencia: string, versao: string, linhas: list<array<string, string>>}|string */
    public static function ncm(string $conteudo): array|string
    {
        $json = json_decode($conteudo, true);
        if (!is_array($json) || !is_array($json['Nomenclaturas'] ?? null)) {
            return 'o arquivo não é o JSON da NCM do Siscomex (falta a lista Nomenclaturas)';
        }
        $vigencia = date('Y-m-d');
        $quando = (string) ($json['Data_Ultima_Atualizacao_NCM'] ?? '');
        if (preg_match('#(\d{2})/(\d{2})/(\d{4})#', $quando, $m) === 1) {
            $vigencia = $m[3] . '-' . $m[2] . '-' . $m[1];
        }
        $linhas = array();
        foreach ($json['Nomenclaturas'] as $n) {
            if (!is_array($n)) {
                continue;
            }
            $codigo = preg_replace('/\D/', '', (string) ($n['Codigo'] ?? '')) ?? '';
            if ($codigo === '' || strlen($codigo) > 8) {
                continue;
            }
            $fim = self::data((string) ($n['Data_Fim'] ?? ''));
            if ($fim !== '' && $fim < $vigencia) {
                continue;
            }
            $ato = trim(trim((string) ($n['Tipo_Ato_Ini'] ?? '')) . ' ' . trim((string) ($n['Numero_Ato_Ini'] ?? ''))
                . (trim((string) ($n['Ano_Ato_Ini'] ?? '')) !== '' ? '/' . trim((string) $n['Ano_Ato_Ini']) : ''));
            $linhas[] = array(
                'codigo' => $codigo,
                'descricao' => mb_substr(self::limpar((string) ($n['Descricao'] ?? '')), 0, 1000),
                'ato' => mb_substr($ato, 0, 120),
                'inicio' => self::data((string) ($n['Data_Inicio'] ?? '')),
            );
        }
        if ($linhas === array()) {
            return 'o JSON da NCM veio sem nenhum código';
        }
        $versao = trim($quando . ' · ' . (string) ($json['Ato'] ?? ''), ' ·');
        return array('vigencia' => $vigencia, 'versao' => mb_substr($versao, 0, 200), 'linhas' => $linhas);
    }

    /** @return list<array<string, string>>|string linhas ncm, ex, aliquota (número com 2 casas ou NT) */
    public static function tipi(string $conteudo): array|string
    {
        $tabela = self::csv($conteudo, array('ncm' => array('ncm', 'codigo', 'codigo ncm', 'classificacao'), 'ex' => array('ex'),
            'aliquota' => array('aliquota', 'aliquota (%)', 'aliq', 'ipi', 'aliquota ipi')));
        if (is_string($tabela)) {
            return $tabela;
        }
        $linhas = array();
        foreach ($tabela as $l) {
            $ncm = preg_replace('/\D/', '', $l['ncm'] ?? '') ?? '';
            if (strlen($ncm) !== 8) {
                continue;
            }
            $ex = preg_replace('/\D/', '', $l['ex'] ?? '') ?? '';
            $linhas[] = array('ncm' => $ncm, 'ex' => $ex === '' ? '' : str_pad($ex, 2, '0', STR_PAD_LEFT), 'aliquota' => self::aliquota($l['aliquota'] ?? ''));
        }
        return $linhas === array() ? 'nenhuma linha com NCM de 8 dígitos (colunas: ncm, ex, aliquota)' : $linhas;
    }

    /** @return list<array<string, string>>|string linhas cest, ncm, segmento, descricao (uma por NCM do CEST) */
    public static function cest(string $conteudo): array|string
    {
        $tabela = self::csv($conteudo, array('cest' => array('cest', 'codigo cest'), 'ncm' => array('ncm', 'ncm/sh', 'ncm sh'),
            'segmento' => array('segmento'), 'descricao' => array('descricao', 'descricao do produto')));
        if (is_string($tabela)) {
            return $tabela;
        }
        $linhas = array();
        foreach ($tabela as $l) {
            $cest = preg_replace('/\D/', '', $l['cest'] ?? '') ?? '';
            if (strlen($cest) !== 7) {
                continue;
            }
            // Um CEST pode listar várias NCMs (ou só a posição, 4 a 8 dígitos).
            foreach (preg_split('/[\s,;\/]+/', str_replace('.', '', $l['ncm'] ?? '')) ?: array() as $ncm) {
                if (preg_match('/^\d{2,8}$/', $ncm) !== 1) {
                    continue;
                }
                $linhas[] = array('cest' => $cest, 'ncm' => $ncm, 'segmento' => mb_substr(trim($l['segmento'] ?? ''), 0, 200),
                    'descricao' => mb_substr(trim($l['descricao'] ?? ''), 0, 1000));
            }
        }
        return $linhas === array() ? 'nenhuma linha com CEST de 7 dígitos (colunas: cest, ncm, segmento, descricao)' : $linhas;
    }

    /** @return list<array<string, string>> todas as operações entre UFs diferentes */
    public static function interestaduais(): array
    {
        $sete = array_values(array_diff(self::UFS, self::SUL_SUDESTE_MENOS_ES));
        $linhas = array();
        foreach (self::UFS as $origem) {
            foreach (self::UFS as $destino) {
                if ($origem === $destino) {
                    continue;
                }
                $aliquota = in_array($origem, self::SUL_SUDESTE_MENOS_ES, true) && in_array($destino, $sete, true) ? '7.00' : '12.00';
                $linhas[] = array('uf_origem' => $origem, 'uf_destino' => $destino, 'aliquota' => $aliquota, 'aliquota_importado' => '4.00',
                    'fcp' => '', 'fonte' => 'oficial');
            }
        }
        return $linhas;
    }

    /**
     * A alíquota interna de cada UF como a D053 da empresa guarda hoje: D053_ST_ICMS_Interno (a
     * que o DIFAL e a ST usam) e, sem ela, a do contribuinte da própria UF; o FCP é o da UF.
     *
     * @return list<array<string, string>>|string
     */
    public static function internasDaBase(Conexao $banco, int $empresa): array|string
    {
        $linhas = $banco->consultar(
            'SELECT COALESCE(NULLIF(D053_UF, \'\'), D018_UF) AS uf, D053_ST_ICMS_Interno, D053_Aliquota_ICMS_2, D053_Percentual_FCP,'
            . ' C004_Uf FROM D053 LEFT JOIN D018 ON D018_Id = D053_D018_Id LEFT JOIN C004 ON C004_Id = D053_C004_Id'
            . ' WHERE D053_C004_Id = ?',
            array($empresa)
        );
        if ($linhas === false) {
            return 'não leu a D053: ' . $banco->erro();
        }
        $saida = array();
        foreach ($linhas as $l) {
            $uf = strtoupper(trim((string) ($l['uf'] ?? '')));
            if (!in_array($uf, self::UFS, true)) {
                continue;
            }
            $interna = (float) ($l['D053_ST_ICMS_Interno'] ?? 0);
            if ($interna <= 0 && $uf === strtoupper(trim((string) ($l['C004_Uf'] ?? '')))) {
                $interna = (float) ($l['D053_Aliquota_ICMS_2'] ?? 0);
            }
            if ($interna <= 0) {
                continue;
            }
            $fcp = (float) ($l['D053_Percentual_FCP'] ?? 0);
            $saida[] = array('uf_origem' => $uf, 'uf_destino' => $uf, 'aliquota' => number_format($interna, 2, '.', ''),
                'aliquota_importado' => '', 'fcp' => $fcp > 0 ? number_format($fcp, 2, '.', '') : '', 'fonte' => 'base');
        }
        return $saida === array() ? 'a D053 da empresa ' . $empresa . ' não tem alíquota interna' : $saida;
    }

    /**
     * Uma planilha em CSV com cabeçalho; as colunas se acham pelos nomes aceitos (sem acento, em
     * minúsculas). A primeira de $colunas é obrigatória.
     *
     * @param array<string, list<string>> $colunas nome interno => nomes aceitos no cabeçalho
     * @return list<array<string, string>>|string
     */
    public static function csv(string $conteudo, array $colunas): array|string
    {
        if (!mb_check_encoding($conteudo, 'UTF-8')) {
            $conteudo = mb_convert_encoding($conteudo, 'UTF-8', 'ISO-8859-1');
        }
        $conteudo = preg_replace('/^\xEF\xBB\xBF/', '', $conteudo) ?? $conteudo;
        $linhas = preg_split('/\r\n|\r|\n/', $conteudo) ?: array();
        $cabecalho = null;
        $separador = ';';
        $posicao = array();
        $saida = array();
        foreach ($linhas as $texto) {
            if (trim($texto) === '') {
                continue;
            }
            if ($cabecalho === null) {
                $separador = substr_count($texto, ';') >= substr_count($texto, ',') ? ';' : ',';
                $cabecalho = array_map(static fn (?string $c): string => self::nome((string) $c), str_getcsv($texto, $separador, '"', ''));
                foreach ($colunas as $interno => $aceitos) {
                    foreach ($cabecalho as $i => $nome) {
                        if (in_array($nome, $aceitos, true)) {
                            $posicao[$interno] = $i;
                            break;
                        }
                    }
                }
                $primeira = array_key_first($colunas);
                if ($primeira !== null && !isset($posicao[$primeira])) {
                    return 'a planilha não tem a coluna ' . $primeira . ' no cabeçalho (achei: ' . implode(', ', $cabecalho) . ')';
                }
                continue;
            }
            $campos = str_getcsv($texto, $separador, '"', '');
            $linha = array();
            foreach ($posicao as $interno => $i) {
                $linha[$interno] = trim((string) ($campos[$i] ?? ''));
            }
            $saida[] = $linha;
        }
        return $cabecalho === null ? 'a planilha está vazia' : $saida;
    }

    private static function nome(string $coluna): string
    {
        $sem = strtr(mb_strtolower(trim($coluna)), array('á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i',
            'ó' => 'o', 'õ' => 'o', 'ô' => 'o', 'ú' => 'u', 'ç' => 'c'));
        return trim((string) preg_replace('/\s+/', ' ', $sem));
    }

    private static function aliquota(string $valor): string
    {
        $valor = strtoupper(trim($valor));
        if ($valor === 'NT' || $valor === '') {
            return $valor;
        }
        $numero = str_replace(',', '.', (string) preg_replace('/[^\d,\.]/', '', $valor));
        return is_numeric($numero) ? number_format((float) $numero, 2, '.', '') : '';
    }

    private static function data(string $texto): string
    {
        if (preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', trim($texto), $m) === 1) {
            return $m[3] === '9999' ? '' : $m[3] . '-' . $m[2] . '-' . $m[1];
        }
        return '';
    }

    private static function limpar(string $texto): string
    {
        return trim((string) preg_replace('/\s+/', ' ', strip_tags(html_entity_decode($texto, ENT_QUOTES | ENT_HTML5, 'UTF-8'))));
    }
}
