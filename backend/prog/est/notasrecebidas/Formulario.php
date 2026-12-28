<?php

namespace Fx\Prog\Est\Notasrecebidas;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * O cabeçalho da nota numa ficha só. O legado reparte em Principal, ICMS, IPI, Frete, Serviços e
 * Outros (est004/tab.php:46). Os campos são os que cadastrarNota lê (EST004.php:2043-2111).
 * Os totais que a totalização grava ficam só leitura.
 */
final class Formulario implements Parte
{
    public const TIPOS = array(
        '' => '...', '1' => 'NF-e', '2' => 'ACP', '3' => 'NFC-e', '4' => 'Cupom Fiscal', '5' => 'NF',
        '6' => 'NF/Conta de Energia Elétrica', '7' => 'NFS de Comunicação', '8' => 'NFS de Telecomunicação',
        '10' => 'NFS', '11' => 'NF3e', '9' => 'Outros', '12' => 'NFCom',
    );

    public const FINALIDADES = array(
        '1' => 'Normal', '2' => 'Complementar', '3' => 'Ajuste', '4' => 'Devolução de mercadoria',
    );

    /** form.php:570. O valor gravado não é o código da SEFAZ. */
    public const FRETES = array(
        '0' => '9-Sem frete', '1' => '0-Por conta do emitente', '2' => '1-Por conta do destinatário',
        '3' => '2-Por conta de terceiros', '4' => 'Frete NFS',
    );

    public const RATEIOS = array('1' => 'Preço', '2' => 'Quantidade');

    /** form.php:747-798. */
    public const CLASSES_CONSUMO = array(
        '' => '...', '01' => 'Comercial', '02' => 'Consumo Próprio', '03' => 'Iluminação Pública', '04' => 'Industrial',
        '05' => 'Poder Público', '06' => 'Residencial', '07' => 'Rural', '08' => 'Serviço Público',
    );

    public const LIGACOES = array('' => '...', '1' => 'Monofásico', '2' => 'Bifásico', '3' => 'Trifásico');

    public const TENSOES = array(
        '' => '...', '01' => 'A1 - Alta Tensão (230kV ou mais)', '02' => 'A2 - Alta Tensão (88 a 138kV)', '03' => 'A3 - Alta Tensão (69kV)',
        '04' => 'A3a - Alta Tensão (30kV a 44kV)', '05' => 'A4 - Alta Tensão (2,3kV a 25kV)', '06' => 'AS - Alta Tensão Subterrâneo',
        '07' => 'B1 - Residencial', '08' => 'B1 - Residencial Baixa Renda', '09' => 'B2 - Rural', '10' => 'B2 - Cooperativa de Eletrificação Rural',
        '11' => 'B2 - Serviço Público de Irrigação', '12' => 'B3 - Demais Classes', '13' => 'B4a - Iluminação Pública - rede de distribuição',
        '14' => 'B4b - Iluminação Pública - bulbo de lâmpada',
    );

    public const ASSINANTES = array(
        '' => '...', '1' => 'Comercial/Industrial', '2' => 'Poder Público', '3' => 'Residencial/Pessoa física', '4' => 'Público',
        '5' => 'Semi-Público', '6' => 'Outros',
    );

    private const SIM = array('S' => 'Sim', 'N' => 'Não');

