<?php

namespace Fx\Prog\Cad\Pacotesdespesas;

use Fx\Framework\Tela\Base;

/**
 * Configuração > Comex > Pacotes de despesas (D190, cad017GridTipoDespesas). A ficha do pacote leva os
 * valores (D192), como a aba Valores do cad017TabTipoDespesasComexIncluir (tab.php:97-98).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Configuração > Comex [58].
        return 58;
    }

    public function nome(): string
    {
        return 'Pacotes de despesas';
    }

    public function titulo(): string
    {
        return 'Novo pacote';
    }

    public function tituloEditar(): string
    {
        return 'Pacote';
    }

    public function exclui(): bool
    {
        // O legado tem o excluir da linha (gExcluirLinha); o registro em uso é recusado (Servico\Exclusao).
        return true;
    }

    public function filhas(): array
    {
        return array('valores' => array('rotulo' => 'Valores', 'tela' => 'cad/pacotevalores', 'coluna' => 'D192_D190_Id'));
    }
}
