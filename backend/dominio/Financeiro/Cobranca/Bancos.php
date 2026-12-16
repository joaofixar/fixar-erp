<?php

namespace Fx\Dominio\Financeiro\Cobranca;

use Fx\Dominio\Financeiro\Cobranca\Bancos\BancoDeCobranca;
use Fx\Dominio\Financeiro\Cobranca\Bancos\BancoDoBrasil;
use Fx\Dominio\Financeiro\Cobranca\Bancos\Itau;
use Fx\Dominio\Financeiro\Cobranca\Bancos\Santander;

/** Os bancos de cobrança que o sistema novo atende (os da Fixar). */
final class Bancos
{
    public const SEM_BANCO = 'O sistema novo emite boleto do Banco do Brasil, Itaú e Santander. Esta conta é de outro banco.';

    public static function do(string $numero): ?BancoDeCobranca
    {
        return match (str_pad($numero, 3, '0', STR_PAD_LEFT)) {
            '001' => new BancoDoBrasil(),
            '341' => new Itau(),
            '033' => new Santander(),
            default => null,
        };
    }
}
