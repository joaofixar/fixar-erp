<?php

namespace Fx\Prog\Cad\Produtosconfig;

use Fx\Framework\Tela\Base;

/**
 * Configuração > Produtos (prog/cad/cad023, tab.php). A lista própria é a dos Departamentos (C008,
 * cad023GridTipos); as outras abas abrem a tela de cada cadastro. Importar CSV, Tipos
 * Agregados, Tipos Serviços, Outros Estoques e Embalagens ficaram fora do lote 3.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Configuração > Produtos [63].
        return 63;
    }

    public function titulo(): string
    {
        return 'Configuração de Produtos';
    }

    public function nome(): string
    {
        return 'Departamentos';
    }

    public function tituloEditar(): string
    {
        return 'Departamento';
    }

    public function exclui(): bool
    {
        return true;
    }

    public function abasDaLista(): array
    {
        return array(
            'setores' => array('rotulo' => 'Setores', 'tela' => 'cad/setores'),
            'grupos' => array('rotulo' => 'Grupos', 'tela' => 'cad/gruposproduto'),
            'subgrupos' => array('rotulo' => 'Sub-Grupos', 'tela' => 'cad/subgrupos'),
            'aplicacoes' => array('rotulo' => 'Aplicações', 'tela' => 'cad/aplicacoes'),
            'unidades' => array('rotulo' => 'Unidades', 'tela' => 'cad/unidades'),
            'marcas' => array('rotulo' => 'Marcas', 'tela' => 'cad/marcas'),
            'locacoes' => array('rotulo' => 'Locações', 'tela' => 'cad/locacoes'),
        );
    }
}
