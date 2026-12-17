<?php

namespace Fx\Dominio\Financeiro\Cobranca\Bancos;

use Fx\Dominio\Financeiro\Cobranca\Conta;
use Fx\Dominio\Financeiro\Cobranca\Digitos;

/**
 * Banco do Brasil (001), carteira 17/18, convênio de 6, 7 ou 8 dígitos
 * (hardness/boleto/include/gerar_001.php e funcoes_001.php).
 *
 * - 7 dígitos: nosso número = convênio(7) + sequencial(10), sem DV; campo livre = 000000 + NN(17) + carteira.
 * - 8 dígitos: NN = convênio(8) + sequencial(9) + "-" DV; campo livre = 000000 + NN(17) + carteira.
 * - 6 dígitos: NN = convênio(6) + sequencial(5) + "-" DV; campo livre = NN(11) + agência(4) + conta(8) + carteira.
 */
final class BancoDoBrasil implements BancoDeCobranca
{
    public function numero(): string
    {
        return '001';
    }

    public function nome(): string
    {
        return 'Banco do Brasil';
    }

    public function problemaNaConta(Conta $conta): ?string
    {
        if (!in_array(strlen($conta->convenio), array(6, 7, 8), true)) {
            return 'O convênio do Banco do Brasil (' . $conta->convenio . ') no cadastro da conta deve ter 6, 7 ou 8 dígitos.';
        }
        if (strlen($conta->carteira) !== 2) {
            return 'Informe a carteira do Banco do Brasil (17 ou 18) no cadastro da conta.';
        }
        return null;
    }

    private function tamanhoDaSequencia(Conta $conta): int
    {
        return match (strlen($conta->convenio)) {
            6 => 5,
            7 => 10,
            default => 9,
        };
    }

    private function nn(Conta $conta, string $sequencia): string
    {
        $tamanho = $this->tamanhoDaSequencia($conta);
        if (strlen(ltrim($sequencia, '0')) > $tamanho) {
            throw new \InvalidArgumentException('O nosso número ' . $sequencia . ' passou de ' . $tamanho . ' dígitos para o convênio ' . $conta->convenio . '.');
        }
        return $conta->convenio . str_pad(ltrim($sequencia, '0') === '' ? '0' : ltrim($sequencia, '0'), $tamanho, '0', STR_PAD_LEFT);
    }

    public function campoLivre(Conta $conta, string $sequencia): string
    {
        $nn = $this->nn($conta, $sequencia);
        if (strlen($conta->convenio) === 6) {
            return $nn . str_pad($conta->agencia, 4, '0', STR_PAD_LEFT) . str_pad($conta->conta, 8, '0', STR_PAD_LEFT) . $conta->carteira;
        }
        return '000000' . $nn . $conta->carteira;
    }

    public function nossoNumero(Conta $conta, string $sequencia): string
    {
        $nn = $this->nn($conta, $sequencia);
        return strlen($conta->convenio) === 7 ? $nn : $nn . '-' . self::dv($nn);
    }

    public function nossoNumeroImpresso(Conta $conta, string $gravado): string
    {
        return $gravado;
    }

    public function sequenciaDoNossoNumero(Conta $conta, string $gravado): string
    {
        $sem = explode('-', $gravado)[0];
        return substr($sem, strlen($conta->convenio));
    }

    /** O DV do BB (b001_modulo_11 com r = 0): soma × 10 mod 11, 10 vira X. */
    public static function dv(string $numero): string
    {
        $digito = (Digitos::soma11($numero) * 10) % 11;
        return $digito === 10 ? 'X' : (string) $digito;
    }

    public function agenciaCodigo(Conta $conta): string
    {
        $agencia = str_pad($conta->agencia, 4, '0', STR_PAD_LEFT);
        $numero = str_pad($conta->conta, 8, '0', STR_PAD_LEFT);
        return $agencia . '-' . self::dv($agencia) . ' / ' . $numero . '-' . self::dv($numero);
    }

    public function localDePagamento(): string
    {
        return 'PAGÁVEL EM QUALQUER BANCO';
    }
}
