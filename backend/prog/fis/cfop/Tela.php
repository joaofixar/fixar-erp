<?php

namespace Fx\Prog\Fis\Cfop;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * CFOP (D006), de prog/fis/fis001: a lista nas abas por tipo (tab.php:16-26) e a ficha
 * (fis001form01). As abas Regras venda e Regras compra abrem as telas delas.
 * O FIS001::duplicar_fis001form01 não tem chamador no legado e não veio.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: CFOP [41].
        return 41;
    }

    public function titulo(): string
    {
        return 'CFOP';
    }

    public function nome(): string
    {
        return 'Vendas';
    }

    public function tituloEditar(): string
    {
        return 'CFOP';
    }

    /** O legado apaga pela grade (excluirLinha); aqui a exclusão recusa a CFOP em uso (lote 3). */
    public function exclui(): bool
    {
        return true;
    }

    /** 11 seções, campos que aparecem conforme outro, a classificação que depende da CST e as alíquotas calculadas: só a ficha desenha isso (a janela é uma lista de campos). O inventário já dava ficha à fis001. */
    public function edicao(): string
    {
        return 'ficha';
    }

    public function abasDaLista(): array
    {
        return array_map(static fn (array $tipo): string => $tipo[0], Grade::TIPOS)
            + array('geral' => 'Geral', 'inativas' => 'Inativas', 'regrasvenda' => array('rotulo' => 'Regras venda', 'tela' => 'fis/regrasvenda'), 'regrascompra' => array('rotulo' => 'Regras compra', 'tela' => 'fis/regrascompra'));
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return Grade::aba($nome, $contexto);
    }
}
