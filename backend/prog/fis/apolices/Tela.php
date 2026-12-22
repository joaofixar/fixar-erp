<?php

namespace Fx\Prog\Fis\Apolices;

use Fx\Framework\Tela\Base;

/**
 * As apólices de uma seguradora (D173, cad066 gridCadastroApolices e cad066FormCadastrarApolices): lista
 * filha de fis/seguradoras. A ficha leva as averbações (D174).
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
        return 'Apólices';
    }

    public function titulo(): string
    {
        return 'Nova apólice';
    }

    public function tituloEditar(): string
    {
        return 'Apólice';
    }

    public function exclui(): bool
    {
        // O legado tem o excluir da linha (gExcluirLinha); o registro em uso é recusado (Servico\Exclusao).
        return true;
    }

    public function filhas(): array
    {
        return array('averbacoes' => array('rotulo' => 'Averbações', 'tela' => 'fis/averbacoes', 'coluna' => 'D174_D173_Id'));
    }
}
