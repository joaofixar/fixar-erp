<?php

namespace Fx\Dominio\Financeiro\Cobranca\Bancos;

use Fx\Dominio\Financeiro\Cobranca\Conta;
use Fx\Dominio\Financeiro\Cobranca\Digitos;

/**
 * Santander (033), carteira 101/102. Campo livre = 9 + código do beneficiário(7) + nosso número(13)
 * + IOF(0) + carteira(3); nosso número = 00000 + sequencial(7) + DV módulo 11 (10 e 11 viram 0)
 * (hardness/boleto/include/gerar_033.php).
 */
final class Santander implements BancoDeCobranca
{
    public function numero(): string
    {
        return '033';
    }

    public function nome(): string
    {
        return 'Santander';
    }

    public function problemaNaConta(Conta $conta): ?string
    {
        if (strlen($conta->carteira) !== 3) {
            return 'Informe a carteira do Santander (3 dígitos, por exemplo 101) no cadastro da conta.';
        }
        if ($conta->codigoCedente === '' || strlen($conta->codigoCedente) > 7) {
            return 'Informe o código do beneficiário do Santander (até 7 dígitos) no campo Código Cedente da conta.';
        }
        return null;
    }

    private function sequencia(string $sequencia): string
    {
        $limpa = ltrim($sequencia, '0');
        if (strlen($limpa) > 7) {
            throw new \InvalidArgumentException('O nosso número do Santander passou de 7 dígitos: ' . $sequencia);
        }
        return str_pad($limpa === '' ? '0' : $limpa, 7, '0', STR_PAD_LEFT);
    }

    public static function dv(string $nn7): int
    {
        $digito = 11 - Digitos::resto11($nn7);
        return $digito >= 10 ? 0 : $digito;
    }

    public function campoLivre(Conta $conta, string $sequencia): string
    {
        return '9' . str_pad($conta->codigoCedente, 7, '0', STR_PAD_LEFT) . $this->nossoNumero($conta, $sequencia) . '0' . $conta->carteira;
    }

    public function nossoNumero(Conta $conta, string $sequencia): string
    {
        $nn = $this->sequencia($sequencia);
        return '00000' . $nn . self::dv($nn);
    }

    public function nossoNumeroImpresso(Conta $conta, string $gravado): string
    {
        return $gravado;
    }

    public function sequenciaDoNossoNumero(Conta $conta, string $gravado): string
    {
        $so = preg_replace('/\D/', '', $gravado) ?? '';
        return substr($so, -8, 7);
    }

    public function agenciaCodigo(Conta $conta): string
    {
        return str_pad($conta->agencia, 4, '0', STR_PAD_LEFT) . ' / ' . str_pad($conta->codigoCedente, 7, '0', STR_PAD_LEFT);
    }

    public function localDePagamento(): string
    {
        return 'PAGÁVEL PREFERENCIALMENTE NO BANCO SANTANDER';
    }
}
