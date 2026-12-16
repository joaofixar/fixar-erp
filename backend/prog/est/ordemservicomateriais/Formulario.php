<?php

namespace Fx\Prog\Est\Ordemservicomateriais;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * O material do serviço, legado est016form04 (src/hardness3/prog/est/est016/form.php:937-947).
 * A descrição e a marca da pesquisa ficam de fora: a grade já as lê do produto.
 */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T149', 'T149_Id')
            ->busca('T149_D009_Id', 'Material', 'est/produtosdacompra', array('largura' => 8))
            ->valor('T149_Quantidade', 'Quantidade', 2, array('largura' => 4))
            ->escolhaDaBase('T149_D037_Id', 'Unidade', 'D037', 'D037_Id', 'D037_Unidade', 'ORDER BY D037_Unidade', true, array('largura' => 4))
            ->obrigatorio('T149_D009_Id')
            ->obrigatorio('T149_Quantidade')
            ->existe('T149_D009_Id', 'D009_Id')
            ->existe('T149_D037_Id', 'D037_Id')
            ->definicao();
    }
}
