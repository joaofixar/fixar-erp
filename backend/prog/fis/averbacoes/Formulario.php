<?php

namespace Fx\Prog\Fis\Averbacoes;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        // A apólice (D174_D173_Id) vem da lista filha.
        return Construtor::de('D174', 'D174_Id')
            ->texto('D174_Descricao', 'Descrição')
            ->texto('D174_Numero_Averbacao', 'Número Averbação')
            // src/hardness3/configuracoes/D174.php:37: restricaoIncluirUpdate.
            ->obrigatorio('D174_Numero_Averbacao')
            ->definicao();
    }
}
