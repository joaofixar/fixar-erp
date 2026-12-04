<?php

namespace Fx\Prog\Cad\Bancos;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D007', 'D007_Id')
            ->secao('Cadastro')
            ->grupo('Conta')
            ->texto('D007_Nome_Banco', 'Nome da Conta', array('length' => array(20, 30)))
            // Fica de fora D007_D062_Id, do tipo pesquisa.
            ->texto('D007_Numero_Agencia', 'Agência', array('length' => array(6, 6)))
            ->texto('D007_Digito_Verificador_Agencia', 'Dígito Agência', array('length' => array(1, 3)))
            ->texto('D007_Numero_Conta', 'Número da Conta', array('length' => array(10, 10)))
            ->texto('D007_Digito_Verificador_Conta', 'Dígito Conta', array('length' => array(1, 3)))
            ->cnpj('D007_CNPJ', 'CNPJ')
            ->grupo('Contato')
            ->texto('D007_Nome_Contato', 'Contato', array('length' => array(18, 30)))
            ->texto('D007_DDD_Telefone', 'Telefone', array('length' => array(1, 2)))
            ->texto('D007_Telefone', '', array('length' => array(10, 9)))
            ->escolha('D007_Flag_Ativo', 'Ativo', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'S'))
            ->escolha('D007_Flag_Fluxo_Caixa', 'Exibir fluxo de caixa', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'S'))
            ->areaDeTexto('D007_Observacao', 'Observação', array('length' => array(3, 60)))
            ->escolha('D007_Flag_Emite_Cupom', 'Emite Cupom', array('N' => 'Não', 'S' => 'Sim'), array('value' => 'N'))
            ->texto('D007_Posto_Cooperativa', 'Posto Cooperativa', array('length' => array(2, 2)))
            ->secao('Configuração')
            ->grupo('Cobrança')
            ->texto('D007_Nome_Conta', 'Nome Empresa', array('length' => array(30, 30)))
            ->texto('D007_Codigo_Cedente', 'Código Cedente', array('length' => array(12, 12)))
            ->texto('D007_Numero_Range', 'Número Range', array('length' => array(12, 12)))
            ->escolha('D007_Flag_Layout', 'Possui Layout', array(1 => 'Sim', 2 => 'Não'), array('value' => '1'))
            ->escolha('D007_Flag_Tipo_Registro', 'Tipo de Cobrança', array('0' => '', '1' => 'Com Registro', '2' => 'Sem Registro', '3' => 'DDA'), array('value' => '0'))
            ->texto('D007_Numero_Convenio', 'Número Convênio', array('length' => array(20, 20)))
            ->texto('D007_Tipo_Carteira_Banco_Brasil', 'Carteira', array('length' => array(10, 10)))
            ->texto('D007_Numero_Contrato', 'Número do Contrato', array('length' => array(10, 10)))
            ->texto('D007_Codigo_Baixa', 'Código da Baixa', array('length' => array(30, 30)))
            ->texto('D007_Nosso_Numero', 'Nosso Número(Último)', array('length' => array(15, 15)))
            ->grupo('Boleto')
            ->escolha('D007_Aceite', 'Aceite', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'N'))
            ->texto('D007_Especie', 'Espécie', array('value' => 'R$', 'length' => array(30, 30)))
            ->texto('D007_Especie_Documento', 'Espécie Doc', array('length' => array(30, 30)))
            ->texto('D007_Uso_Banco', 'Uso do banco', array('length' => array(30, 30)))
            ->valor('D007_Percentual_Juros_Dia', '% Juros por MÊS', 2, array('length' => array(15, 15)))
            ->valor('D007_Percentual_Multa', '% Multa após o vencimento', 2, array('length' => array(15, 15)))
            ->areaDeTexto('D007_Instrucoes_Boleto', 'Instruções Boleto', array('length' => array(3, 60)))
            ->campo('D007_C004_Id', 'hidden', 'EmpresaAtual', array('value' => (string) $contexto->empresa))
            ->grupo('Protesto')
            ->texto('D007_Instrucao_Protesto_1', 'Instr.Protesto 1', array('length' => array(30, 30)))
            ->texto('D007_Instrucao_Protesto_2', 'Instr.Protesto 2', array('length' => array(30, 30)))
            ->texto('D007_Instrucao_Cobranca_2', 'Instr.Cobrança', array('length' => array(30, 30)))
            ->areaDeTexto('D007_Instrucoes_Protesto', 'Instruções de Protesto', array('length' => array(3, 60)))
            ->escolha('D007_Flag_Tipo_Multa', 'Formato da multa no boleto', array('V' => 'Valor', 'P' => 'Porcentagem'), array('value' => 'V'))
            ->texto('D007_Variacao_Carteira', 'Variação da Carteira', array('length' => array(10, 10)))
            ->texto('D007_Tipo_Cobranca', 'Tipo de Cobrança (02VIN para vinculada)', array('length' => array(10, 10)))
            ->texto('D007_Numero_Sequencial_Remessa', 'Nº Sequencial Remessa (Último)', array('length' => array(10, 10)))
            ->campo('D007_Codigo_Cooperativa', 'hidden', 'Código Cooperativa', array('length' => array(12, 12)))
            ->campo('D007_Digito_Verificador_Cooperativa', 'hidden', 'Dígito Cooperativa', array('length' => array(1, 3)))
            ->texto('D007_Codigo_Cliente', 'Código Cliente', array('length' => array(10, 10)))
            ->campo('D007_Digito_Verificador_Cliente', 'hidden', 'Dígito Verificador', array('length' => array(1, 3)))
            ->escolha('D007_Baixar_Automatico_Valor_Excedido_Retorno', 'Baixa automatica com valores excedidos no retorno (adicionado em acréscimos/descontos)', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'S'))
            ->valor('D007_Valor_Maximo_Boleto_Sem_Registro', 'Valor máximo do boleto sem registro', 2, array('length' => array(20, 30)))
            ->escolha('D007_Modelo_Layout_Boleto', 'Modelo Layout Boleto', array('' => '1 Boleto por página', 2 => '3 Boletos por página'))
            ->escolha('D007_Layout_Cobranca', 'Layout Cobrança', array(1 => 'CNAB400', 2 => 'CNAB240'), array('value' => '1'))
            ->texto('D007_Nome_Cooperativa', 'Nome Cooperativa', array('length' => array(20, 30)))
            ->definicao();
    }
}
