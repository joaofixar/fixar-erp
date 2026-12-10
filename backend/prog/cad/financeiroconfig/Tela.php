<?php

namespace Fx\Prog\Cad\Financeiroconfig;

use Fx\Framework\Tela\Base;

/**
 * Configuração > Financeiro (fin/fin001/tab.php:510, fin001TabConfiguracoesFinanceiro). A lista
 * própria é a dos Portadores a Receber (D027, prog/cad/cad022); as outras abas abrem a tela de cada
 * cadastro. A coluna Comercial (validaCampoComercial e a ação checkboxFlagComercial) não veio:
 * o grid.php:755 a esconde (colunaExibir false), então ninguém a marca no legado.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // fin/fin001/tab.php:517: a aba Portadores a Receber pede a C029 62.
        return 62;
    }

    public function titulo(): string
    {
        return 'Configuração Financeira';
    }

    public function nome(): string
    {
        return 'Portadores a Receber';
    }

    public function tituloEditar(): string
    {
        return 'Portador a Receber';
    }

    public function edicao(): string
    {
        return 'ficha';
    }

    public function exclui(): bool
    {
        return true;
    }

    public function abasDaLista(): array
    {
        return array(
            'pagar' => array('rotulo' => 'Portadores a Pagar', 'tela' => 'cad/portadorespagar'),
            'bancos' => array('rotulo' => 'Banco', 'tela' => 'cad/instituicoes'),
        );
    }
}
