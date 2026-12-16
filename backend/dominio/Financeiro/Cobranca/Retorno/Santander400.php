<?php

namespace Fx\Dominio\Financeiro\Cobranca\Retorno;

use Fx\Dominio\Financeiro\Cobranca\Retorno\Posicoes as P;

/**
 * Retorno CNAB 400 do Santander (layouts_remessa/033/retorno_033.php; manual "Cobrança – Grupo
 * Santander", 10/2009). A conta é achada pelo código do beneficiário (header 111-117).
 */
final class Santander400
{
    /** 06 liquidação, 07 por conta, 08 por saldo; 17 liquidado em cartório só com data de crédito. */
    public const LIQUIDACAO = array('06', '07', '08');

    /** @param list<string> $linhas */
    public static function ler(array $linhas): Arquivo
    {
        $h = $linhas[0];
        $titulos = array();
        foreach ($linhas as $n => $l) {
            if ($n === 0 || $l[0] !== '1') {
                continue;
            }
            $ocorrencia = P::texto($l, 109, 110);
            $credito = P::data($l, 296, 301);
            $titulos[] = new Titulo(
                linha: $n + 1,
                texto: rtrim($l),
                ocorrencia: $ocorrencia,
                liquidacao: in_array($ocorrencia, self::LIQUIDACAO, true) || ($ocorrencia === '17' && $credito !== ''),
                nossoNumero: P::texto($l, 63, 70),
                usoEmpresa: P::texto($l, 38, 62),
                documento: P::texto($l, 117, 126),
                carteira: P::texto($l, 108, 108),
                dataOcorrencia: P::data($l, 111, 116),
                dataCredito: $credito,
                vencimento: P::data($l, 147, 152),
                valor: P::valor($l, 153, 165),
                pago: P::valor($l, 254, 266),
                tarifa: P::valor($l, 176, 188),
                juros: P::valor($l, 267, 279),
                desconto: P::valor($l, 241, 253),
                abatimento: P::valor($l, 228, 240),
                iof: P::valor($l, 215, 227),
                outros: P::valor($l, 280, 292),
                bancoRecebedor: P::texto($l, 166, 168),
                agenciaRecebedora: P::texto($l, 169, 173),
                especie: P::texto($l, 174, 175),
                motivo: trim(P::texto($l, 137, 139) . ' ' . P::texto($l, 140, 142) . ' ' . P::texto($l, 143, 145)),
            );
        }
        return new Arquivo(
            banco: '033',
            layout: '400',
            data: P::data($h, 95, 100),
            agencia: P::semZeros(P::texto($h, 27, 30)),
            conta: P::semZeros(P::texto($h, 31, 38)),
            contaDv: '',
            convenio: P::semZeros(P::texto($h, 111, 117)),
            header: rtrim($h),
            trailer: rtrim($linhas[count($linhas) - 1]),
            titulos: $titulos,
        );
    }
}