    public function definicao(Contexto $contexto): Definicao
    {
        $cfop = "WHERE IFNULL(D006_Flag_Inativo, 'N') != 'S' AND D006_Flag_Venda_Compra_Outros != 'V' ORDER BY D006_Codigo_CFOP";
        $obrigatoria = $contexto->configuracao('obrigatorioOCNotaFiscalCompra') === 'S' ? 'S' : 'N';
        return Construtor::de('T013', 'T013_Id')
            ->secao('Principal')
            ->busca('T013_D024_Id', 'Fornecedor', 'cad/fornecedores', array('largura' => 8))
            ->escolhaDaBase('T013_D006_Id', 'CFOP', 'D006', 'D006_Id', 'D006_Codigo_CFOP,D006_Descricao', $cfop, true, array('largura' => 4))
            ->escolha('T013_Tipo', 'Tipo', self::TIPOS, array('largura' => 4))
            ->escolha('T013_Flag_Finalidade_NFe', 'Finalidade', self::FINALIDADES, array('value' => '1', 'largura' => 4))
            ->texto('T013_Numero_Nota_Fiscal', 'Número', array('maximo' => 20, 'largura' => 3))
            ->texto('T013_Serie', 'Série', array('maximo' => 10, 'largura' => 2))
            ->data('T013_Data_Emissao', 'Emissão', array('largura' => 3))
            ->data('T013_Data_Entrada', 'Entrada', array('largura' => 3))
            ->texto('T013_Numero_Controle', 'Controle', array('maximo' => 20, 'largura' => 3))
            ->texto('T013_Chave_Acesso_Nfe', 'Chave de acesso', array('maximo' => 44, 'largura' => 6))
            ->busca('T013_D024_Id_Participante', 'Participante', 'cad/fornecedores', array('largura' => 6))
            ->texto('T013_Numero_Nota_Fiscal_Devolucao', 'NF devolução', array('maximo' => 20, 'largura' => 3))
            ->texto('T013_Numero_Ordem_Compra', 'Ordem de compra', array('maximo' => 20, 'largura' => 3))
            ->areaDeTexto('T013_Observacao_1', 'Observação')
            ->secao('ICMS')
            ->valor('T013_Aliquota_ICMS', 'Alíquota ICMS', 2, array('largura' => 3))
            ->escolha('T013_Casas_Decimais_Valor_ICMS', 'Casas do ICMS', array('2' => '2', '3' => '3', '4' => '4', '5' => '5'), array('value' => '2', 'largura' => 3))
            ->secao('IPI')
            ->escolha('T013_Flag_Calcular_ICMS_IPI', 'ICMS sobre IPI', self::SIM, array('value' => 'S', 'largura' => 4))
            ->escolha('T013_Flag_Arredondar_Valor_IPI', 'Arredondar IPI', self::SIM, array('value' => 'S', 'largura' => 4))
            ->secao('Frete')
            ->texto('T013_Numero_Conhecimento', 'Conhecimento', array('maximo' => 30, 'largura' => 3))
            ->escolha('T013_Flag_Frete', 'Frete por conta', self::FRETES, array('value' => '2', 'largura' => 4))
            ->escolha('T013_Flag_Rateio_Frete', 'Rateio do frete', self::RATEIOS, array('value' => '1', 'largura' => 3))
            ->busca('T013_D022_Id', 'Transportadora', 'cad/transportadoras', array('largura' => 6))
            ->texto('T013_Tipo_Transporte', 'Tipo transporte', array('maximo' => 30, 'largura' => 3))
            ->valor('T013_Valor_Frete', 'Valor frete', 2, array('largura' => 3))
            ->escolha('T013_Flag_Calcular_ICMS_Frete', 'ICMS sobre frete', self::SIM, array('value' => 'N', 'largura' => 4))
            ->escolha('T013_Flag_Calcular_IPI_Frete', 'IPI sobre frete', self::SIM, array('value' => 'N', 'largura' => 4))
            ->escolha('T013A_Flag_Destaca_Frete_SPED', 'Destaca frete no SPED', array('' => '...') + self::SIM, array('largura' => 4))
            ->secao('Serviços')
            ->areaDeTexto('T013_Mao_Obra_1', 'Descrição')
            ->areaDeTexto('T013_Mao_Obra_2', 'Descrição 2')
            ->texto('T013_Codigo_Servico', 'Código', array('maximo' => 60, 'largura' => 4))
            ->valor('T013_Valor_Mao_Obra', 'Valor', 2, array('largura' => 3))
            ->valor('T013_Aliquota_ISS', 'Alíquota ISS', 2, array('largura' => 3))
            ->valor('T013_Valor_ISS', 'ISS', 2, array('largura' => 3))
            ->valor('T013_Valor_Credito_IPTU', 'Crédito IPTU', 2, array('largura' => 3))
            ->secao('Outros')
            ->escolhaDaBase('T013_D014_Id', 'Natureza', 'D014', 'D014_Id', 'D014_SubConta', '', true, array('largura' => 4))
            ->escolhaDaBase('T013_D031_Id', 'Portador', 'D031', 'D031_Id', 'D031_Portador', 'ORDER BY D031_Portador', true, array('largura' => 4))
            ->escolhaDaBase('T013_T085_Id', 'Processo', 'T085', 'T085_Id', 'T085_Id', '', true, array('largura' => 3))
            ->texto('T013_Numero_Parcelas', 'Parcelas', array('maximo' => 10, 'largura' => 2))
            ->texto('T013_Numero_Dias', 'Dias', array('maximo' => 10, 'largura' => 2))
            ->texto('T013_Parcelas', 'Descrição das parcelas', array('maximo' => 120, 'largura' => 6))
            ->valor('T013_Valor_Juros', 'Juros', 2, array('largura' => 3))
            ->valor('T013_Valor_Encargos', 'Encargos', 7, array('largura' => 3))
            ->valor('T013_Valor_Dolar', 'Dólar', 4, array('largura' => 3))
            ->escolha('T013_Flag_Validacoes', 'Validações', self::SIM, array('value' => 'S', 'largura' => 3))
            ->escolha('T013_Flag_Calcular', 'Calcular', self::SIM, array('value' => 'S', 'largura' => 3))
            ->escolha('T013_Flag_Obrigatorio_OC', 'OC obrigatória', self::SIM, array('value' => $obrigatoria, 'largura' => 3))
            ->valor('T013_Valor_Desconto', 'Desconto', 2, array('largura' => 3))
            ->valor('T013_Valor_Desconto_Produtos', 'Desconto produtos', 2, array('largura' => 3))
            ->valor('T013_Valor_Despesas_Acessorias', 'Despesas', 2, array('largura' => 3))
            ->escolha('T013_Flag_Calcular_ICMS_Despesas_Acessorias', 'ICMS sobre despesas', self::SIM, array('value' => 'N', 'largura' => 4))
            ->escolha('T013_Flag_Calcular_IPI_Despesas_Acessorias', 'IPI sobre despesas', self::SIM, array('value' => 'N', 'largura' => 4))
            ->valor('T013_Valor_Seguro', 'Seguro', 2, array('largura' => 3))
            ->escolha('T013_Flag_Calcular_ICMS_Seguro', 'ICMS sobre seguro', self::SIM, array('value' => 'N', 'largura' => 4))
            ->escolha('T013_Flag_Calcular_IPI_Seguro', 'IPI sobre seguro', self::SIM, array('value' => 'N', 'largura' => 4))
            ->texto('T013_Codigo_CFOP', 'Código CFOP', array('maximo' => 10, 'largura' => 3))
            ->escolha('T013_Classe_Consumo', 'Classe de consumo', self::CLASSES_CONSUMO, array('largura' => 3))
            ->escolha('T013_Tipo_Ligacao', 'Tipo de ligação', self::LIGACOES, array('largura' => 3))
            ->escolha('T013_Grupo_Tensao', 'Grupo de tensão', self::TENSOES, array('largura' => 3))
            ->escolha('T013_Tipo_Assinante', 'Tipo assinante', self::ASSINANTES, array('largura' => 3))
            ->secao('Totais', true)
            ->valor('T013_Valor_Total_Produtos', 'Produtos')
            ->valor('T013_Valor_Total', 'Total')
            ->valor('T013_Valor_Total_Base_ICMS', 'Base ICMS')
            ->valor('T013_Valor_Total_Base_ICMS_Diferido', 'Base ICMS diferido')
            ->valor('T013_Valor_Total_ICMS', 'ICMS')
            ->valor('T013_Valor_Total_Base_ICMS_Substituicao', 'Base ICMS ST')
            ->valor('T013_Valor_ICMS_Substituicao', 'ICMS ST')
            ->valor('T013_Valor_ICMS_Diferenca_Aliquotas', 'ICMS diferença')
            ->valor('T013_Valor_Total_FCP_ST', 'FCP ST')
            ->valor('T013_Valor_Total_IPI', 'IPI')
            ->valor('T013_Valor_Total_Base_IPI', 'Base IPI')
            ->obrigatorio('T013_D024_Id', 'T013_Tipo', 'T013_Numero_Nota_Fiscal', 'T013_Data_Emissao', 'T013_Data_Entrada')
            ->definicao();
    }
}
