<?php

namespace Fx\Prog\Imp\Di;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * O cabeçalho da D.I. O Hardness tem um formulário por modelo de cálculo (imp003FormDi e imp003FormDINovo,
 * src/hardness3/prog/imp/imp003/form.php:13 e 256) e outro para as configurações (form.php:2342); aqui é uma ficha
 * só, com o que é do modelo 1 em grupo próprio. A moeda e a observação da nota, escondidas lá, ficam de fora.
 */
final class Formulario implements Parte
{
    private const MODELOS = array('1' => '1 - Valores do cabeçalho', '2' => '2 - Despesas lançadas');
    private const SIM_NAO = array('S' => 'Sim', 'N' => 'Não');

    // Os mesmos na PO (imp/po).
    public const TRANSPORTES = array(
        '1' => 'Marítima', '2' => 'Fluvial', '3' => 'Lacustre', '4' => 'Aérea', '5' => 'Postal', '6' => 'Ferroviária', '7' => 'Rodoviária',
        '8' => 'Conduto / Rede Transmissão', '9' => 'Meios Próprios', '10' => 'Entrada / Saída ficta', '11' => 'Courier', '12' => 'Handcarry',
    );
    public const INTERMEDIOS = array('' => '...', '1' => 'Importação por conta própria', '2' => 'Importação por conta e ordem', '3' => 'Importação por encomenda');
    public const CONDICOES = array('' => '...', 'NOVO' => 'Novo', 'USADO' => 'Usado');
    public const ENQUADRAMENTOS = array('' => '...', 'ADMISSÃO TEMPORÁRIA' => 'Admissão temporária', 'NACIONALIZAÇÃO' => 'Nacionalização');

