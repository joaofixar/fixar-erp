<?php

namespace Fx\Prog\Cad\Aplicacoes;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D015')
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            ->coluna('D015_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D015_Nome_Grupo', 'Aplicação')
            ->coluna('D015_Codigo_Padrao', 'Código Padrão')
            ->coluna('D015_Descricao_Padrao', 'Descrição Padrão')
            ->filtro('D015_Nome_Grupo', 'Aplicação')
            ->filtro('D015_Codigo_Padrao', 'Código Padrão', 'numero')
            ->definicao();
    }
}
