<?php

namespace Fx\Prog\Cad\Perfis;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('C021')
            ->coluna('C021_Id', 'Id', array('chavePrimaria' => true))
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            ->coluna('C021_Nome_Perfil', 'Perfil', array('titulo' => true))
            ->coluna('(SELECT COUNT(DISTINCT C019_C007_Id) FROM C019 JOIN C007 ON C007_Id = C019_C007_Id AND C007_Ativo = \'S\' WHERE C019_C021_Id = C021.C021_Id) AS fx_usuarios', 'Usuários ativos', array('tipo' => 'numero'))
            ->coluna('(SELECT COUNT(DISTINCT C030_C029_Id) FROM C030 WHERE C030_C021_Id = C021.C021_Id AND C030_Acesso_Liberado = \'S\') AS fx_permissoes', 'Permissões', array('tipo' => 'numero'))
            // A visibilidade das vendas (fx_perfil, ADR 0061): todos até alguém mudar, depois da virada.
            ->coluna("(SELECT CASE visibilidade WHEN 'equipe' THEN 'DA EQUIPE' WHEN 'meus' THEN 'SÓ OS MEUS' ELSE 'TODOS' END FROM fx_perfil WHERE fx_perfil.id = C021.C021_Id) AS fx_visibilidade", 'Clientes que vê')
            ->filtro('C021_Nome_Perfil', 'Perfil')
            ->definicao();
    }
}
