<?php

namespace Fx\Prog\Cad\Subgrupos;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        $ficha = Construtor::de('D002', 'D002_Id')
            ->escolhaDaBase('D002_D003_Id', 'Grupo', 'D003', 'D003_Id', 'D003_Nome_Linha', 'order by D003_Nome_Linha', true)
            ->texto('D002_Descricao_Produto', 'Sub-Grupo', array('length' => array(30, 40)))
            ->campo('D002_Integrado_Tray', 'hidden', 'Integrado Tray', array('value' => 'N'));
        // cad028/form.php:60: a conversão só aparece com a C031 ligada; vai para a D002A (ADR 0026).
        if ($contexto->configuracao('utilizaQuantidadeConversao') === 'S') {
            $ficha->escolha('D002A_Utiliza_Conversao', 'Utiliza Conversão?', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'N'))
                ->valor('D002A_Tolerancia_Conversao', '% Tolerância', 2, array('length' => array(15, 40)));
        }
        return $ficha->definicao();
    }
}
