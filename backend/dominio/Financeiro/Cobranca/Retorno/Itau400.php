<?php

namespace Fx\Dominio\Financeiro\Cobranca\Retorno;

use Fx\Dominio\Financeiro\Cobranca\Retorno\Posicoes as P;

/**
 * Retorno CNAB 400 do Itaú (layouts_remessa/341/retorno_341.php). O Itaú devolve no "valor
 * principal" o que creditou em conta, sem a tarifa: o pago é principal + tarifa, como no legado.
 */
final class Itau400
{
    /** 06 liquidação normal, 08 liquidação em cartório (retorno_341.php: processarRetorno). */
    public const LIQUIDACAO = array('06', '08');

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
            $tarifa = P::valor($l, 176, 188);
            $titulos[] = new Titulo(
                linha: $n + 1,
                texto: rtrim($l),
                ocorrencia: $ocorrencia,
                liquidacao: in_array($ocorrencia, self::LIQUIDACAO, true),
                nossoNumero: P::texto($l, 63, 70),
                usoEmpresa: P::texto($l, 38, 62),
                documento: P::texto($l, 117, 126),
                carteira: P::texto($l, 83, 85),
                dataOcorrencia: P::data($l, 111, 116),
                dataCredito: P::data($l, 296, 301),
                vencimento: P::data($l, 147, 152),
                valor: P::valor($l, 153, 165),
                pago: round(P::valor($l, 254, 266) + $tarifa, 2),
                tarifa: $tarifa,
                juros: P::valor($l, 267, 279),
                desconto: P::valor($l, 241, 253),
                abatimento: P::valor($l, 228, 240),
                iof: P::valor($l, 215, 227),
                outros: P::valor($l, 280, 292),
                bancoRecebedor: P::texto($l, 166, 168),
                agenciaRecebedora: P::texto($l, 169, 172),
                especie: P::texto($l, 174, 175),
                motivo: P::texto($l, 378, 385),
            );
        }
        return new Arquivo(
            banco: '341',
            layout: '400',
            data: P::data($h, 95, 100),
            agencia: P::semZeros(P::texto($h, 27, 30)),
            conta: P::semZeros(P::texto($h, 33, 37)),
            contaDv: P::texto($h, 38, 38),
            convenio: '',
            header: rtrim($h),
            trailer: rtrim($linhas[count($linhas) - 1]),
            titulos: $titulos,
        );
    }
}
