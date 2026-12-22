<?php

namespace Fx\Prog\Cad\Motivoscancelamento;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        $grade = Construtor::de('D047')
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            ->coluna('D047_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('D047_Descricao_Motivo', 'Descrição')
            ->coluna('D047_Flag_Compra', 'Motivo Comprar');
        // grid.php:16-18: a coluna Conferência só com a conferência de volumes ligada na empresa.
        if ($contexto->configuracao('conferenciaVolumes') === 'S') {
            $grade->coluna('D047_Flag_Conferencia', 'Conferência');
        }
        // O legado filtra por D131_Descricao, coluna que a D047 não tem.
        return $grade->filtro('D047_Descricao_Motivo', 'Descrição')->definicao();
    }
}
