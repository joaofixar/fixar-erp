<?php

namespace Fx\Prog\Cad\Variaveisipv;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Literal;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        // As células editáveis usam os campos do Formulario, e a lista mostra o rótulo da opção (o que
        // os callbacks mostraTipoVariavel, nomeDoNivel etc. faziam). Os totais ICF e IPV do rodapé
        // (grid.php:111-115, 100/(100-alíquota) por grupo) ficam fora: a grade só soma colunas.
        return Construtor::de('T249')
            // grid.php:59-61: só as variáveis da empresa atual.
            ->onde('T249_C004_Id = ' . Literal::texto((string) $contexto->empresa))
            ->coluna('T249_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T249_Descricao', 'Descrição', array('colunaEditar' => true))
            ->coluna('T249_Aliquota', 'Alíquota', array('colunaCasasDecimais' => '2', 'colunaAlinhar' => 'right', 'colunaTotal' => true, 'colunaEditar' => true))
            ->coluna('T249_Tipo', 'Tipo', array('colunaEditar' => true))
            ->coluna('T249_Grupo', 'Grupo', array('colunaEditar' => true))
            ->coluna('T249_Nivel_Acesso', 'Nível Acesso', array('colunaEditar' => true))
            ->coluna('T249_Flag_Campo_Calculado', 'Campo Calculado', array('colunaEditar' => true))
            ->coluna('T249_Flag_Altera_Preco', 'Alterar Preço', array('colunaEditar' => true))
            ->filtro('T249_Descricao', 'Descrição')
            ->definicao();
    }
}
