<?php

namespace Fx\Dominio\Financeiro\Cobranca\Retorno;

use Fx\Dominio\Financeiro\Cobranca\Retorno\Posicoes as P;

/**
 * Retorno CNAB 240 do Banco do Brasil (layouts_remessa/001/retorno_001_CNAB240.php; FEBRABAN 240).
 * Cada título vem em dois segmentos, T e U, um atrás do outro. O legado contava linhas pares e
 * ímpares; aqui o segmento é lido da posição 14.
 */
final class BancoDoBrasil240
{
    /** 06 liquidação e 17 liquidação após baixa (FEBRABAN), mais 05 e 15 que o legado aceitava. */
    public const LIQUIDACAO = array('05', '06', '15', '17');

    /** @param list<string> $linhas */
    public static function ler(array $linhas): Arquivo
    {
        $h = $linhas[0];
        $titulos = array();
        $t = null;
        $nT = 0;
        foreach ($linhas as $n => $l) {
            if (substr($l, 7, 1) !== '3') {
                continue;
            }
            $segmento = substr($l, 13, 1);
            if ($segmento === 'T') {
                $t = $l;
                $nT = $n;
                continue;
            }
            if ($segmento !== 'U' || $t === null) {
                continue;
            }
            $u = $l;
            $ocorrencia = P::texto($t, 16, 17);
            $titulos[] = new Titulo(
                linha: $nT + 1,
                texto: rtrim($t) . "\n" . rtrim($u),
                ocorrencia: $ocorrencia,
                liquidacao: in_array($ocorrencia, self::LIQUIDACAO, true),
                nossoNumero: P::texto($t, 38, 57),
                usoEmpresa: P::texto($t, 106, 130),
                documento: P::texto($t, 59, 73),
                carteira: P::texto($t, 58, 58),
                dataOcorrencia: P::data($u, 138, 145),
                dataCredito: P::data($u, 146, 153),
                vencimento: P::data($t, 74, 81),
                valor: P::valor($t, 82, 96),
                pago: P::valor($u, 78, 92),
                tarifa: P::valor($t, 199, 213),
                juros: P::valor($u, 18, 32),
                desconto: P::valor($u, 33, 47),
                abatimento: P::valor($u, 48, 62),
                iof: P::valor($u, 63, 77),
                outros: P::valor($u, 123, 137),
                bancoRecebedor: P::texto($t, 97, 99),
                agenciaRecebedora: P::texto($t, 100, 104),
                motivo: P::texto($t, 214, 223),
            );
            $t = null;
        }
        return new Arquivo(
            banco: '001',
            layout: '240',
            data: P::data($h, 144, 151),
            agencia: P::semZeros(P::texto($h, 53, 57)),
            conta: P::semZeros(P::texto($h, 59, 70)),
            contaDv: P::texto($h, 71, 71),
            convenio: P::semZeros(P::texto($h, 33, 41)),
            header: rtrim($h),
            trailer: rtrim($linhas[count($linhas) - 1]),
            titulos: $titulos,
        );
    }
}
