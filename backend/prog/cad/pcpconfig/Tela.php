<?php

namespace Fx\Prog\Cad\Pcpconfig;

use Fx\Framework\Tela\Base;

/**
 * Configuração > P.C.P. (cad053/tab.php:7, cad053tabEngenharia). A lista própria é a das Máquinas
 * (D079); Funções abre a tela do cadastro (aba da lista com rota, docs/adr/0030).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Configuração > P.C.P. [120].
        return 120;
    }

    public function nome(): string
    {
        return 'Máquinas';
    }

    public function titulo(): string
    {
        return 'Nova máquina';
    }

    public function tituloEditar(): string
    {
        return 'Máquina';
    }

    public function exclui(): bool
    {
        // O legado tem o excluir da linha (gExcluirLinha); o registro em uso é recusado (Servico\Exclusao).
        return true;
    }

    public function abasDaLista(): array
    {
        return array(
            'funcoespcp' => array('rotulo' => 'Funções', 'tela' => 'cad/funcoespcp'),
        );
    }
}
