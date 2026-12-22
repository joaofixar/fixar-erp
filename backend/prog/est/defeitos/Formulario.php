<?php

namespace Fx\Prog\Est\Defeitos;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** est003FormProdutosDefeito (est003/form.php:311-410). A marcação é a da lista. */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T206', 'T206_Id')
            ->texto('T206_D009_Id', 'Produto')
            ->valor('T206_Quantidade', 'Quantidade', 2)
            ->data('T206_Data', 'Data')
            ->escolhaDaBase('T206_D169_Id', 'Tipo', 'D169', 'D169_Id', 'D169_Descricao_Tipo_Produto', 'ORDER BY D169_Id', true)
            ->areaDeTexto('T206_Descricao_Defeito', 'Defeito')
            ->escolha('T206_Flag_Marcado', 'Marcado', array('S' => 'Sim', 'N' => 'Não'))
            ->obrigatorio('T206_D009_Id', 'T206_Quantidade', 'T206_Descricao_Defeito')
            ->definicao();
    }
}
