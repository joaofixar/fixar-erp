<?php

namespace Fx\Prog\Cad\Comexconfig;

use Fx\Framework\Tela\Base;

/**
 * Configuração > Comex (cad017/tab.php:5, cad017TabConfiguracaoDI). A lista própria é a dos Portos
 * (D118); Despachantes, Checklist de processos e as despesas abrem a tela de cada cadastro (abas da
 * lista com rota, docs/adr/0030). A aba Despesas do legado tinha duas abas dentro (Pacotes e
 * Despesas, tab.php:75-76); aqui as duas ficam no contêiner.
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
        return 'Portos';
    }

    public function titulo(): string
    {
        return 'Novo porto';
    }

    public function tituloEditar(): string
    {
        return 'Porto';
    }

    public function exclui(): bool
    {
        // O legado tem o excluir da linha (gExcluirLinha); o registro em uso é recusado (Servico\Exclusao).
        return true;
    }

    public function abasDaLista(): array
    {
        return array(
            'despachantes' => array('rotulo' => 'Despachantes', 'tela' => 'cad/despachantes'),
            'checklistprocessos' => array('rotulo' => 'Checklist de processos', 'tela' => 'cad/checklistprocessos'),
            'pacotesdespesas' => array('rotulo' => 'Pacotes de despesas', 'tela' => 'cad/pacotesdespesas'),
            'despesascomex' => array('rotulo' => 'Despesas', 'tela' => 'cad/despesascomex'),
        );
    }
}
