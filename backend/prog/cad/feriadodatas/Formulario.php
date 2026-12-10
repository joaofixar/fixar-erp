<?php

namespace Fx\Prog\Cad\Feriadodatas;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * Uma data de feriado, legado cad030DataFeriadosForm (form.php:1922-2010). A tabela de feriado
 * (D207_D206_Id) é a da ficha: a lista filha grava a chave da rota (Tela\Filha).
 */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D207', 'D207_Id')
            ->texto('D207_Descricao_Feriado', 'Feriado')
            ->data('D207_Data', 'Data')
            ->definicao();
    }
}
