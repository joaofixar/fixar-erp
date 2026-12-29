<?php

namespace Fx\Prog\Imp\Compras;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Compras internacionais, no estoque (est019GridComprasEstoque, est019/grid.php:12-420), com as de emergência ao lado
 * (est019/tab.php:246-268). É aba da Importação. Gerar Montagem não foi portado, como na compra nacional.
 */
final class Tela extends Base
{
    /** As de emergência, com a C029 259 e a chave da C031 de cada uma. */
    public const EMERGENCIA = array(
        'comprasemergencia' => array('rotulo' => 'Compras Emergência', 'tela' => 'imp/comprasemergencia'),
        'montagensemergencia' => array('rotulo' => 'Montagens Emergência', 'tela' => 'imp/montagensemergencia'),
    );

    public function permissao(): ?int
    {
        return 258;
    }

    public function nome(): string
    {
        return 'Compras Estoque';
    }

    public function titulo(): string
    {
        return 'Quantidade a comprar';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return Origem::Estoque->grade($contexto);
    }

    public function abasDaLista(): array
    {
        return array('cotacaoemergencia' => array('rotulo' => 'Cotação Emergência', 'tela' => 'imp/cotacaoemergencia')) + self::EMERGENCIA;
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return array(...Gerar::comandos(Origem::Estoque), Gerar::ATUALIZAR);
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return Gerar::comando(Origem::Estoque, $nome, $contexto, $dados);
    }
}
