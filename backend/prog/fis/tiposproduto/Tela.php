<?php

namespace Fx\Prog\Fis\Tiposproduto;

use Fx\Framework\Tela\Base;

/** Fiscal > Outros (prog/fis/fis013): os tipos de produto (D187) na aba principal; as observações fiscais e os ajustes abrem as telas deles (tab.php). */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Outros [254].
        return 254;
    }

    public function titulo(): string
    {
        return 'Outros';
    }

    public function tituloEditar(): string
    {
        return 'Tipo Produto';
    }

    public function nome(): string
    {
        return 'Tipo Produto';
    }

    public function abasDaLista(): array
    {
        return array(
            'observacoes' => array('rotulo' => 'Observações Fiscais', 'tela' => 'fis/observacoesfiscais'),
            'ajustes' => array('rotulo' => 'Ajustes', 'tela' => 'fis/ajustesfiscais'),
        );
    }

    /** O legado apaga pela grade (excluirLinha). */
    public function exclui(): bool
    {
        return true;
    }
}
