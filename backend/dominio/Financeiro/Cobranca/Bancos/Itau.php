<?php

namespace Fx\Dominio\Financeiro\Cobranca\Bancos;

use Fx\Dominio\Financeiro\Cobranca\Conta;
use Fx\Dominio\Financeiro\Cobranca\Digitos;

/**
 * Itaú (341), carteiras comuns (109, 112, 175...). Campo livre = carteira(3) + nosso número(8) + DAC
 * + agência(4) + conta(5) + DAC(agência+conta) + 000, com os DAC em módulo 10
 * (hardness/boleto/include/gerar_341.php). Na T117 o nosso número fica só com os 8 dígitos, como o
 * legado grava e a remessa manda (remessa_341_com_registro.php, posição 63-70); no boleto sai
 * "109/12345678-9".
 */
final class Itau implements BancoDeCobranca
{
    public function numero(): string
    {
        return '341';
    }

    public function nome(): string
    {
        return 'Itaú';
    }

    public function problemaNaConta(Conta $conta): ?string
    {
        if (strlen($conta->carteira) !== 3) {
            return 'Informe a carteira do Itaú (3 dígitos, por exemplo 109) no cadastro da conta.';
        }
        if ($conta->agencia === '' || $conta->conta === '' || strlen($conta->conta) > 5) {
            return 'A agência (4 dígitos) e a conta (5 dígitos, sem o DAC) do Itaú precisam estar no cadastro da conta.';
        }
        return null;
    }

    private function partes(Conta $conta, string $sequencia): array
    {
        $agencia = str_pad($conta->agencia, 4, '0', STR_PAD_LEFT);
        $numero = str_pad($conta->conta, 5, '0', STR_PAD_LEFT);
        $limpa = ltrim($sequencia, '0');
        if (strlen($limpa) > 8) {
            throw new \InvalidArgumentException('O nosso número do Itaú passou de 8 dígitos: ' . $sequencia);
        }
        $nn = str_pad($limpa === '' ? '0' : $limpa, 8, '0', STR_PAD_LEFT);
        $dac = Digitos::modulo10($agencia . $numero . $conta->carteira . $nn);
        return array($agencia, $numero, $nn, $dac);
    }

    public function campoLivre(Conta $conta, string $sequencia): string
    {
        [$agencia, $numero, $nn, $dac] = $this->partes($conta, $sequencia);
        return $conta->carteira . $nn . $dac . $agencia . $numero . Digitos::modulo10($agencia . $numero) . '000';
    }

    public function nossoNumero(Conta $conta, string $sequencia): string
    {
        return $this->partes($conta, $sequencia)[2];
    }

    public function nossoNumeroImpresso(Conta $conta, string $gravado): string
    {
        [, , $nn, $dac] = $this->partes($conta, $this->sequenciaDoNossoNumero($conta, $gravado));
        return $conta->carteira . '/' . $nn . '-' . $dac;
    }

    public function sequenciaDoNossoNumero(Conta $conta, string $gravado): string
    {
        if (preg_match('/\/(\d+)/', $gravado, $m) === 1) {
            return $m[1];
        }
        return substr(preg_replace('/\D/', '', $gravado) ?? '', 0, 8);
    }

    public function agenciaCodigo(Conta $conta): string
    {
        $agencia = str_pad($conta->agencia, 4, '0', STR_PAD_LEFT);
        $numero = str_pad($conta->conta, 5, '0', STR_PAD_LEFT);
        return $agencia . '/' . $numero . '-' . Digitos::modulo10($agencia . $numero);
    }

    public function localDePagamento(): string
    {
        return 'Até o vencimento, preferencialmente no Itaú. Após o vencimento, somente no Itaú.';
    }
}
