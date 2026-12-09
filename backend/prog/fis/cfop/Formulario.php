<?php

namespace Fx\Prog\Fis\Cfop;

use Fx\Dominio\Fiscal\ReformaTributaria;
use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * A ficha da CFOP (prog/fis/fis001/form.php: fis001form01), nas seções do legado (tab.php:46-80).
 * A seção Reforma (form.php:808-960) usa o catálogo do domínio fiscal: a classificação depende da
 * CST, e as alíquotas são só de conferência (campos fx_, que não são coluna nem são gravados).
 */
final class Formulario implements Parte
{
    /** As D059_Id em que cada campo do ICMS aparece (form.php:1036-1065, o mostrarOcultarCamposForm). */
    private const CST = array(
        'D006_Aliquota_ICMS' => array('1', '2', '12', '3', '8', '10', '11', '14', '24'),
        'D006_Percentual_FCP' => array('1', '2', '12', '3', '8', '10', '11', '14', '24'),
        'D006_ST_ICMS_Interno' => array('1', '2', '3', '4', '12', '13', '5', '6', '7', '8', '10', '11', '14', '15', '16', '17', '18', '19', '20', '21', '22', '24'),
        'D006_Somar_FCP_ICMS_Interno' => array('1', '2', '3', '4', '12', '5', '6', '7', '8', '10', '11', '13', '14', '15', '16', '17', '18', '19', '20', '21', '22', '24'),
        'D006_Percentual_Partilha_ICMS_Origem' => array('1', '2', '3', '6', '12', '5', '13', '7', '8', '10', '11', '14', '15', '16', '17', '18', '19', '20', '21', '22', '24'),
        'D006_Percentual_Partilha_ICMS_Destino' => array('1', '2', '3', '6', '12', '5', '13', '7', '8', '10', '11', '14', '15', '16', '17', '18', '19', '20', '21', '22', '24'),
        'D006_Flag_Endereco_Aliquota_Icms_Interno_Difal' => array('1', '2', '3', '6', '12', '5', '13', '7', '8', '10', '11', '14', '15', '16', '17', '18', '19', '20', '21', '22', '24'),
        'D006_Flag_Somar_Fator_ICMS_Dif_Base' => array('1', '2', '3', '12', '13', '5', '6', '7', '8', '10', '11', '14', '15', '16', '17', '18', '19', '20', '21', '22', '24'),
        'D006_Flag_Deb_Crd_ST' => array('2', '12', '4', '13', '8', '9', '10', '11', '14', '18', '19', '20', '23', '24'),
        'D006_Flag_Substituicao_Tributaria' => array('2', '12', '4', '13', '8', '9', '10', '11', '14', '18', '19', '20', '23', '24'),
        'D006_Flag_Deduz_FCP_ST_Valor_ST' => array('2', '12', '4', '13', '8', '9', '10', '11', '14', '18', '19', '20', '23', '24'),
        'D006_Flag_Somar_Despesas_Base_ST' => array('1', '2', '12', '3', '4', '13', '8', '9', '10', '11', '14', '18', '19', '20', '23', '24'),
        'D006_Flag_ST_VA' => array('2', '12', '4', '13', '8', '9', '10', '11', '14', '18', '19', '20', '23', '24'),
        'D006_Flag_Ajustar_MVA' => array('2', '12', '4', '13', '8', '9', '10', '11', '14', '18', '19', '20', '23', '24'),
        'D006_Reducao_MVA' => array('2', '12', '4', '13', '8', '9', '10', '11', '14', '18', '19', '20', '23', '24'),
        'D006_Percentual_Reducao_ICMS' => array('2', '3', '12', '4', '8', '9', '10', '13', '11', '14', '18', '19', '20', '23', '24'),
        'D006_ST_ICMS_Inter_Estadual' => array('2', '3', '12', '4', '10', '11', '14', '18', '19', '20', '24'),
        'D006_Flag_Reduz_Base_DIFAL' => array('2', '3', '12', '4', '8', '9', '10', '13', '11', '14', '18', '19', '20', '23', '24'),
        'D006_Percentual_Reducao_Base_DIFAL' => array('2', '3', '12', '4', '8', '9', '10', '13', '11', '14', '18', '19', '20', '23', '24'),
        'D006_Modalidade_ICMS_Substituicao' => array('2', '12', '4', '10', '11', '14', '18', '19', '20', '24'),
        'D006_ST_MVA' => array('2', '12', '4', '13', '8', '9', '10', '11', '14', '18', '19', '20', '23', '24'),
        'D006_ST_ICMS_Interno_Reducao' => array('2', '12', '4', '10', '11', '14', '18', '19', '20', '24'),
        'D006_Percentual_Base_Operacao_Propria' => array('12', '14'),
        'D006_UF_ICMS_Substituicao_Devido' => array('12', '14'),
        'D006_Modalidade_ICMS' => array('1', '2', '12', '3', '8', '10', '11', '14', '24'),
        'D006_Motivo_Desoneracao_ICMS' => array('3', '4', '5', '6', '7', '10', '11', '13', '14'),
        'D006_Flag_Destaca_Reducao_ICMS_XML' => array('8'),
        'D006_Codigo_Beneficio_Reducao_Base_ICMS' => array('8'),
    );

