<?php

namespace Fx\Prog\Cad\Pacotevalores;

use Fx\Framework\Tela\Base;

/**
 * Os valores de um pacote de despesas (D192, cad017GridPacoteDespesas e
 * cad017FormPacoteDespesasComexIncluir): lista filha de cad/pacotesdespesas.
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
        return 'Valores do pacote';
    }

    public function titulo(): string
    {
        return 'Novo valor';
    }

    public function tituloEditar(): string
    {
        return 'Valor do pacote';
    }

    public function exclui(): bool
    {
        // O legado tem o excluir da linha (gExcluirLinha); o registro em uso é recusado (Servico\Exclusao).
        return true;
    }
}
