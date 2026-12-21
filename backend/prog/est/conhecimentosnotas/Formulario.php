<?php

namespace Fx\Prog\Est\Conhecimentosnotas;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** est005FormCadastroNotasRelacionadas (form.php:724-738). O pai vem da rota. */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T085', 'T085_Id')
            ->secao('Nota')
            ->texto('T085_Numero_Nota_Fiscal', 'Número NF', array('largura' => 4))
            ->valor('T085_Valor_Total_Nota', 'Valor Total NF', 2, array('largura' => 4))
            ->escolha('T085_Flag_Tipo_Nota', 'Tipo nota', array('' => '...', 'E' => 'Entrada', 'S' => 'Saída'), array('largura' => 4))
            // A grade edita o rateio na célula (grid.php do est005); a célula tira daqui o tipo.
            ->valor('T085_Valor_Rateio', 'Valor Rateio', 2, array('largura' => 4))
            ->definicao();
    }
}
