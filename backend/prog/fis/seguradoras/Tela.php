<?php

namespace Fx\Prog\Fis\Seguradoras;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Configuração > MDF-e > Seguradoras (D172, prog/cad/cad066), com a aba Inativas. A ficha leva as
 * apólices (D173), cada uma com as averbações (D174). No legado a aba Apólices da ficha está
 * comentada (cad066/tab.php:55); entra aqui pelo ticket 09, que pede as seguradoras com as apólices.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: MDF-e [242].
        return 242;
    }

    public function nome(): string
    {
        return 'Seguradoras';
    }

    public function titulo(): string
    {
        return 'Nova seguradora';
    }

    public function tituloEditar(): string
    {
        return 'Seguradora';
    }

    public function exclui(): bool
    {
        // O legado tem o excluir da linha (gExcluirLinha); o registro em uso é recusado (Servico\Exclusao).
        return true;
    }

    public function abasDaLista(): array
    {
        return array('inativos' => 'Inativas');
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return $nome === 'inativos' ? Grade::lista($contexto, 'N') : null;
    }

    public function filhas(): array
    {
        return array('apolices' => array('rotulo' => 'Apólices', 'tela' => 'fis/apolices', 'coluna' => 'D173_D172_Id'));
    }
}
