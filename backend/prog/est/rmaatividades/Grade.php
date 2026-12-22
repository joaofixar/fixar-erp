<?php

namespace Fx\Prog\Est\Rmaatividades;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** A observação do chamado (etc017/form.php:581), com quem lançou e quando (form.php:577-580). */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D085')
            ->coluna('D085_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D085_Data', 'Data', array('tipo' => 'data'))
            ->coluna('D085_Hora', 'Hora')
            ->coluna('C007_Login', 'Usuário')
            ->coluna('D085_Mensagem', 'Mensagem')
            ->juntar('LEFT JOIN C007 ON C007_Id = D085_C007_Id')
            ->juntar('LEFT JOIN T182 ON T182_Id = D085_T182_Id')
            ->juntar('LEFT JOIN D009 ON D009_Id = T182_D009_Id')
            ->onde('D009_C004_Id = ' . $contexto->empresa)
            ->ordenar('D085_Data, D085_Hora')
            ->definicao();
    }
}
