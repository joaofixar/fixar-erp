<?php

namespace Fx\Prog\Est\Notasrecebidas;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Notas fiscais recebidas (est004 do Hardness, menu Estoque > Notas Fiscais Recebidas [21]), por
 * enquanto só leitura: a lista das notas (Grade.php) e a aba Produtos. Entra na faixa do S.R.M.;
 * o menu segue no Hardness até a edição migrar (.scratch/srm, tickets 10 a 15).
 */
final class Tela extends Base
{
    public const ABAS = array('produtos' => 'Produtos');

    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Estoque > Notas Fiscais Recebidas [21].
        return 21;
    }

    public function nome(): string
    {
        return 'Notas fiscais';
    }

    public function titulo(): string
    {
        return 'Nota fiscal recebida';
    }

    public function abasDaLista(): array
    {
        return self::ABAS;
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return isset(self::ABAS[$nome]) ? Grade::produtos($contexto) : null;
    }
}
