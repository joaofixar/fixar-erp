<?php

namespace Fx\Prog\Cad\Ipacesso;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * A faixa de IP dos usuários ativos, legado cad030GridUsuariosFaixaAcessoIP (prog/cad/cad030/grid.php:148-273):
 * o IP se edita na lista, um a um ou em todos. A 63 nunca aparece (ADR 0027).
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('C007')
            ->coluna('C007_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('C007_Primeiro_Nome', 'Usuário', array('titulo' => true))
            ->coluna('C007_Nome', 'Nome completo')
            ->coluna('C007_IP_Acesso', 'IP Acesso', array('colunaEditar' => true, 'colunaEditarTodos' => true, 'colunaAlinhar' => 'center'))
            ->onde("C007_Ativo = 'S'")
            ->onde('C007_Id <> 63')
            ->filtro('C007_Primeiro_Nome', 'Usuário')
            ->definicao();
    }
}
