<?php

namespace Fx\Dominio\Financeiro\Cobranca\Retorno;

use Fx\Dominio\Financeiro\Cobranca\Retorno\Posicoes as P;

/**
 * Retorno CNAB 400 do Banco do Brasil, convênio de 7 dígitos (registro detalhe tipo 7;
 * layouts_remessa/001/retorno_001.php). O convênio de 6 dígitos (detalhe tipo 1) não é lido.
 */
final class BancoDoBrasil400
{
    /** 05 liquidado sem registro, 06 liquidação normal, 15 liquidação em cartório (retorno_001.php). */
    public const LIQUIDACAO = array('05', '06', '15');

    /** @param list<string> $linhas */
    public static function ler(array $linhas): Arquivo
    {
        $h = $linhas[0];
        $titulos = array();
        foreach ($linhas as $n => $l) {
            if ($n === 0) {
                continue;
            }
            if ($l[0] === '1') {
                throw new ArquivoInvalido('Retorno do Banco do Brasil com convênio de 6 dígitos ainda não é lido pelo sistema.');
            }
            if ($l[0] !== '7') {
                continue;
            }
            $ocorrencia = P::texto($l, 109, 110);
            $titulos[] = new Titulo(
                linha: $n + 1,
                texto: rtrim($l),
                ocorrencia: $ocorrencia,
                liquidacao: in_array($ocorrencia, self::LIQUIDACAO, true),
                nossoNumero: P::texto($l, 64, 80),
                usoEmpresa: P::texto($l, 39, 63),
                documento: P::texto($l, 117, 126),
                carteira: P::texto($l, 107, 108),
                dataOcorrencia: P::data($l, 111, 116),
                dataCredito: P::data($l, 176, 181),
                vencimento: P::data($l, 147, 152),
                valor: P::valor($l, 153, 165),
                pago: P::valor($l, 254, 266),
                tarifa: P::valor($l, 182, 188),
                juros: P::valor($l, 267, 279),
                desconto: P::valor($l, 241, 253),
                abatimento: P::valor($l, 228, 240),
                iof: P::valor($l, 215, 227),
                outros: P::valor($l, 280, 292),
                bancoRecebedor: P::texto($l, 166, 168),
                agenciaRecebedora: P::texto($l, 169, 172),
                especie: P::texto($l, 174, 175),
            );
        }
        $convenio = P::semZeros(P::texto($h, 150, 156));
        return new Arquivo(
            banco: '001',
            layout: '400',
            data: P::data($h, 95, 100),
            agencia: P::semZeros(P::texto($h, 27, 30)),
            conta: P::semZeros(P::texto($h, 32, 39)),
            contaDv: P::texto($h, 40, 40),
            convenio: $convenio !== '' ? $convenio : P::semZeros(P::texto($h, 41, 46)),
            header: rtrim($h),
            trailer: rtrim($linhas[count($linhas) - 1]),
            titulos: $titulos,
        );
    }
}
