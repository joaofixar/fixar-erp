<?php

namespace Fx\Prog\Cad\Comercialconfig;

use Fx\Framework\Tela\Base;

/**
 * Configuração > Comercial (crm/crm001/tab.php:576, crm001TabConfiguracoesComerciais). A lista própria
 * é a dos Canais Prospecção Cliente (D201, crm001GridCanaisProspecaoCliente), a única aba que o legado
 * mostra sem C029; as outras abrem a tela de cada cadastro e somem sem a C029 dela. Ficam fora Pedidos
 * Periódicos, Usuários B2B e Status Ordem Compra (o est018GridStatusOC não existe no Hardness).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // A aba dos canais não pede C029 no legado; gravar e excluir pedem uma das C029 do menu (Regras).
        return null;
    }

    public function titulo(): string
    {
        return 'Configurações Comerciais';
    }

    public function tituloEditar(): string
    {
        return 'Canal de Prospecção';
    }

    public function exclui(): bool
    {
        // O legado tem o excluir da linha (gExcluirLinha); o registro em uso é recusado (Servico\Exclusao).
        return true;
    }

    public function nome(): string
    {
        return 'Canais Prospecção Cliente';
    }

    public function abasDaLista(): array
    {
        // A ordem do tab.php:580-612.
        return array(
            'motivoscancelamento' => array('rotulo' => 'Motivos Cancelamento', 'tela' => 'cad/motivoscancelamento'),
            'tipostransporte' => array('rotulo' => 'Tipos de Transporte', 'tela' => 'cad/tipostransporte'),
            'moedas' => array('rotulo' => 'Moedas', 'tela' => 'cad/moedas'),
            'variaveisipv' => array('rotulo' => 'Variáveis IPV', 'tela' => 'cad/variaveisipv'),
            'tiposagenda' => array('rotulo' => 'Tipo agenda', 'tela' => 'cad/tiposagenda'),
            'statusrma' => array('rotulo' => 'Status RMA', 'tela' => 'cad/statusrma'),
            'tiposrma' => array('rotulo' => 'Tipo RMA', 'tela' => 'cad/tiposrma'),
        );
    }
}
