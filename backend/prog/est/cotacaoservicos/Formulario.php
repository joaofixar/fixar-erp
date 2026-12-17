<?php

namespace Fx\Prog\Est\Cotacaoservicos;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * O serviço da cotação, legado est015FormServicos (src/hardness3/prog/est/est015/form.php:1029-1200).
 * Escolher o serviço do cadastro (D112) preenche título, descrição, valor, tempo e competência: é o
 * que a pesquisa pretende, mas o campoProcuraServico.js preenche os campos T145_ do orçamento de
 * venda e, na cotação, não preenche nada. Fica de fora o veículo do fornecedor e o botão que o cadastra.
 */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T223', 'T223_Id')
            ->escolhaDaBase('T223_D112_Id', 'Serviço', 'D112', 'D112_Id', 'D112_Titulo', 'ORDER BY D112_Titulo', true, array('calcula' => true, 'largura' => 6))
            ->texto('T223_Titulo', 'Título', array('largura' => 6))
            ->areaDeTexto('T223_Descricao', 'Descrição')
            ->valor('T223_Valor_Unitario', 'Valor', 2, array('largura' => 3))
            ->texto('T223_Tempo_Estimado', 'Tempo estimado', array('largura' => 3))
            ->valor('T223_Quantidade_Confirmada', 'Qtd confirmada', 0, array('largura' => 3, 'value' => '1'))
            // form.php:1093-1094: a quantidade é sempre 1.
            ->campo('T223_Quantidade', 'hidden', 'Quantidade', array('value' => '1'))
            ->campo('T223_D110_Id', 'hidden', 'Competência')
            ->obrigatorio('T223_Titulo')
            ->existe('T223_D112_Id', 'D112_Id')
            ->definicao();
    }
}