    public function definicao(Contexto $contexto): Definicao
    {
        $reforma = new ReformaTributaria();
        $definicao = Construtor::de('D006', 'D006_Id')
            ->secao('Geral')
            ->texto('D006_Codigo_CFOP', 'Código CFOP', array('length' => array(6, 6)))
            ->texto('D006_Codigo_CFOP_Contra_Partida', 'CFOP Contra Partida', array('length' => array(255, 255)))
            ->texto('D006_Descricao', 'Descrição', array('length' => array(50, 50)))
            ->escolha('D006_Flag_Entrada_Saida', 'Saida/Entrada', array('' => '', 'S' => 'Saida', 'E' => 'Entrada'))
            ->escolha('D006_Flag_Estado', 'Estado', array('' => '', 'D' => 'Dentro do Estado', 'F' => 'Fora do Estado', 'I' => 'Internacional'))
            ->escolha('D006_Flag_Devolucao', 'Devolução', array('' => '', 'N' => 'Não', 'S' => 'Sim'))
            ->escolha('D006_Flag_Venda_Compra_Outros', 'Tipo', array('' => '', 'V' => 'Venda', 'C' => 'Compra', 'T' => 'Transferencia', 'OE' => 'Outras entradas', 'OS' => 'Outras saídas', 'DV' => 'Devolução Vendas', 'DC' => 'Devolução Compras', 'TR' => 'Transporte'))
            ->escolha('D006_Flag_Departamento', 'Departamento', array('' => '', 'COMERCIAL' => 'Comercial', 'ADMINISTRACAO' => 'Administração'))
            ->areaDeTexto('D006_Observacao', 'Observação', array('length' => array(5, 65)))
            ->areaDeTexto('D006_Observacao_Produto', 'Observação Produto', array('length' => array(5, 65)))
            ->escolha('D006_Flag_Inativo', 'Inativar CFOP', array('' => '', 'N' => 'Não', 'S' => 'Sim'))
            ->escolhaDaBase('D006_D006_Id', 'CFOP devolução', 'D006', 'D006_Id', 'D006_Codigo_CFOP, D006_Descricao', 'where D006_Flag_Inativo!=\'S\' order by D006_Codigo_CFOP', true)
            ->escolhaDaBase('D006_D188_Id', 'Observação Fiscal', 'D188', 'D188_Id', 'D188_Descricao_Observacao', 'order by D188_Descricao_Observacao', true)
            ->escolhaDaBase('D006_C004_Id', 'Empresa', 'C004', 'C004_Id', 'C004_Nome_Abreviado', 'WHERE C004_Flag_Ativo = "S" order by C004_Nome_Abreviado', true)
            ->secao('Estoque')
            ->escolha('D006_Flag_Estoque', 'Estoque', array('' => '', 'N' => 'Não altera estoque', 'C' => 'Credita', 'D' => 'Debita'))
            ->escolha('D006_Flag_MMF', 'Min, Max e Frequencia', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->escolha('D006_Flag_Atualiza_Custo', 'Atualiza custo', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->escolha('D006_Flag_Unidade_Tributavel', 'Possui unidade tributável', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->secao('Financeiro')
            ->escolha('D006_Flag_Gera_Contas', 'Gera contas', array('' => '', 'N' => 'Não gera contas', 'R' => 'Receber', 'P' => 'Pagar'))
            ->busca('D006_D014_Id', 'Conta', 'cad/plano')
            ->busca('D006_D073_Id', 'Centro de custos', 'cad/cad015')
            ->secao('Retorno')
            ->escolha('D006_Flag_Retorno', 'Possui retorno', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->texto('D006_Numero_Dias_Retorno', 'Dias para retorno', array('length' => array(5, 5)))
            ->secao('ICMS')
            ->escolha('D006_Flag_Isento_ICMS', 'Isento ICMS', array('' => '', 'S' => 'Sim', 'N' => 'Não', 'D' => 'Desonerado'))
            ->escolha('D006_Flag_Somar_IPI_Base_ICMS', 'Somar IPI na base', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->escolha('D006_Flag_Somar_ICMS_Diferido', 'Somar ICMS diferido na base', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->escolha('D006_Flag_Deb_Crd_ICMS', 'Credita ICMS?', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->texto('D006_Valor_Codigo_Beneficio_Fiscal', 'Codigo Benefício Fiscal', array('length' => array(10, 10)))
            ->texto('D006_Codigo_Beneficio_Reducao_Base_ICMS', 'Cód. Benefício Fiscal Red. BC', array('length' => array(10, 10), 'uppercase' => false))
            ->valor('D006_Percentual_Reducao_ICMS', '% Redução ICMS', 2, array('length' => array(5, 5)))
            ->escolhaDaBase('D006_D059_Id', 'Situação tributária', 'D059', 'D059_Id', 'D059_Codigo_ST,D059_Descricao_Origem', 'order by D059_Simples_Nacional, D059_Codigo_ST', true)
            ->valor('D006_Aliquota_ICMS', '% ICMS', 2, array('length' => array(5, 5)))
            ->valor('D006_Percentual_Partilha_ICMS_Destino', '% Partilha ICMS Destino', 2, array('length' => array(5, 5)))
            ->valor('D006_Percentual_Partilha_ICMS_Origem', '% Partilha ICMS Origem', 2, array('length' => array(5, 5)))
            ->escolha('D006_Flag_Somar_Fator_ICMS_Dif_Base', 'Somar fator partilha ICMS na base?', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->escolha('D006_Flag_Calcula_FCP', 'Calcular FCP?', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->escolha('D006_Flag_Calcula_FCP_ST', 'Calcular FCP ST?', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->escolha('D006_Flag_Calcula_FCP_Retido', 'Calcular FCP Retido?', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->escolhaDaBase('D006_UF_ICMS_Substituicao_Devido', 'UF para qual é devido o ICMS ST', 'D018', 'D018_UF', 'D018_UF,D018_Estado', 'order by D018_Id', true)
            ->valor('D006_Percentual_Base_Operacao_Propria', '% da BC operação própria', 2, array('length' => array(5, 5)))
            ->escolha('D006_Flag_Somar_DIFAL_Custo', 'Somar DIFAL no Custo?', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->escolha('D006_Flag_Substituicao_Tributaria', 'Substituição Tributária', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->escolha('D006_Flag_ST_VA', 'Agrega MVA', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->escolha('D006_Flag_Ajustar_MVA', 'Ajustar MVA', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->escolha('D006_Flag_Deb_Crd_ST', 'Credita ST?', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->valor('D006_ST_ICMS_Inter_Estadual', '% ICMS Inter Estadual', 2, array('length' => array(5, 5)))
            ->valor('D006_ST_ICMS_Interno', '% ICMS Interno', 2, array('length' => array(5, 5)))
            ->valor('D006_ST_ICMS_Interno_Reducao', '% Redução BC do ICMS ST', 2, array('length' => array(5, 5)))
            ->valor('D006_ST_MVA', 'MVA', 2, array('length' => array(5, 5)))
            ->valor('D006_Reducao_MVA', '% Redução MVA', 2, array('length' => array(5, 5)))
            ->escolha('D006_Flag_Somar_Despesas_Base_ST', 'Somar despesas na base ICMS/ST', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->escolha('D006_Somar_FCP_ICMS_Interno', 'Somar FCP na alíquota de ICMS Interno?', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->escolha('D006_Modalidade_ICMS_Substituicao', 'Modalidade de deter. da BC do ICMS ST', array('' => '', 0 => 'Preço tabelado ou máximo sugerido', 1 => 'Lista Negativa (valor)', 2 => 'Lista Positiva (valor)', 3 => 'Lista Neutra (valor)', 4 => 'Margem Valor Agregado (%)', 5 => 'Pauta (valor)', 6 => 'Valor da Operação'))
            ->escolha('D006_Modalidade_ICMS', 'Modalidade de deter. da BC do ICMS', array('' => '', 0 => 'Margem Valor Agregado (%)', 1 => 'Pauta (Valor)', 2 => 'Preço Tabelado Máx. (valor)', 3 => 'Valor da Operação'))
            ->escolha('D006_Deduz_ICMS_Desonerado_Valor_Total', 'Deduz ICMS desonerado valor total?', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'S'))
            ->valor('D006_Percentual_FCP', '% FCP', 2, array('length' => array(5, 5)))
            ->valor('D006_Percentual_Reducao_Base_DIFAL', '% Red. exclusiva da BC do DIFAL', 2, array('length' => array(5, 5)))
            ->escolha('D006_Flag_Reduz_Base_DIFAL', 'Usar red. do ICMS na BC do DIFAL?', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'S'))
            ->escolha('D006_Flag_Deduz_FCP_ST_Valor_ST', 'Reduz FCP ST do Valor ST?', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'S'))
            ->escolha('D006_Flag_Endereco_Aliquota_Icms_Interno_Difal', 'Usar % ICMS interno Difal da UF endereço', array('P' => 'Padrão', 'E' => 'Entrega'), array('value' => 'P'))
            ->escolha('D006_Flag_Destaca_Reducao_ICMS_XML', 'Destaca % redução ICMS no XML?', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'S'))
            ->escolha('D006_Motivo_Desoneracao_ICMS', 'Motivo desoneração', array('' => '', 1 => '1 - Táxi', 3 => '3 - Uso na agropecuária', 4 => '4 - Frotista/Locadora', 5 => '5 - Diplomático/Consular', 6 => '6 - Utilitários e Motocicletas da Amazônia Ocidental e Áreas de Livre Comércio', 7 => '7 - SUFRAMA', 8 => '8 - Venda a Órgão Público', 9 => '9 - Outros', 10 => '10 - Deficiente Condutor', 11 => '11 - Deficiente Não Condutor', 12 => '12 - Órgão de fomento e desenvolvimento agropecuário'))
            ->escolha('D006_Flag_Isento_ICMS_Credito', 'Isento ICMS Crédito (Simples Nacional)', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'N'))
            ->secao('IPI')
            ->escolha('D006_Flag_Isento_IPI', 'Isento IPI', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->escolha('D006_Flag_Somar_Despesas_Base_IPI', 'Somar Despesas na base', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->escolha('D006_Flag_Credita_IPI', 'Credita IPI?', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->escolhaDaBase('D006_D088_Id', 'Sit.tributária com aliquota', 'D088', 'D088_Id', 'D088_Codigo_ST,D088_Descricao', 'order by D088_Codigo_ST,D088_Descricao', true)
            ->escolhaDaBase('D006_D088_Id_Sem_Aliquota', 'Sit.tributária sem aliquota', 'D088', 'D088_Id', 'D088_Codigo_ST,D088_Descricao', 'order by D088_Codigo_ST,D088_Descricao', true)
            ->texto('D006_Codigo_Enq_Legal_IPI', 'Cód. Enquadramento IPI', array('length' => array(3, 3)))
            ->valor('D006_Reducao_Aliquota_IPI', '% Redução aliquota IPI', 2, array('length' => array(5, 5)))
            ->secao('PIS')
            ->escolha('D006_Flag_Isento_PIS', 'Isento PIS', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->escolha('D006_Flag_Forma_Calculo_PIS', 'Base cálculo', array('' => '', 'V' => 'Venda', 'L' => 'Lucro'))
            ->escolha('D006_Situacao_Tributaria_PIS', 'Situação Tributária', array('' => '', '01' => '01 - Operação Tributável com Alíquota Básica', '02' => '02 - Operação Tributável com Alíquota Diferenciada', '03' => '03 - Operação Tributável com Alíquota por Unidade de Medida de Produto', '04' => '04 - Operação Tributável Monofásica - Revenda a Alíquota Zero', '05' => '05 - Operação Tributável por Substituição Tributária', '06' => '06 - Operação Tributável a Alíquota Zero', '07' => '07 - Operação Isenta da Contribuição', '08' => '08 - Operação sem Incidência da Contribuição', '09' => '09 - Operação com Suspensão da Contribuição', 49 => '49 - Outras Operações de Saída', 50 => '50 - Operação com Direito a Crédito - Vinculada Exclusivamente a Receita Tributada no Mercado Interno', 51 => '51 - Operação com Direito a Crédito – Vinculada Exclusivamente a Receita Não Tributada no Mercado Interno', 52 => '52 - Operação com Direito a Crédito - Vinculada Exclusivamente a Receita de Exportação', 53 => '53 - Operação com Direito a Crédito - Vinculada a Receitas Tributadas e Não-Tributadas no Mercado Interno', 54 => '54 - Operação com Direito a Crédito - Vinculada a Receitas Tributadas no Mercado Interno e de Exportação', 55 => '55 - Operação com Direito a Crédito - Vinculada a Receitas Não-Tributadas no Mercado Interno e de Exportação', 56 => '56 - Operação com Direito a Crédito - Vinculada a Receitas Tributadas e Não-Tributadas no Mercado Interno, e de Exportação', 60 => '60 - Crédito Presumido - Operação de Aquisição Vinculada Exclusivamente a Receita Tributada no Mercado Interno', 61 => '61 - Crédito Presumido - Operação de Aquisição Vinculada Exclusivamente a Receita Não-Tributada no Mercado Interno', 62 => '62 - Crédito Presumido - Operação de Aquisição Vinculada Exclusivamente a Receita de Exportação', 63 => '63 - Crédito Presumido - Operação de Aquisição Vinculada a Receitas Tributadas e Não-Tributadas no Mercado Interno', 64 => '64 - Crédito Presumido - Operação de Aquisição Vinculada a Receitas Tributadas no Mercado Interno e de Exportação', 65 => '65 - Crédito Presumido - Operação de Aquisição Vinculada a Receitas Não-Tributadas no Mercado Interno e de Exportação', 66 => '66 - Crédito Presumido - Operação de Aquisição Vinculada a Receitas Tributadas e Não-Tributadas no Mercado Interno, e de Exportação', 67 => '67 - Crédito Presumido - Outras Operações', 70 => '70 - Operação de Aquisição sem Direito a Crédito', 71 => '71 - Operação de Aquisição com Isenção', 72 => '72 - Operação de Aquisição com Suspensão', 73 => '73 - Operação de Aquisição a Alíquota Zero', 74 => '74 - Operação de Aquisição sem Incidência da Contribuição', 75 => '75 - Operação de Aquisição por Substituição Tributária', 98 => '98 - Outras Operações de Entrada', 99 => '99 - Outras Operações'))
            ->escolha('D006_Flag_Deb_Crd_PIS', 'Credita PIS?', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->escolha('D006_Flag_Deduz_ICMS_Base_PIS', 'Deduz ICMS da base?', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'N'))
            ->escolha('D006_Flag_Deduz_FCP_Base_PIS', 'Deduz FCP da base?', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'N'))
            ->escolha('D006_Flag_Deduz_Partilha_ICMS_Destino_Base_PIS', 'Deduz Prtlh. ICMS Dest. da base?', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'N'))
            ->escolha('D006_Flag_Somar_Despesas_Base_PIS', 'Somar Despesas na base', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->escolha('D006_Flag_Envia_PIS_XML', 'Retém PIS', array('N' => 'Não', 'S' => 'Sim'), array('value' => 'N'))
            ->escolha('D006_Flag_Somar_IPI_Base_Retido', 'Somar IPI na base retido', array('N' => 'Não', 'S' => 'Sim'), array('value' => 'N'))
            ->escolha('D006_Flag_Somar_ST_Base_Retido', 'Somar ST na base retido', array('N' => 'Não', 'S' => 'Sim'), array('value' => 'N'))
            ->escolha('D006_Flag_Somar_FCP_Base_Retido', 'Somar FCP na base retido', array('N' => 'Não', 'S' => 'Sim'), array('value' => 'N'))
            ->valor('D006_Percentual_Reducao_PIS', '% Redução PIS', 2, array('length' => array(5, 5)))
            ->valor('D006_Aliquota_PIS', '% PIS', 2, array('length' => array(5, 5)))
            ->secao('Cofins')
            ->escolha('D006_Flag_Isento_COFINS', 'Isento COFINS', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->escolha('D006_Flag_Forma_Calculo_COFINS', 'Base cálculo', array('' => '', 'V' => 'Venda', 'L' => 'Lucro'))
            ->escolha('D006_Situacao_Tributaria_COFINS', 'Situação Tributária', array('' => '', '01' => '01 - Operação Tributável com Alíquota Básica', '02' => '02 - Operação Tributável com Alíquota Diferenciada', '03' => '03 - Operação Tributável com Alíquota por Unidade de Medida de Produto', '04' => '04 - Operação Tributável Monofásica - Revenda a Alíquota Zero', '05' => '05 - Operação Tributável por Substituição Tributária', '06' => '06 - Operação Tributável a Alíquota Zero', '07' => '07 - Operação Isenta da Contribuição', '08' => '08 - Operação sem Incidência da Contribuição', '09' => '09 - Operação com Suspensão da Contribuição', 49 => '49 - Outras Operações de Saída', 50 => '50 - Operação com Direito a Crédito - Vinculada Exclusivamente a Receita Tributada no Mercado Interno', 51 => '51 - Operação com Direito a Crédito - Vinculada Exclusivamente a Receita Não-Tributada no Mercado Interno', 52 => '52 - Operação com Direito a Crédito - Vinculada Exclusivamente a Receita de Exportação', 53 => '53 - Operação com Direito a Crédito - Vinculada a Receitas Tributadas e Não-Tributadas no Mercado Interno', 54 => '54 - Operação com Direito a Crédito - Vinculada a Receitas Tributadas no Mercado Interno e de Exportação', 55 => '55 - Operação com Direito a Crédito - Vinculada a Receitas Não Tributadas no Mercado Interno e de Exportação', 56 => '56 - Operação com Direito a Crédito - Vinculada a Receitas Tributadas e Não-Tributadas no Mercado Interno e de Exportação', 60 => '60 - Crédito Presumido - Operação de Aquisição Vinculada Exclusivamente a Receita Tributada no Mercado Interno', 61 => '61 - Crédito Presumido - Operação de Aquisição Vinculada Exclusivamente a Receita Não-Tributada no Mercado Interno', 62 => '62 - Crédito Presumido - Operação de Aquisição Vinculada Exclusivamente a Receita de Exportação', 63 => '63 - Crédito Presumido - Operação de Aquisição Vinculada a Receitas Tributadas e Não-Tributadas no Mercado Interno', 64 => '64 - Crédito Presumido - Operação de Aquisição Vinculada a Receitas Tributadas no Mercado Interno e de Exportação', 65 => '65 - Crédito Presumido - Operação de Aquisição Vinculada a Receitas Não-Tributadas no Mercado Interno e de Exportação', 66 => '66 - Crédito Presumido - Operação de Aquisição Vinculada a Receitas Tributadas e Não-Tributadas no Mercado Interno e de Exportação', 67 => '67 - Crédito Presumido - Outras Operações', 70 => '70 - Operação de Aquisição sem Direito a Crédito', 71 => '71 - Operação de Aquisição com Isenção', 72 => '72 - Operação de Aquisição com Suspensão', 73 => '73 - Operação de Aquisição a Alíquota Zero', 74 => '74 - Operação de Aquisição sem Incidência da Contribuição', 75 => '75 - Operação de Aquisição por Substituição Tributária', 98 => '98 - Outras Operações de Entrada', 99 => '99 - Outras Operações'))
            ->escolha('D006_Flag_Deb_Crd_COFINS', 'Credita COFINS?', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->escolha('D006_Flag_Deduz_ICMS_Base_COFINS', 'Deduz ICMS da base?', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'N'))
            ->escolha('D006_Flag_Deduz_FCP_Base_COFINS', 'Deduz FCP da base?', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'N'))
            ->escolha('D006_Flag_Deduz_Partilha_ICMS_Destino_Base_COFINS', 'Deduz Prtlh. ICMS Dest. da base?', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'N'))
            ->escolha('D006_Flag_Somar_Despesas_Base_COFINS', 'Somar Despesas na base', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->escolha('D006_Flag_Envia_COFINS_XML', 'Retém COFINS', array('N' => 'Não', 'S' => 'Sim'), array('value' => 'N'))
            ->escolha('D006_Flag_Somar_IPI_Base_COFINS_Retido', 'Somar IPI na base retido', array('N' => 'Não', 'S' => 'Sim'), array('value' => 'N'))
            ->escolha('D006_Flag_Somar_ST_Base_COFINS_Retido', 'Somar ST na base retido', array('N' => 'Não', 'S' => 'Sim'), array('value' => 'N'))
            ->escolha('D006_Flag_Somar_FCP_Base_COFINS_Retido', 'Somar FCP na base retido', array('N' => 'Não', 'S' => 'Sim'), array('value' => 'N'))
            ->valor('D006_Percentual_Reducao_COFINS', '% Redução COFINS', 2, array('length' => array(5, 5)))
            ->valor('D006_Aliquota_COFINS', '% COFINS', 2, array('length' => array(5, 5)))
            ->secao('Outros')
            ->escolha('D006_Flag_Isento_IRPJ', 'Isento IRPJ', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->escolha('D006_Flag_Isento_CSLL', 'Isento CSLL', array('' => '', 'S' => 'Sim', 'N' => 'Não'))
            ->escolha('D006_Base_Calculo_Credito', 'Cód Base de Cálculo do Crédito PIS/COFINS', array('' => '', '01' => '01 - Aquisição de bens para revenda', '02' => '02 - Aquisição de bens utilizados como insumo', '03' => '03 - Aquisição de serviços utilizados como insumo', '04' => '04 - Energia elétrica e térmica, inclusive sob a forma de vapor', '05' => '05 - Aluguéis de prédios', '06' => '06 - Aluguéis de máquinas e equipamentos', '07' => '07 - Armazenagem de mercadoria e frete na operação de venda', '08' => '08 - Contraprestações de arrendamento mercantil', '09' => '09 - Máquinas, equipamentos e outros bens incorporados ao ativo imobilizado (crédito sobre encargos de depreciação).', 10 => '10 - Máquinas, equipamentos e outros bens incorporados ao ativo imobilizado (crédito com base no valor de aquisição).', 11 => '11 - Amortização e Depreciação de edificações e benfeitorias em imóveis', 12 => '12 - Devolução de Vendas Sujeitas à Incidência Não-Cumulativa', 13 => '13 - Outras Operações com Direito a Crédito (inclusive os créditos presumidos sobre receitas)', 14 => '14 - Atividade de Transporte de Cargas – Subcontratação', 15 => '15 - Atividade Imobiliária – Custo Incorrido de Unidade Imobiliária', 16 => '16 - Atividade Imobiliária – Custo Orçado de unidade não concluída', 17 => '17 - Atividade de Prestação de Serviços de Limpeza, Conservação e Manutenção – vale-transporte, vale-refeição ou vale-alimentação, fardamento ou uniforme.', 18 => '18 - Estoque de abertura de bens'))
            ->escolha('D006_Indicador_Natureza_Frete', 'Natureza do Frete', array('' => '', 0 => '0 - Operações de vendas, com ônus suportado pelo estabelecimento vendedor', 1 => '1 - Operações de vendas, com ônus suportado pelo adquirente', 2 => '2 - Operações de compras (bens para revenda, matériasprima e outros produtos, geradores de crédito)', 3 => '3 - Operações de compras (bens para revenda, matériasprima e outros produtos, não geradores de crédito)', 4 => '4 - Transferência de produtos acabados entre estabelecimentos da pessoa jurídica', 5 => '5 - Transferência de produtos em elaboração entre estabelecimentos da pessoa jurídic', 9 => '9 - Outras'))
            ->areaDeTexto('D006_Impressao_Dados_Produtos_DANFE', 'Define os dados do produto impressos na DANFE', array('length' => array(5, 65)))
            ->escolha('D006_Flag_Tipo_Desconto', 'Tipo Desconto no ICMS (Aplicado no Valor Total)', array('C' => 'Condicional (Não abate na base do ICMS)', 'I' => 'Incondicional (Abate na base do ICMS)'), array('value' => 'C'))
            ->escolha('D006_Flag_Tipo_Desconto_PIS_COFINS', 'Tipo Desconto no PIS/COFINS (Aplicado no Valor Total)', array('C' => 'Condicional (Não abate na base do PIS/COFINS)', 'I' => 'Incondicional (Abate na base do PIS/COFINS)'), array('value' => 'C'))
            ->escolha('D006_Flag_Tipo_Desconto_IPI', 'Tipo Desconto no IPI (Aplicado no Valor Total)', array('C' => 'Condicional (Não abate na base do IPI)', 'I' => 'Incondicional (Abate na base do IPI)'), array('value' => 'C'))
            ->escolha('D006_Flag_Destaca_Desconto_NF', 'Destaca Desconto NF', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'N'))
            ->valor('D006_Percentual_Desconto_CFOP', '% Desconto', 2, array('length' => array(5, 5)))
            ->escolha('D006_Flag_Somar_Despesas_Base_IRPJ', 'Soma Despesas Base IRPJ', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'N'))
            ->escolha('D006_Flag_Somar_Despesas_Base_CSLL', 'Soma Despesas Base CSLL', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'N'))
            ->escolha('D006_Flag_Somar_FCP_Base_CSLL', 'Somar FCP na base CSLL', array('N' => 'Não', 'S' => 'Sim'), array('value' => 'N'))
            ->escolha('D006_Flag_Somar_IPI_Base_CSLL', 'Somar IPI na base CSLL', array('N' => 'Não', 'S' => 'Sim'), array('value' => 'N'))
            ->escolha('D006_Flag_Somar_ST_Base_CSLL', 'Somar ST na base CSLL', array('N' => 'Não', 'S' => 'Sim'), array('value' => 'N'))
            ->escolha('D006_Flag_Somar_FCP_Base_IRPJ', 'Somar FCP na base IRPJ', array('N' => 'Não', 'S' => 'Sim'), array('value' => 'N'))
            ->escolha('D006_Flag_Somar_IPI_Base_IRPJ', 'Somar IPI na base IRPJ', array('N' => 'Não', 'S' => 'Sim'), array('value' => 'N'))
            ->escolha('D006_Flag_Somar_ST_Base_IRPJ', 'Somar ST na base IRPJ', array('N' => 'Não', 'S' => 'Sim'), array('value' => 'N'))
            ->escolha('D006_Flag_Envia_IRPJ_XML', 'Envia IRPJ no XML', array('N' => 'Não', 'S' => 'Sim'), array('value' => 'N'))
            ->escolha('D006_Flag_Envia_CSLL_XML', 'Envia CSLL no XML', array('N' => 'Não', 'S' => 'Sim'), array('value' => 'N'))
            ->escolha('D006_Flag_Escritura_Sped_Contribuicoes', 'Escritura SPED Contribuições', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'S'))
            ->escolha('D006_Flag_ICMS_Deson_DANFE', 'Imprimir ICMS Deson. DANFE', array('N' => 'NÃO', 'S' => 'SIM'), array('value' => 'N'))
            ->texto('D006_Codigo_Beneficio_Credito_Presumido', 'Cód. Benefício Fiscal Cred. Pres.', array('length' => array(10, 10), 'uppercase' => false))
            ->valor('D006_Percentual_Beneficio_Credito_Presumido', '% Benefício Fiscal Cred. Pres', 2, array('length' => array(5, 5)))
            ->secao('Reforma')
            ->escolha('D006_Situacao_Tributaria_CBS_IBS', 'CST CBS/IBS', array('' => '...') + $reforma->csts(), array('calcula' => true))
            ->escolha('D006_Classificacao_Tributaria_CBS_IBS', 'Classificação Trib. CBS/IBS', array('' => '...'), array('calcula' => true))
            ->valor('fx_Aliquota_CBS', '% CBS', 2, array('readonly' => true))
            ->valor('fx_Reducao_CBS', '% Red. CBS', 2, array('readonly' => true))
            ->valor('fx_Diferimento_CBS', '% Dif. CBS', 2, array('readonly' => true))
            ->valor('fx_Aliquota_IBS_UF', '% IBS UF', 2, array('readonly' => true))
            ->valor('fx_Reducao_IBS_UF', '% Red. IBS UF', 2, array('readonly' => true))
            ->valor('fx_Diferimento_IBS_UF', '% Dif. IBS UF', 2, array('readonly' => true))
            ->valor('fx_Aliquota_IBS_Municipal', '% IBS Mun.', 2, array('readonly' => true))
            ->valor('fx_Reducao_IBS_Municipal', '% Red. IBS Mun.', 2, array('readonly' => true))
            ->valor('fx_Diferimento_IBS_Municipal', '% Dif. IBS Mun.', 2, array('readonly' => true))
            ->escolha('D006_Situacao_Tributaria_CBS_IBS_Regular', 'CST CBS/IBS Reg.', array('' => '...') + $reforma->csts(), array('calcula' => true))
            ->escolha('D006_Classificacao_Tributaria_CBS_IBS_Regular', 'Classificação Trib. CBS/IBS Reg.', array('' => '...'), array('calcula' => true))
            ->valor('fx_Aliquota_CBS_Regular', '% CBS Reg.', 2, array('readonly' => true))
            ->valor('fx_Reducao_CBS_Regular', '% Red. CBS Reg.', 2, array('readonly' => true))
            ->valor('fx_Diferimento_CBS_Regular', '% Dif. CBS Reg.', 2, array('readonly' => true))
            ->valor('fx_Aliquota_IBS_UF_Regular', '% IBS UF Reg.', 2, array('readonly' => true))
            ->valor('fx_Reducao_IBS_UF_Regular', '% Red. IBS UF Reg.', 2, array('readonly' => true))
            ->valor('fx_Diferimento_IBS_UF_Regular', '% Dif. IBS UF Reg.', 2, array('readonly' => true))
            ->valor('fx_Aliquota_IBS_Municipal_Regular', '% IBS Mun. Reg.', 2, array('readonly' => true))
            ->valor('fx_Reducao_IBS_Municipal_Regular', '% Red. IBS Mun. Reg.', 2, array('readonly' => true))
            ->valor('fx_Diferimento_IBS_Municipal_Regular', '% Dif. IBS Mun. Reg.', 2, array('readonly' => true))
            ->escolha('D006_Flag_Nao_Somar_IBS_CBS_Valor_Total_Reforma', 'Somar IBS/CBS no total reforma', array('S' => 'Sim', 'N' => 'Não'))
            ->escolha('D006_Flag_Deduz_PIS_Base_IBS_CBS', 'Deduzir PIS da base', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'S'))
            ->escolha('D006_Flag_Deduz_COFINS_Base_IBS_CBS', 'Deduzir COFINS da base', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'S'))
            ->escolha('D006_Flag_Deduz_ICMS_Base_IBS_CBS', 'Deduzir ICMS próprio da base', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'S'))
            ->escolha('D006_Flag_Deduz_DIFAL_Base_IBS_CBS', 'Deduzir partilha ICMS destino (DIFAL) da base', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'S'))
            ->escolha('D006_Flag_Deduz_FCP_Base_IBS_CBS', 'Deduzir FCP próprio da base', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'S'))
            ->escolha('D006_Flag_Deduz_FCP_Dest_Base_IBS_CBS', 'Deduzir partilha FCP destino da base', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'S'))
            ->escolha('D006_Flag_Deb_Crd_CBS', 'Credita CBS', array('N' => 'Não', 'S' => 'Sim'), array('value' => 'N'))
            ->escolha('D006_Flag_Deb_Crd_IBS', 'Credita IBS', array('N' => 'Não', 'S' => 'Sim'), array('value' => 'N'))
            ->secao('GNRE')
            ->escolha('D006_Flag_Gera_GNRE_ST', 'Gera GNRE ST', array('N' => 'NÃO', 'S' => 'SIM'), array('value' => 'N'))
            ->escolha('D006_Flag_Gera_GNRE_DIFAL', 'Gera GNRE DIFAL', array('N' => 'NÃO', 'S' => 'SIM'), array('value' => 'N'))
            ->escolha('D006_Flag_Gera_GNRE_FCP', 'Gera GNRE FCP', array('N' => 'NÃO', 'S' => 'SIM'), array('value' => 'N'))
            // form.php:811-834: a classificação só oferece as da CST escolhida.
            ->dependeDeOpcoes('D006_Classificacao_Tributaria_CBS_IBS', 'D006_Situacao_Tributaria_CBS_IBS', static fn (string $cst): array => array('' => '...') + $reforma->classificacoes($cst))
            ->dependeDeOpcoes('D006_Classificacao_Tributaria_CBS_IBS_Regular', 'D006_Situacao_Tributaria_CBS_IBS_Regular', static fn (string $cst): array => array('' => '...') + $reforma->classificacoes($cst))
            // src/hardness3/configuracoes/D006.php:5: restricaoIncluirUpdate de D006_Flag_Devolucao.
            ->obrigatorio('D006_Flag_Devolucao')
            // src/hardness3/configuracoes/D006.php:8: restricaoIncluirUpdate de D006_Flag_Departamento.
            ->obrigatorio('D006_Flag_Departamento')
            // src/hardness3/configuracoes/D006.php:11: restricaoIncluirUpdate de D006_Flag_Inativo.
            ->obrigatorio('D006_Flag_Inativo')
            // src/hardness3/configuracoes/D006.php:14: restricaoIncluirUpdate de D006_Flag_Deb_Crd_ICMS.
            ->obrigatorio('D006_Flag_Deb_Crd_ICMS')
            // src/hardness3/configuracoes/D006.php:17: restricaoIncluirUpdate de D006_Flag_Credita_IPI.
            ->obrigatorio('D006_Flag_Credita_IPI')
            // src/hardness3/configuracoes/D006.php:20: restricaoIncluirUpdate de D006_Flag_Forma_Calculo_PIS.
            ->obrigatorio('D006_Flag_Forma_Calculo_PIS')
            // src/hardness3/configuracoes/D006.php:23: restricaoIncluirUpdate de D006_Situacao_Tributaria_PIS.
            ->obrigatorio('D006_Situacao_Tributaria_PIS')
            // src/hardness3/configuracoes/D006.php:26: restricaoIncluirUpdate de D006_Flag_Forma_Calculo_COFINS.
            ->obrigatorio('D006_Flag_Forma_Calculo_COFINS')
            // src/hardness3/configuracoes/D006.php:29: restricaoIncluirUpdate de D006_Situacao_Tributaria_COFINS.
            ->obrigatorio('D006_Situacao_Tributaria_COFINS')
            // src/hardness3/configuracoes/D006.php:32: restricaoIncluirUpdate de D006_Codigo_CFOP.
            ->obrigatorio('D006_Codigo_CFOP')
            // src/hardness3/configuracoes/D006.php:35: restricaoIncluirUpdate de D006_Descricao.
            ->obrigatorio('D006_Descricao')
            // src/hardness3/configuracoes/D006.php:38: restricaoIncluirUpdate de D006_Flag_Entrada_Saida.
            ->obrigatorio('D006_Flag_Entrada_Saida')
            // src/hardness3/configuracoes/D006.php:41: restricaoIncluirUpdate de D006_Flag_Estado.
            ->obrigatorio('D006_Flag_Estado')
            // src/hardness3/configuracoes/D006.php:44: restricaoIncluirUpdate de D006_Flag_Venda_Compra_Outros.
            ->obrigatorio('D006_Flag_Venda_Compra_Outros')
            // src/hardness3/configuracoes/D006.php:47: restricaoIncluirUpdate de D006_Flag_Gera_Contas.
            ->obrigatorio('D006_Flag_Gera_Contas')
            // src/hardness3/configuracoes/D006.php:50: restricaoIncluirUpdate de D006_Flag_MMF.
            ->obrigatorio('D006_Flag_MMF')
            // src/hardness3/configuracoes/D006.php:53: restricaoIncluirUpdate de D006_Flag_Atualiza_Custo.
            ->obrigatorio('D006_Flag_Atualiza_Custo')
            // src/hardness3/configuracoes/D006.php:56: restricaoIncluirUpdate de D006_Flag_Estoque.
            ->obrigatorio('D006_Flag_Estoque')
            // src/hardness3/configuracoes/D006.php:59: restricaoIncluirUpdate de D006_Flag_Retorno.
            ->obrigatorio('D006_Flag_Retorno')
            // src/hardness3/configuracoes/D006.php:62: restricaoIncluirUpdate de D006_Flag_Isento_ICMS.
            ->obrigatorio('D006_Flag_Isento_ICMS')
            // src/hardness3/configuracoes/D006.php:65: restricaoIncluirUpdate de D006_Flag_Somar_IPI_Base_ICMS.
            ->obrigatorio('D006_Flag_Somar_IPI_Base_ICMS')
            // src/hardness3/configuracoes/D006.php:68: restricaoIncluirUpdate de D006_Flag_Somar_Despesas_Base_IPI.
            ->obrigatorio('D006_Flag_Somar_Despesas_Base_IPI')
            // D006.php:71 exige a CST, mas a regra de D006.php:74 a substitui e sempre aceita: não é obrigatória.
            // src/hardness3/configuracoes/D006.php:82: restricaoIncluirUpdate de D006_Flag_Isento_IPI.
            ->obrigatorio('D006_Flag_Isento_IPI')
            // src/hardness3/configuracoes/D006.php:85: a restrição de D006_Flag_Deb_Crd_IPI fica de fora, o campo não está no formulário.
            // src/hardness3/configuracoes/D006.php:106: restricaoIncluirUpdate de D006_Flag_Isento_PIS.
            ->obrigatorio('D006_Flag_Isento_PIS')
            // src/hardness3/configuracoes/D006.php:100: restricaoIncluirUpdate de D006_Flag_Isento_COFINS.
            ->obrigatorio('D006_Flag_Isento_COFINS')
            ->definicao();
        foreach (self::CST as $campo => $valores) {
            if (isset($definicao->campos[$campo])) {
                $definicao->campos[$campo]['quando'] = array('campo' => 'D006_D059_Id', 'valores' => $valores);
            }
        }
        // form.php:999-1027: o motivo da desoneração não vale no regime 1 (Simples); o crédito de ICMS
        // isento do Simples não vale no regime 3 (normal).
        $empresa = $contexto->banco?->consultar('SELECT C004_Codigo_Regime_Tributario FROM C004 WHERE C004_Id = ' . $contexto->empresa);
        $regime = (string) ($empresa[0]['C004_Codigo_Regime_Tributario'] ?? '');
        if ($regime === '1') {
            unset($definicao->campos['D006_Motivo_Desoneracao_ICMS']);
        }
        if ($regime === '3') {
            unset($definicao->campos['D006_Flag_Isento_ICMS_Credito']);
        }
        // form.php:1071-1083: a conta aparece para pagar e receber; o centro de custos, só para pagar.
        $definicao->campos['D006_D014_Id']['quando'] = array('campo' => 'D006_Flag_Gera_Contas', 'valores' => array('P', 'R'));
        $definicao->campos['D006_D073_Id']['quando'] = array('campo' => 'D006_Flag_Gera_Contas', 'valores' => array('P'));
        return $definicao;
    }
}
