<?php

namespace Fx\Prog\Est\Emails;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * E-mail do S.R.M. (crm001ContentEmail > etc006TabLeitura), só leitura: os e-mails enviados e a lixeira do
 * usuário, e a leitura de cada um. A caixa de entrada e o spam ficam de fora: o legado os marca como
 * obsoletos (src/hardness3/prog/etc/etc006/grid.php:105 e 206).
 */
final class Tela extends Base
{
    public const ABAS = array('lixeira' => 'Lixeira');

    public function permissao(): ?int
    {
        // srm001/tab.php:63-65.
        return 13;
    }

    public function nome(): string
    {
        return 'Enviados';
    }

    public function titulo(): string
    {
        return 'E-mail';
    }

    public function abasDaLista(): array
    {
        return self::ABAS;
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return isset(self::ABAS[$nome]) ? Grade::lixeira($contexto) : null;
    }

    public function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        return $nome === 'leitura' ? Leitura::doUsuario($contexto, $dados) : null;
    }
}
