<?php

namespace Fx\Prog\Cad\Certificadoprodutos;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** O cad007FormItens (src/hardness3/prog/cad/cad007/form.php); o certificado vem da ficha (Tela\Filha). */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T303', 'T303_Id')
            ->busca('T303_D001_Id', 'Produto', 'cad/produtos', array('largura' => 12))
            ->obrigatorio('T303_D001_Id')
            ->definicao();
    }
}
