<?php

namespace Fx\Prog\Cad\Variaveisipv;

use Fx\Framework\Tela\Base;

/**
 * Configuração > Comercial > Variáveis IPV (T249 da empresa atual; legado prog/cad/cad060,
 * cad060GridMontagemIPV). O legado edita tudo na grade e o Incluir cria uma linha vazia
 * (form_func-ajax.php:10-11); aqui a ficha inclui, e a grade continua editando célula a célula.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // crm/crm001/tab.php:591.
        return 197;
    }

    public function titulo(): string
    {
        return 'Variáveis IPV';
    }

    public function tituloEditar(): string
    {
        return 'Variável IPV';
    }

    public function exclui(): bool
    {
        // O legado tem o excluir da linha (gExcluirLinha); o registro em uso é recusado (Servico\Exclusao).
        return true;
    }
}
