<?php

declare(strict_types=1);

namespace Fx\Dominio\Email;

use Fx\Dominio\Comex\EmailDaDi;
use Fx\Dominio\Compras\EmailDaCotacao;
use Fx\Dominio\Compras\EmailDaOrdem;
use Fx\Dominio\Fiscal\Nfe\EmailDaNota;
use Fx\Dominio\Vendas\EmailDoOrcamento;
use Fx\Dominio\Vendas\EmailDoPedido;

/**
 * Os modelos que existem, pela chave. Documento novo que manda e-mail entra aqui com a classe
 * dele; nada de testar qual id chegou.
 */
final class Modelos
{
    /** @var array<string, class-string<Modelo>> */
    public const LISTA = array(
        'orcamento' => EmailDoOrcamento::class,
        'pedido' => EmailDoPedido::class,
        'nfe' => EmailDaNota::class,
        'cotacao' => EmailDaCotacao::class,
        'ordem' => EmailDaOrdem::class,
        'di' => EmailDaDi::class,
    );

    public static function existe(string $chave): bool
    {
        return isset(self::LISTA[$chave]);
    }

    public static function de(string $chave): ?Modelo
    {
        $classe = self::LISTA[$chave] ?? null;
        return $classe === null ? null : new $classe();
    }
}
