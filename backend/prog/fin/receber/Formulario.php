<?php

namespace Fx\Prog\Fin\Receber;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * Só o campo que a célula da lista grava: a previsão de recebimento, editável na Cobranças do
 * legado (fin001GridCobrancas, grid.php: colunaEditar). O resto do título anda pelos comandos.
 */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T002', 'T002_Id')
            ->data('T002_Data_Previsao_Recebimento', 'Previsão')
            ->definicao();
    }
}
