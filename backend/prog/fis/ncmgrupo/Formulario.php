<?php

namespace Fx\Prog\Fis\Ncmgrupo;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T025', 'T025_Id')
            ->escolhaDaBase('T025_D005_Id', 'Classificação Fiscal', 'D005', 'D005_Id', 'D005_Classificacao_Fiscal', '', false)
            ->escolhaDaBase('T025_D002_Id', 'Sub-grupo', 'D002', 'D002_Id', 'D002_Descricao_Produto', 'order by D002_Descricao_Produto', false)
            ->escolhaDaBase('T025_D015_Id', 'Aplicação', 'D015', 'D015_Id', 'D015_Nome_Grupo', '', false)
            ->busca('T025_D024_Id', 'Fornecedor', 'cad/fornecedores')
            // src/hardness3/configuracoes/T025.php:2: restricaoIncluirUpdate de T025_D005_Id.
            ->obrigatorio('T025_D005_Id')
            ->existe('T025_D005_Id', 'D005_Id')
            // src/hardness3/configuracoes/T025.php:5: restricaoIncluirUpdate de T025_D015_Id.
            ->obrigatorio('T025_D015_Id')
            ->existe('T025_D015_Id', 'D015_Id')
            // src/hardness3/configuracoes/T025.php:8: restricaoIncluirUpdate de T025_D002_Id.
            ->obrigatorio('T025_D002_Id')
            ->existe('T025_D002_Id', 'D002_Id')
            ->definicao();
    }
}
