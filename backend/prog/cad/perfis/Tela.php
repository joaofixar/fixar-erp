<?php

namespace Fx\Prog\Cad\Perfis;

use Fx\Framework\Tela\Base;

/**
 * Perfis (C021). Gerada por ferramentas/tela a partir de prog/cad/cad032 (grid.php: cad032GridPerfis;
 * form.php: cad032FormCadastroPerfil). Exclui como o gExcluirLinha do legado: o perfil ligado a um
 * usuário (C019), às opções (C030) ou a outra tabela é recusado pela conferência de referências
 * (Servico\Exclusao). O botão Copia é o ticket 08. As abas Acessos e Resumos/Relatórios são
 * listas filhas com a caixa de marcação (tab.php:37-41).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Configuração > Usuários/Perfis [84].
        return 84;
    }

    public function titulo(): string
    {
        return 'Perfis';
    }

    public function exclui(): bool
    {
        return true;
    }

    public function filhas(): array
    {
        return array(
            'menu' => array('rotulo' => 'Acessos: Menu', 'tela' => 'cad/perfilacessos', 'coluna' => 'C030_C021_Id'),
            'acoes' => array('rotulo' => 'Acessos: Ações', 'tela' => 'cad/perfilacoes', 'coluna' => 'C030_C021_Id'),
            'relatorios' => array('rotulo' => 'Resumos/Relatórios', 'tela' => 'cad/perfilrelatorios', 'coluna' => 'C028_C021_Id'),
        );
    }
}