    public function definicao(Contexto $contexto): Definicao
    {
        $ufs = 'ORDER BY D018_UF, D018_Estado';
        $formulario = Construtor::de('T075', 'T075_Id')
            ->secao('Processo')
            ->texto('T075_Numero_DI', 'Número DI', array('maximo' => 30, 'largura' => 3))
            ->texto('T075_Ordem_Compra', 'Purchase Order', array('maximo' => 30, 'largura' => 3))
            ->busca('T075_D024_Id', 'Fornecedor', 'imp/fornecedoresdadi', array('largura' => 6))
            ->escolhaDaBase('T075_D006_Id', 'CFOP', 'D006', 'D006_Id', 'D006_Codigo_CFOP,D006_Descricao', "WHERE IFNULL(D006_Flag_Inativo, '') != 'S' AND D006_Flag_Estado = 'I' ORDER BY D006_Codigo_CFOP", true, array('largura' => 6))
            ->escolhaDaBase('T075_C007_Id', 'Usuário', 'C007', 'C007_Id', 'C007_Primeiro_Nome', '', true, array('value' => (string) $contexto->usuario, 'largura' => 3))
            ->escolhaDaBase('T075_D119_Id', 'Despachante', 'D119', 'D119_Id', 'D119_Nome', 'ORDER BY D119_Nome', true, array('largura' => 3))
            ->escolhaDaBase('T075_D118_Id_Origem', 'Porto origem', 'D118', 'D118_Id', 'D118_Nome', 'ORDER BY D118_Nome', true, array('largura' => 3))
            ->escolhaDaBase('T075_D118_Id', 'Porto destino', 'D118', 'D118_Id', 'D118_Nome', 'ORDER BY D118_Nome', true, array('largura' => 3))
            ->grupo('Datas')
            ->data('T075_Data_Emissao_DI', 'Emissão')
            ->data('T075_Data_Embarque', 'Embarque (ETD)')
            ->data('T075_Data_Licenca_Importacao', 'Licença (LI)')
            ->data('T075_ETA_Data', 'Chegada (ETA)')
            ->tempo('T075_ETA_Hora', 'Hora ETA')
            ->data('T075_Data_Previsao', 'Previsão de chegada')
            ->data('T075_Data_Inicio_Demurrage', 'Início demurrage')
            ->grupo('Valores')
            ->valor('T075_Cotacao_ME', 'Cotação ME', 4)
            ->valor('T075_Cotacao_CC', 'Cotação contrato de câmbio', 4)
            ->valor('T075_Valor_VMLE', 'VMLE ME', 4)
            ->valor('T075_Valor_VMLD', 'VMLD ME', 4)
            ->valor('T075_Valor_Imposto_Importacao', 'II R$', 4)
            ->valor('T075_Valor_IPI', 'IPI R$', 4)
            ->valor('T075_Valor_PIS', 'PIS R$', 4)
            ->valor('T075_Valor_COFINS', 'COFINS R$', 4)
            ->valor('T075_Valor_ICMS', 'ICMS R$', 4)
            ->valor('T075_Peso_Bruto', 'Peso bruto KG', 4)
            ->valor('T075_Peso_Liquido', 'Peso líquido KG', 4)
            ->secao('Dados aduaneiros')
            ->texto('T075_Local_Desembaraco', 'Local desembaraço', array('maximo' => 60))
            ->data('T075_Data_Desembaraco', 'Data desembaraço')
            ->escolhaDaBase('T075_UF_Desembaraco', 'UF desembaraço', 'D018', 'D018_UF', 'D018_UF', $ufs, true, array('largura' => 2))
            ->texto('T075_Orgao_Desembaraco', 'Órgão desembaraço', array('maximo' => 100, 'largura' => 3))
            ->texto('T075_Codigo_Exportador', 'Código exportador', array('maximo' => 60))
            ->texto('T075_Codigo_Fabricante', 'Código do fabricante estrangeiro', array('maximo' => 60))
            ->escolha('T075_Flag_Transporte_DI', 'Forma de transporte', array('' => '...') + self::TRANSPORTES)
            ->escolha('T075_Flag_Tipo_Intermedio_DI', 'Forma de importação', self::INTERMEDIOS)
            ->cnpj('T075_CNPJ_Importador', 'CNPJ importador')
            ->escolhaDaBase('T075_UF_Importador', 'UF importador', 'D018', 'D018_UF', 'D018_UF', $ufs, true, array('largura' => 2))
            ->texto('T075_Numero_Drawback_Importacao', 'Drawback', array('maximo' => 50))
            ->texto('T075_Codigo_URF_Entrada', 'URF entrada', array('maximo' => 7, 'largura' => 2))
            ->texto('T075_Codigo_URF_Despacho', 'URF despacho', array('maximo' => 7, 'largura' => 2))
            ->texto('T075_Codigo_Moeda', 'Código ME', array('maximo' => 3, 'largura' => 2))
            ->texto('T075_Codigo_Incoterms', 'Incoterms', array('maximo' => 4, 'largura' => 2))
            ->escolha('T075_Condicao_Mercadoria', 'Condição da mercadoria', self::CONDICOES)
            ->escolha('T075_Enquadramento_Material_Usado', 'Enquadramento material', self::ENQUADRAMENTOS)
            ->texto('T075_Operacao_Enquadramento_Material_Usado', 'Operação enquadramento', array('maximo' => 30))
            ->areaDeTexto('T075_Siscoserv_RAS', 'Siscoserv RAS')
            ->areaDeTexto('T075_Siscoserv_RP', 'Siscoserv RP')
            ->secao('Cálculo')
            // form.php:470: a D.I. nova sai com o modelo da empresa.
            ->escolha('T075_Modelo_Calculos', 'Modelo', self::MODELOS, array('value' => $contexto->configuracao('modeloCalculosDI') === '2' ? '2' : '1'))
            ->escolha('T075_Calculo_THC', 'Cálculo THC', array('1' => 'Rateio pelo custo', '2' => 'Rateio pelo peso'), array('value' => '1'));
        // Os que entram no custo por padrão (configuracoes/T075.php:6-9).
        foreach (array('PIS' => 'S', 'COFINS' => 'S', 'Seguro' => 'S', 'AFRMM' => 'S', 'ICMS_Pagar' => 'N', 'IPI' => 'N') as $nome => $padrao) {
            $formulario->escolha('T075_Somar_' . $nome . '_Custo', 'Somar ' . str_replace(array('_Pagar', 'Seguro'), array(' a pagar', 'seguro'), $nome) . ' no custo', self::SIM_NAO, array('value' => $padrao, 'largura' => 3));
        }
        return $formulario
            ->grupo('Só no modelo 1')
            ->valor('T075_Valor_SISCOMEX', 'SISCOMEX R$', 4)
            ->valor('T075_Valor_Frete_Incluso', 'Frete incluso R$', 4)
            ->valor('T075_Valor_Frete', 'Frete ME', 4)
            ->valor('T075_Valor_Seguro', 'Seguro ME', 4)
            ->valor('T075_Valor_Despesa', 'Despesas', 4)
            ->valor('T075_Valor_THC', 'THC R$', 4)
            ->valor('T075_Valor_AFRMM', 'AFRMM R$', 4)
            ->valor('T075_Valor_Outros_Acrescimos', 'Outros acréscimos ME', 4)
            ->valor('T075_Aliquota_ICMS', '% ICMS')
            ->valor('T075_Aliquota_ICMS_Presumido', '% ICMS presumido')
            ->valor('T075_Percentual_Reducao_ICMS', '% Redução ICMS')
            ->valor('T075_Percentual_Reducao_ICMS_Presumido', '% Redução ICMS presumido')
            ->valor('T075_Aliquota_ICMS_PIS_COFINS', '% ICMS PIS/COFINS')
            ->valor('T075_Aliquota_ICMS_Credito_Presumido', '% ICMS crédito presumido')
            // configuracoes/T075.php:2.
            ->obrigatorio('T075_C007_Id')
            ->existe('T075_C007_Id', 'C007_Id')
            ->definicao();
    }
}
