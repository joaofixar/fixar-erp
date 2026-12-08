<?php

namespace Fx\Prog\Cad\Unidades;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D037', 'D037_Id')
            ->texto('D037_Unidade', 'Unidade')
            ->texto('D037_Descricao_Unidade', 'Descrição Unidade')
            ->areaDeTexto('D037_Variacao_Unidade', 'Variação Unidade')
            // src/hardness3/configuracoes/D037.php:3: restricaoIncluirUpdate de D037_Descricao_Unidade.
            ->obrigatorio('D037_Descricao_Unidade')
            // src/hardness3/configuracoes/D037.php:6: restricaoIncluirUpdate de D037_Unidade.
            ->obrigatorio('D037_Unidade')
            ->definicao();
    }
}
