<?php

namespace Fx\Prog\Fis\Mdfeconfig;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Configuração > MDF-e (fis/fis012/tab.php:342, fis012TabConfiguracaoMDFe). A lista própria é a dos
 * Veículos (D170, prog/cad/cad064), com a aba Inativos; Lacres e Seguradoras abrem a tela de cada
 * cadastro (abas da lista com rota, docs/adr/0030).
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
        return 'Veículos';
    }

    public function titulo(): string
    {
        return 'Novo veículo';
    }

    public function tituloEditar(): string
    {
        return 'Veículo';
    }

    public function exclui(): bool
    {
        // O legado tem o excluir da linha (gExcluirLinha); o registro em uso é recusado (Servico\Exclusao).
        return true;
    }

    public function abasDaLista(): array
    {
        return array(
            'inativos' => 'Inativos',
            'lacres' => array('rotulo' => 'Lacres', 'tela' => 'fis/lacres'),
            'seguradoras' => array('rotulo' => 'Seguradoras', 'tela' => 'fis/seguradoras'),
        );
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return $nome === 'inativos' ? Grade::lista($contexto, 'N') : null;
    }
}
