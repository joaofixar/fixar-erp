<?php

namespace Fx\Prog\Fis\Ncmcadastro;

use Fx\Dominio\Fiscal\ReformaTributaria;
use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * O fis003FormNCM (form.php:12-125), só com os campos que o editor do legado mostra: os outros
 * (alíquotas, MVA, UF ST) são da regra da empresa.
 */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        $reforma = new ReformaTributaria();
        $csts = array('' => '...') + $reforma->csts();
        // A ficha troca estas opções pelas da CST escolhida; a célula, que não vê a CST da linha,
        // oferece todas, e a gravação recusa a de outra CST (Regras).
        $todas = array('' => '...');
        foreach (array_keys($reforma->csts()) as $cst) {
            $todas += $reforma->classificacoes((string) $cst);
        }
        $daCst = static fn (string $cst): array => array('' => '...') + $reforma->classificacoes($cst);
        return Construtor::de('D005', 'D005_Id')
            // form.php:49-54: escondida no legado, com o padrão Não.
            ->campo('D005_Flag_ST', 'hidden', 'Subs. Tributária', array('value' => 'N'))
            ->secao('NCM')
            ->texto('D005_Classificacao_Fiscal', 'NCM', array('length' => array(20, 12)))
            ->texto('D005_Flag_Aplicacao', 'EX', array('length' => array(2, 2)))
            ->escolhaDaBase('D005_D037_Id_Tributavel', 'Unidade Tributável', 'D037', 'D037_Id', 'D037_Descricao_Unidade', 'order by D037_Unidade', true)
            ->escolha('D005_Flag_Ativo', 'Ativo', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'S'))
            ->areaDeTexto('D005_Observacao', 'Descrição')
            ->secao('Reforma')
            ->escolha('D005_Situacao_Tributaria_CBS_IBS', 'CST CBS/IBS', $csts)
            ->escolha('D005_Classificacao_Tributaria_CBS_IBS', 'Classificação Trib. CBS/IBS', $todas)
            ->escolha('D005_Situacao_Tributaria_CBS_IBS_Regular', 'CST CBS/IBS Reg.', $csts)
            ->escolha('D005_Classificacao_Tributaria_CBS_IBS_Regular', 'Classificação Trib. CBS/IBS Reg.', $todas)
            ->dependeDeOpcoes('D005_Classificacao_Tributaria_CBS_IBS', 'D005_Situacao_Tributaria_CBS_IBS', $daCst)
            ->dependeDeOpcoes('D005_Classificacao_Tributaria_CBS_IBS_Regular', 'D005_Situacao_Tributaria_CBS_IBS_Regular', $daCst)
            // src/hardness3/configuracoes/D005.php:2-13.
            ->obrigatorio('D005_Classificacao_Fiscal', 'D005_Flag_Aplicacao', 'D005_Flag_ST')
            ->definicao();
    }
}
