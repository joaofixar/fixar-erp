<?php

namespace Fx\Prog\Cad\Equipes;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        $nomes = static fn (string $papel): string => "(SELECT GROUP_CONCAT(COALESCE(NULLIF(u.primeiro_nome, ''), u.login) ORDER BY u.primeiro_nome SEPARATOR ', ')"
            . " FROM fx_equipe_membro m JOIN fx_usuario u ON u.id = m.usuario WHERE m.equipe = fx_equipe.id AND m.papel = '" . $papel . "')";
        return Construtor::de('fx_equipe')
            ->coluna('id', 'Id', array('chavePrimaria' => true))
            ->coluna('nome', 'Equipe', array('titulo' => true))
            ->coluna($nomes('responsavel') . ' AS fx_responsaveis', 'Responsáveis')
            ->coluna("(SELECT COUNT(*) FROM fx_equipe_membro m WHERE m.equipe = fx_equipe.id AND m.papel = 'vendedor') AS fx_vendedores", 'Vendedores', array('tipo' => 'numero'))
            ->coluna("IF(ativo = 1, 'ATIVA', 'INATIVA') AS fx_situacao", 'Situação')
            ->filtro('nome', 'Equipe')
            ->definicao();
    }
}
