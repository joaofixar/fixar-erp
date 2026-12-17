<?php

namespace Fx\Dominio\Financeiro\Cobranca\Retorno;

/**
 * O que fazer com uma ocorrência do retorno, dado o título que ela paga
 * (retorno_*.php: processarRetorno, com as diferenças abaixo).
 *
 * Baixa automática quando:
 * - o pago é o saldo; ou
 * - o pago é o saldo mais juros, IOF e outros créditos que o banco informou: esses entram como
 *   juros do título (o legado separava juros/IOF/outros em T020, mas só baixava depois de alguém
 *   autorizar a linha, porque marcava como divergente todo pago diferente do saldo); ou
 * - o pago é o saldo menos o desconto/abatimento que o banco concedeu (mais os acréscimos):
 *   entra como desconto do título; ou
 * - o pago passa do saldo sem explicação e a conta manda baixar o excedente como juros
 *   (D007_Baixar_Automatico_Valor_Excedido_Retorno = 'S', como no legado).
 * O resto fica pendente para a pessoa resolver: pago a menor, excedente sem autorização, título
 * não achado, já baixado.
 */
final class Decisao
{
    public const BAIXAR = 'baixar';
    public const PENDENTE = 'pendente';
    public const IGNORAR = 'ignorar';

    /**
     * @param array{saldo: float, aberto: bool}|null $titulo null quando não se achou o título
     * @return array{acao: string, juros: float, desconto: float, situacao: string}
     */
    public static function para(Titulo $ocorrencia, ?array $titulo, bool $excedenteAutomatico): array
    {
        if (!$ocorrencia->liquidacao) {
            return array('acao' => self::IGNORAR, 'juros' => 0.0, 'desconto' => 0.0, 'situacao' => 'Ocorrência ' . $ocorrencia->ocorrencia . ' (sem pagamento)');
        }
        if ($titulo === null) {
            return array('acao' => self::PENDENTE, 'juros' => 0.0, 'desconto' => 0.0, 'situacao' => 'Título não encontrado');
        }
        if (!$titulo['aberto']) {
            return array('acao' => self::PENDENTE, 'juros' => 0.0, 'desconto' => 0.0, 'situacao' => 'Título já baixado ou cancelado');
        }
        $saldo = round($titulo['saldo'], 2);
        $pago = round($ocorrencia->pago, 2);
        $acrescimos = round($ocorrencia->juros + $ocorrencia->iof + $ocorrencia->outros, 2);
        if ($pago <= 0) {
            return array('acao' => self::PENDENTE, 'juros' => 0.0, 'desconto' => 0.0, 'situacao' => 'Liquidação sem valor pago');
        }
        if (self::igual($pago, $saldo)) {
            return array('acao' => self::BAIXAR, 'juros' => 0.0, 'desconto' => 0.0, 'situacao' => 'Baixado');
        }
        if ($acrescimos > 0 && self::igual($pago, $saldo + $acrescimos)) {
            return array('acao' => self::BAIXAR, 'juros' => $acrescimos, 'desconto' => 0.0, 'situacao' => 'Baixado com juros');
        }
        $abatido = round($ocorrencia->desconto + $ocorrencia->abatimento, 2);
        if ($abatido > 0 && $abatido < $saldo && self::igual($pago, $saldo + $acrescimos - $abatido)) {
            return array('acao' => self::BAIXAR, 'juros' => $acrescimos, 'desconto' => $abatido, 'situacao' => 'Baixado com desconto do banco');
        }
        if ($pago > $saldo) {
            return $excedenteAutomatico
                ? array('acao' => self::BAIXAR, 'juros' => round($pago - $saldo, 2), 'desconto' => 0.0, 'situacao' => 'Baixado com excedente como juros')
                : array('acao' => self::PENDENTE, 'juros' => 0.0, 'desconto' => 0.0, 'situacao' => 'Pago a maior');
        }
        return array('acao' => self::PENDENTE, 'juros' => 0.0, 'desconto' => 0.0, 'situacao' => 'Pago a menor');
    }

    private static function igual(float $a, float $b): bool
    {
        return abs($a - $b) < 0.005;
    }
}
