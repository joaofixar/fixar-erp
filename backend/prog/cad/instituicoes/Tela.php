<?php

namespace Fx\Prog\Cad\Instituicoes;

use Fx\Framework\Tela\Base;

/**
 * Bancos (D062): nome e número de cada banco, que a conta de Bancos/Caixas escolhe. Aba Banco de
 * Configuração > Financeiro (cad/financeiroconfig); legado prog/cad/cad014, cad014GridCadastroBanco
 * e cad014FormCadastroBanco.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // fin/fin001/tab.php:523: a aba Banco pede a C029 168.
        return 168;
    }

    public function titulo(): string
    {
        return 'Bancos';
    }

    public function tituloEditar(): string
    {
        return 'Banco';
    }

    public function exclui(): bool
    {
        return true;
    }
}
