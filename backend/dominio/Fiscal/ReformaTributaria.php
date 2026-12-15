<?php

namespace Fx\Dominio\Fiscal;

/**
 * O catálogo da Reforma Tributária (CBS/IBS): as CSTs e as classificações tributárias (cClassTrib) das
 * tabelas oficiais da SEFAZ, e as alíquotas que a tabela dá a uma classificação. Reescrito da classe
 * ReformaTributaria do legado (src/hardness3/bibliotecas/classes/ReformaTributaria.php:238-480), que não é
 * chamada (ADR 0021).
 *
 * Os dados ficam em tabelas/: a CST saiu da constante TABELA_CST_JSON do legado, e a cClassTrib é a
 * publicação oficial de 22/06/2026. Para atualizar, troque o arquivo pela publicação nova do portal
 * da SEFAZ ("Tabela de Código de Classificação Tributária da RT") e acerte CCLASSTRIB.
 */
final class ReformaTributaria
{
    private const CST = __DIR__ . '/tabelas/cst-ibs-cbs.json';
    private const CCLASSTRIB = __DIR__ . '/tabelas/cclass-2026-06-22.json';

    // As alíquotas de teste do período de transição (ReformaTributaria.php:21-23).
    private const ALIQUOTA_CBS = 0.9;
    private const ALIQUOTA_IBS_UF = 0.1;
    private const ALIQUOTA_IBS_MUNICIPAL = 0;

    /** @var array<string, array<string, string>>|null */
    private static ?array $csts = null;
    /** @var array<string, array<string, mixed>>|null */
    private static ?array $classificacoes = null;

    /** @return array<string, string> código da CST => "código - descrição", na ordem da tabela oficial */
    public function csts(): array
    {
        $saida = array();
        foreach (self::tabelaCst() as $codigo => $cst) {
            $saida[(string) $codigo] = $codigo . ' - ' . $cst['Descrição CST-IBS/CBS'];
        }
        return $saida;
    }

    /** @return array<string, string> cClassTrib => "código - nome", só as da CST $cst; nenhuma sem CST */
    public function classificacoes(string $cst): array
    {
        $saida = array();
        foreach (self::tabelaClassificacao() as $codigo => $classificacao) {
            if ($cst !== '' && (string) $classificacao['CST-IBS/CBS'] === $cst) {
                $saida[(string) $codigo] = $codigo . ' - ' . $classificacao['Nome cClassTrib'];
            }
        }
        return $saida;
    }

    /** Os indicadores da CST (ind_gIBSCBS, ind_gTransfCred, ind_gAjusteCompet...): '1' quando o grupo vai no XML. */
    public function indicadorDaCst(string $cst, string $indicador): bool
    {
        return (string) (self::tabelaCst()[$cst][$indicador] ?? '0') === '1';
    }

    /** Os indicadores da classificação (ind_gTribRegular, ind_gEstornoCred...). */
    public function indicadorDaClassificacao(string $classificacao, string $indicador): bool
    {
        return (string) (self::tabelaClassificacao()[$classificacao][$indicador] ?? '0') === '1';
    }

    public function existeCst(string $cst): bool
    {
        return isset(self::tabelaCst()[$cst]);
    }

    public function pertence(string $classificacao, string $cst): bool
    {
        return (string) (self::tabelaClassificacao()[$classificacao]['CST-IBS/CBS'] ?? '') === $cst && $cst !== '';
    }

    /**
     * As alíquotas e percentuais da classificação (ReformaTributaria.php:416-480). A alíquota só vale
     * quando a classificação tem alíquota e não tem tributação regular (NT RTC v1.34, exceções UB18-10,
     * UB56-10 e UB37-10); o diferimento é 100% quando a CST difere; a redução vem da classificação.
     * Classificação vazia ou fora da tabela: tudo zero.
     *
     * @return array{aliquotaCbs: float, aliquotaIbsUf: float, aliquotaIbsMunicipal: float, percentualReducaoCbs: float, percentualReducaoIbsUf: float, percentualReducaoIbsMunicipal: float, percentualDiferimentoCbs: float, percentualDiferimentoIbsUf: float, percentualDiferimentoIbsMunicipal: float}
     */
    public function aliquotas(string $classificacao): array
    {
        $dados = self::tabelaClassificacao()[$classificacao] ?? null;
        if ($dados === null) {
            return array_fill_keys(array('aliquotaCbs', 'aliquotaIbsUf', 'aliquotaIbsMunicipal', 'percentualReducaoCbs', 'percentualReducaoIbsUf', 'percentualReducaoIbsMunicipal', 'percentualDiferimentoCbs', 'percentualDiferimentoIbsUf', 'percentualDiferimentoIbsMunicipal'), 0.0);
        }
        $temAliquota = $dados['Tipo de Alíquota'] !== 'Sem alíquota' && (string) $dados['ind_gTribRegular'] !== '1';
        $diferimento = (string) (self::tabelaCst()[(string) $dados['CST-IBS/CBS']]['ind_gDif'] ?? '0') === '1' ? 100.0 : 0.0;
        return array(
            'aliquotaCbs' => $temAliquota ? self::ALIQUOTA_CBS : 0.0,
            'aliquotaIbsUf' => $temAliquota ? self::ALIQUOTA_IBS_UF : 0.0,
            'aliquotaIbsMunicipal' => $temAliquota ? (float) self::ALIQUOTA_IBS_MUNICIPAL : 0.0,
            'percentualReducaoCbs' => (float) $dados['pRedCBS'],
            'percentualReducaoIbsUf' => (float) $dados['pRedIBS'],
            'percentualReducaoIbsMunicipal' => (float) $dados['pRedIBS'],
            'percentualDiferimentoCbs' => $diferimento,
            'percentualDiferimentoIbsUf' => $diferimento,
            'percentualDiferimentoIbsMunicipal' => $diferimento,
        );
    }

    /** @return array<string, array<string, string>> */
    private static function tabelaCst(): array
    {
        return self::$csts ??= self::ler(self::CST);
    }

    /** @return array<string, array<string, mixed>> */
    private static function tabelaClassificacao(): array
    {
        return self::$classificacoes ??= self::ler(self::CCLASSTRIB);
    }

    private static function ler(string $arquivo): array
    {
        $dados = json_decode((string) file_get_contents($arquivo), true);
        if (!is_array($dados)) {
            throw new \RuntimeException('Tabela da Reforma ilegível: ' . basename($arquivo));
        }
        return $dados;
    }
}
