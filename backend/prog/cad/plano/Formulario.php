<?php

namespace Fx\Prog\Cad\Plano;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D014', 'D014_Id')
            ->secao('Conta')
            ->grupo('Classificação')
            ->escolhaDaBase('D014_D032_Id', 'Grupo', 'D032', 'D032_Id', 'D032_Descricao', 'order by D032_Id', true)
            ->escolhaDaBase('D014_D154_Id', 'Sub-Grupo', 'D154', 'D154_Id', 'D154_Descricao', 'order by D154_Id', true)
            ->texto('D014_SubConta', 'Conta', array('length' => array(40, 40)))
            ->escolha('D014_Flag_Tipo', '(+)/(-)', array('' => '', 'RC' => 'Recebimento', 'PG' => 'Pagamento'))
            ->escolha('D014_Grupo_DRE', 'Grupo DRE', array('' => '', 1 => '1-Despesas com vendas', 2 => '2-Despesas administrativas', 3 => '3-Participações no lucro', 4 => '4-Impostos', 5 => '5-Investimentos', 6 => '6-Receita bruta', 7 => '7-Devoluções', 8 => '8-Fornecedores'))
            ->grupo('Vencimento')
            ->texto('D014_Dia_Vencimento', 'Dia Vencimento', array('length' => array(2, 2)))
            ->escolha('D014_Dia_Semana_Vencimento', 'Dia Semana Vencimento', array('' => '', 1 => 'Domingo', 2 => 'Segunda-Feira', 3 => 'Terça-Feira', 4 => 'Quarta-Feira', 5 => 'Quinta-Feira', 6 => 'Sexta-Feira', 7 => 'Sábado'))
            ->escolha('D014_Flag_Ativo', 'Ativo', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'S'))
            ->escolha('D014_Flag_Verificar_Saldo', 'Verificar Saldo ?', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'N'))
            ->escolha('D014_Flag_Registrar_Conta', 'Registrar Conta ?', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'N'))
            ->escolhaDaBase('D014_D031_Id', 'Portador', 'D031', 'D031_Id', 'D031_Portador', 'order by D031_Id', true)
            ->escolhaDaBase('D014_D073_Id', 'Centro de Custos', 'D073', 'D073_Id', 'D073_Nome', 'where D073_Flag_Ativo = "S" order by D073_Id', true)
            // Fica de fora D014_D024_Id, do tipo pesquisa.
            ->escolha('D014_Flag_Pagamento_Unico', 'Pagamento único', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'N'))
            ->grupo('Fiscal')
            ->escolha('D014_Codigo_Natureza_Conta_Corrente', 'Código natureza da conta corrente', array('' => '', '01' => '01-Contas de ativo', '02' => '02-Contas de passivo', '03' => '03-Patrimônio líquido', '04' => '04-Contas de resultado', '05' => '05-Contas de compensação', '09' => '09-Outras'), array('largura' => 6))
            ->escolha('D014_Codigo_Indicador_Conta_Corrente', 'Código indicador da conta corrente', array('' => '', 'A' => 'Analítica', 'S' => 'Sintética'))
            ->areaDeTexto('D014_Observacao', 'Observação')
            ->texto('D014_Codigo_Plano_Conta_Fiscal', 'Código plano de&nbsp contas contábil')
            ->texto('D014_Mascara_Plano_Conta_Fiscal', 'Máscara plano de&nbsp contas contábil')
            ->definicao();
    }
}
