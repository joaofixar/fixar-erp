<?php

declare(strict_types=1);

namespace Fx\Dominio\Fiscal\Nfe;

/**
 * O responsável técnico da NF-e (grupo infRespTec, NT 2018.005) e o CSRT, o código que a Sefaz dá ao
 * desenvolvedor para provar o vínculo entre o emitente e o software. O legado mandava o da Hardness, fixo
 * no código (nfe4_ext.class.php:3665). O FX ERP é da Fixar: ela se cadastra como responsável técnico e o
 * CSRT entra pelas variáveis de ambiente do serviço nfe (segredo; não vai ao banco nem ao git).
 *
 * A Sefaz-PR exige o CSRT desde 01/04/2025 (rejeição 974). Sem ele configurado para o ambiente da nota,
 * a nota de emitente do PR fica com o emissor do legado (NAO_ATENDE).
 */
final class ResponsavelTecnico
{
    /** UFs (código IBGE) que validam o CSRT. */
    public const UFS_COM_CSRT = array(41);

    /**
     * A configuração lida do ambiente: FX_NFE_RESP_CNPJ, _CONTATO, _EMAIL, _FONE e, por ambiente da Sefaz,
     * FX_NFE_CSRT_ID_PRODUCAO / FX_NFE_CSRT_PRODUCAO e FX_NFE_CSRT_ID_HOMOLOGACAO / FX_NFE_CSRT_HOMOLOGACAO.
     *
     * @param array<string, string|false> $ambiente getenv()
     * @return array<string, string>
     */
    public static function doAmbiente(array $ambiente): array
    {
        $ler = static fn (string $chave): string => trim((string) ($ambiente[$chave] ?? ''));
        return array_filter(array(
            'cnpj' => preg_replace('/\D/', '', $ler('FX_NFE_RESP_CNPJ')) ?? '',
            'contato' => $ler('FX_NFE_RESP_CONTATO'),
            'email' => $ler('FX_NFE_RESP_EMAIL'),
            'fone' => preg_replace('/\D/', '', $ler('FX_NFE_RESP_FONE')) ?? '',
            'idCSRT_1' => $ler('FX_NFE_CSRT_ID_PRODUCAO'),
            'CSRT_1' => $ler('FX_NFE_CSRT_PRODUCAO'),
            'idCSRT_2' => $ler('FX_NFE_CSRT_ID_HOMOLOGACAO'),
            'CSRT_2' => $ler('FX_NFE_CSRT_HOMOLOGACAO'),
        ), static fn (string $v): bool => $v !== '');
    }

    /**
     * O infRespTec da nota $n (linha da T007 com a C004), ou o motivo de ficar com o legado.
     *
     * @param array<string, string> $config doAmbiente(), ou o infRespTec pronto (chave CNPJ)
     * @return array<string, string>|string
     */
    public static function infRespTec(array $config, array $n): array|string
    {
        if (isset($config['CNPJ'])) {
            return $config;
        }
        $ambiente = (int) ($n['T007_Ambiente_NFe'] ?? 2) === 1 ? 1 : 2;
        $uf = (int) ($n['T007_Empresa_Usuaria_Codigo_Estado_IBGE'] ?? 0);
        $id = $config['idCSRT_' . $ambiente] ?? '';
        $csrt = $config['CSRT_' . $ambiente] ?? '';
        $comCsrt = ($config['cnpj'] ?? '') !== '' && $id !== '' && $csrt !== '';
        if (!$comCsrt && in_array($uf, self::UFS_COM_CSRT, true)) {
            return 'A Sefaz desta UF exige o CSRT do responsável técnico, ainda não configurado no serviço nfe'
                . ' (FX_NFE_RESP_CNPJ e FX_NFE_CSRT_*): a nota ' . XmlDaNota::NAO_ATENDE . ' por aqui.';
        }
        if (($config['cnpj'] ?? '') === '') {
            return XmlDaNota::responsavel($n);
        }
        $empresa = XmlDaNota::responsavel($n);
        return array_filter(array(
            'CNPJ' => $config['cnpj'],
            'xContato' => mb_substr($config['contato'] ?? $empresa['xContato'], 0, 60),
            'email' => $config['email'] ?? $empresa['email'],
            'fone' => $config['fone'] ?? $empresa['fone'],
            'idCSRT' => $comCsrt ? $id : '',
            'CSRT' => $comCsrt ? $csrt : '',
        ), static fn (string $v): bool => $v !== '');
    }
}
