<?php

namespace Fx\Prog\Cad\Perifericos;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D175')
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            ->coluna('D175_Id', 'Id', array('chavePrimaria' => true, 'colunaAlinhar' => 'center'))
            // O rótulo do tipo, como o tipoImpressora() do legado (prog/cad/cad067/grid_func-callback.php:7-21).
            ->coluna("CASE D175_Tipo_Impressora WHEN 6 THEN 'Etiqueta' WHEN 7 THEN 'DANFe' WHEN 8 THEN 'DANFCe' WHEN 9 THEN 'Relatório' ELSE '' END", 'Tipo Impressora', array('colunaAlinhar' => 'center'))
            ->coluna('D175_Nome', 'Nome da Impressora')
            ->coluna('D175_Observacao', 'Observação')
            ->filtro('D175_Nome', 'Nome')
            // O legado chama este filtro de "Função" (grid.php:115), mas ele filtra o Id.
            ->filtro('D175_Id', 'Id', 'numero')
            ->definicao();
    }
}
