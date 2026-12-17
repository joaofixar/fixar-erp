<?php

namespace Fx\Prog\Est\Ordemservicos;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * O serviço da OC, legado est016form03 (src/hardness3/prog/est/est016/form.php:748-769).
 * Escolher o D112 preenche título, descrição, tempo, valor e competência (form_func-ajax.php:434-461).
 * No legado o título fica oculto e o T212 (tipo) se chama Título; aqui o título é o T230_Titulo, que
 * a grade mostra, e o T212 é o tipo. Ficam de fora o veículo e a hora de início zerada.
 */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T230', 'T230_Id')
            ->escolhaDaBase('T230_D112_Id', 'Serviço', 'D112', 'D112_Id', 'D112_Titulo', 'ORDER BY D112_Titulo', true, array('calcula' => true, 'largura' => 6))
            ->escolhaDaBase('T230_T212_Id', 'Tipo', 'T212', 'T212_Id', 'T212_Nome', 'ORDER BY T212_Nome', true, array('largura' => 6))
            ->texto('T230_Titulo', 'Título', array('largura' => 12))
            ->areaDeTexto('T230_Descricao', 'Descrição')
            ->valor('T230_Valor_Unitario', 'Valor', 2, array('largura' => 3))
            ->texto('T230_Tempo_Estimado', 'Tempo estimado', array('largura' => 3))
            // form.php:766-768: quantidade 1 e status pendente.
            ->campo('T230_Quantidade', 'hidden', 'Quantidade', array('value' => '1'))
            ->campo('T230_Status', 'hidden', 'Status', array('value' => 'P'))
            ->campo('T230_D110_Id', 'hidden', 'Competência')
            ->obrigatorio('T230_Titulo')
            ->existe('T230_D112_Id', 'D112_Id')
            ->existe('T230_T212_Id', 'T212_Id')
            ->definicao();
    }
}
