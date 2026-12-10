<?php

namespace Fx\Prog\Cad\Financeiroconfig;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        // As três abas do legado (prog/cad/cad022/tab.php:1071-1073) viram seções da ficha.
        return Construtor::de('D027', 'D027_Id')
            ->secao('Portador a Receber')
            ->texto('D027_Portador', 'Portador', array('length' => array(30, 60)))
            ->escolha('D027_Flag_Tipo', 'Tipo', array('' => '', 1 => 'Boleto', 2 => 'Cheque', 3 => 'Promissória', 4 => 'E-Commerce', 5 => 'Outros'))
            ->escolha('D027_Flag_Boleto', 'Emite Boleto', array('' => '', 'N' => 'Não', 'S' => 'Sim'))
            ->escolhaDaBase('D027_D007_Id', 'Banco', 'D007', 'D007_Id', 'D007_Nome_Banco', 'left join D062 on D062_Id=D007_D062_Id where D062_Id is not null AND D007_Flag_Layout=\'1\' and D007_Flag_Ativo=\'S\' order by D007_Codigo_Conta,D007_Nome_Banco', true)
            ->escolha('D027_Flag_Cupom', 'PDV', array('' => '', 'N' => 'Não', 'S' => 'Sim'))
            ->valor('D027_Valor_Minimo_Parcela', 'Valor mínimo por parcela', 2, array('length' => array(10, 20)))
            ->areaDeTexto('D027_Observacao', 'Observação', array('length' => array(3, 60)))
            ->escolha('D027_Flag_Baixa_Automatica', 'Baixa Automática?', array('' => '', 'N' => 'Não', 'S' => 'Sim'))
            ->escolha('D027_Flag_Cupom_Gaveta', 'Abrir Gaveta', array('' => '', 'N' => 'Não', 'S' => 'Sim'))
            ->escolha('D027_Flag_Ativo', 'Ativo', array('' => '', 'N' => 'Não', 'S' => 'Sim'))
            ->escolha('D027_Flag_Exibe_CRM', 'Exibe CRM', array('' => '', 'N' => 'Não', 'S' => 'Sim'))
            ->valor('D027_Taxa', '% Taxa', 2, array('length' => array(10, 20)))
            ->texto('D027_Descricao_Taxa', 'Descrição da taxa', array('length' => array(10, 20)))
            ->valor('D027_Acrescimo_IPV', '% Acréscimo IPV', 2, array('length' => array(10, 20)))
            ->escolha('D027_Flag_Credito_Antecipado', 'Crédito Antecipado', array('' => '', 1 => 'Crédito Antecipado', 2 => 'Crédito Troca', 3 => 'Abatimento Crédito Antecipado', 4 => 'Abatimento Crédito Troca'))
            ->texto('D027_Baixa_Automatica_Dias', 'Dias para baixa', array('length' => array(10, 20)))
            ->escolha('D027_Tipo_Forma_Pagamento_NFCE', 'Forma de pagamento', array('' => '', '01' => '01 - Dinheiro', '02' => '02 - Cheque', '03' => '03 - Cartão de Crédito', '04' => '04 - Cartão de Débito', '05' => '05 - Crédito Loja', 10 => '10 - Vale Alimentação', 11 => '11 - Vale Refeição', 12 => '12 - Vale Presente', 13 => '13 - Vale Combustível', 14 => '14 - Duplicata Mercantil', 15 => '15 - Boleto Bancário', 16 => '16 - Depósito Bancário', 17 => '17 - Pagamento Instantâneo (PIX)', 18 => '18 - Transferência bancária, Carteira Digital', 19 => '19 - Programa de fidelidade, Cashback, Crédito Virtual', 90 => '90 - Sem Pagamento', 99 => '99 - Outros'))
            ->escolha('D027_Codigo_Bandeira_NFCE', 'Bandeira', array('' => '', '01' => '01 - Visa', '02' => '02 - Mastercard', '03' => '03 - American Express', '04' => '04 - Sorocred', '05' => '05 - Dinners Club', '06' => '06 - Elo', '07' => '07 - Hipercard', '08' => '08 - Aura', '09' => '09 - Cabal', 10 => '10 - Alelo', 11 => '11 - Banes Card', 12 => '12 - CalCard', 13 => '13 - Credz', 14 => '14 - Discover', 15 => '15 - GoodCard', 16 => '16 - GreenCard', 17 => '17 - Hiper', 18 => '18 - JcB', 19 => '19 - Mais', 20 => '20 - MaxVan', 21 => '21 - Policard', 22 => '22 - RedeCompras', 23 => '23 - Sodexo', 24 => '24 - ValeCard', 25 => '25 - Verocheque', 26 => '26 - VR', 27 => '27 - Ticket', 99 => '99 - Outros'))
            ->cnpj('D027_Cnpj_Instituicao_Pagamento', 'CNPJ Insti. Pagamento', array('length' => array(18, 18)))
            ->cnpj('D027_Cnpj_Intermediador_Transacao', 'CNPJ Inter. Transação', array('length' => array(18, 18)))
            ->texto('D027_Id_Usuario_Intermediador_Transacao', 'ID Usuario Inter.Transação', array('length' => array(1, 60)))
            ->secao('PDV')
            ->texto('D027_Id_Portador_PDV', 'ID portador PDV', array('length' => array(10, 20)))
            ->escolha('D027_Operacao_Importar_PDV', 'Operação ao importar cupom fiscal', array('' => '', 1 => 'Gerar título a receber', 2 => 'Gerar desconto'))
            ->secao('Ecommerce')
            ->areaDeTexto('D027_Descricao_Ecommerce', 'Descricao Ecommerce', array('length' => array(6, 50)))
            ->areaDeTexto('D027_Descricao_B2B', 'Descricao B2B', array('length' => array(6, 50)))
            ->texto('D027_Parcelas_Ecommerce', 'Parcelas Ecommerce', array('length' => array(10, 20)))
            // src/hardness3/configuracoes/D027.php:8: restricaoIncluirUpdate de D027_Tipo_Forma_Pagamento_NFCE.
            ->obrigatorio('D027_Tipo_Forma_Pagamento_NFCE')
            ->definicao();
    }
}
