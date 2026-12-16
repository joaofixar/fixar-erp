<?php

namespace Fx\Dominio\Financeiro\Cobranca\Retorno;

/**
 * Uma ocorrência de título no arquivo de retorno, já no formato comum aos bancos. Valores em
 * reais (float), datas em Y-m-d ('' quando o banco não informa).
 *
 * pago é o que o pagador pagou, juros incluídos, sem descontar a tarifa: é o que se compara com o
 * saldo do título. liquidacao diz se a ocorrência é de pagamento (cada banco tem os seus códigos).
 */
final class Titulo
{
    public function __construct(
        public readonly int $linha,
        public readonly string $texto,
        public readonly string $ocorrencia,
        public readonly bool $liquidacao,
        public readonly string $nossoNumero,
        public readonly string $usoEmpresa,
        public readonly string $documento,
        public readonly string $carteira,
        public readonly string $dataOcorrencia,
        public readonly string $dataCredito,
        public readonly string $vencimento,
        public readonly float $valor,
        public readonly float $pago,
        public readonly float $tarifa,
        public readonly float $juros,
        public readonly float $desconto,
        public readonly float $abatimento,
        public readonly float $iof,
        public readonly float $outros,
        public readonly string $bancoRecebedor = '',
        public readonly string $agenciaRecebedora = '',
        public readonly string $especie = '',
        public readonly string $motivo = '',
    ) {
    }

    /** O nosso número só com os dígitos, sem zeros à esquerda (o que se compara com a T117). */
    public function nossoNumeroLimpo(): string
    {
        return ltrim((string) preg_replace('/\D/', '', $this->nossoNumero), '0');
    }

    /** O id do boleto (T117) que a remessa mandou no campo de uso da empresa, ou ''. */
    public function boleto(): string
    {
        $limpo = trim($this->usoEmpresa);
        return ctype_digit($limpo) && (int) $limpo > 0 ? (string) (int) $limpo : '';
    }
}
