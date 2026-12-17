<?php

namespace Fx\Prog\Est\Ordemservicoprocessos;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** O processo do serviço, legado est016form05 (src/hardness3/prog/est/est016/form.php:1090-1092). */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T148', 'T148_Id')
            ->texto('T148_Titulo', 'Título')
            ->areaDeTexto('T148_Descricao', 'Descrição')
            ->obrigatorio('T148_Titulo')
            ->definicao();
    }
}
