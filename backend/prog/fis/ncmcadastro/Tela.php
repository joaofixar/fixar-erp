<?php

namespace Fx\Prog\Fis\Ncmcadastro;

use Fx\Framework\Tela\Base;

/**
 * Fiscal > NCM, aba Cadastro (D005, fis003GridD005 e fis003FormNCM): a NCM de todas as empresas. A
 * regra de cada empresa (D149) está em fis/ncm. Ficam para a troca do menu as travas de inativar,
 * excluir e repetir a NCM; até lá a tela não exclui.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: NCM [42].
        return 42;
    }

    public function titulo(): string
    {
        return 'Cadastro NCM (todas as empresas)';
    }

    public function nome(): string
    {
        return 'Cadastro (todas as empresas)';
    }

    /** A classificação depende da CST: só a ficha desenha isso. */
    public function edicao(): string
    {
        return 'ficha';
    }
}
