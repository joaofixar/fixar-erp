<?php

namespace Fx\Prog\Imp\Po;

use Fx\Dominio\Comex\Compra;
use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Imp\Di\Formulario as DaDi;

/**
 * O cabeçalho da PO (imp005FormDi, src/hardness3/prog/imp/imp005/form.php:13-283). O início da demurrage está
 * comentado lá (form.php:167) e volta porque a spec pede (história 20). A Quotation (imp004FormDi, imp004/form.php:16-300)
 * tem os mesmos campos, menos o número, a demurrage e o Ship to.
 */
class Formulario implements Parte
{
    protected const COMPRA = Compra::Po;

    public function definicao(Contexto $contexto): Definicao
    {
        $n = static::COMPRA->traduzir(...);
        $ufs = 'ORDER BY D018_UF, D018_Estado';
        $daPo = static::COMPRA === Compra::Po;
        $formulario = Construtor::de($n('T295'), $n('T295_Id'))->secao($daPo ? 'Purchase Order' : 'Quotation');
        if ($daPo) {
            $formulario->texto('T295_Ordem_Compra', 'Purchase Order', array('maximo' => 30, 'largura' => 3));
        }
        $formulario
            ->busca($n('T295_D024_Id'), 'Fornecedor', 'imp/fornecedoresdadi', array('largura' => 6))
            // Todos, e não só os ativos (form.php:64): sem o dele na lista, regravar a PO antiga perderia o comprador.
            ->escolhaDaBase($n('T295_C007_Id'), 'Comprador', 'C007', 'C007_Id', 'C007_Primeiro_Nome', '', true, array('value' => (string) $contexto->usuario, 'largura' => 3))
            ->escolhaDaBase($n('T295_D006_Id'), 'CFOP', 'D006', 'D006_Id', 'D006_Codigo_CFOP,D006_Descricao', "WHERE IFNULL(D006_Flag_Inativo, '') != 'S' AND D006_Flag_Estado = 'I' ORDER BY D006_Codigo_CFOP", true, array('largura' => 6))
            ->escolhaDaBase($n('T295_D119_Id'), 'Despachante', 'D119', 'D119_Id', 'D119_Nome', 'ORDER BY D119_Nome', true, array('largura' => 3))
            ->escolhaDaBase($n('T295_D118_Id'), 'Porto', 'D118', 'D118_Id', 'D118_Nome', 'ORDER BY D118_Nome', true, array('largura' => 3))
            ->grupo('Datas')
            ->data($n('T295_Data_Emissao'), 'Emissão', array('value' => date('d/m/Y')))
            ->data($n('T295_Data_Embarque'), 'Embarque')
            ->data($n('T295_Data_Previsao'), 'Previsão de chegada')
            ->data($n('T295_Data_Licenca_Importacao'), 'Licença (LI)');
        if ($daPo) {
            $formulario->data('T295_Data_Inicio_Demurrage', 'Início demurrage');
        }
        $formulario
            ->grupo('Valores')
            ->escolhaDaBase($n('T295_D044_Id'), 'Moeda', 'D044', 'D044_Id', 'D044_Moeda,D044_Simbolo', '', true, array('largura' => 3))
            ->valor($n('T295_Cotacao_ME'), 'Cotação ME', 4)
            ->valor($n('T295_Cotacao_CC'), 'Cotação contrato de câmbio', 4)
            ->valor($n('T295_Peso_Bruto'), 'Peso bruto KG', 4)
            ->valor($n('T295_Peso_Liquido'), 'Peso líquido KG', 4)
            ->secao('Termos')
            ->texto($n('T295_Shipping_Term'), 'Shipping terms', array('maximo' => 50))
            ->texto($n('T295_Shipping_Condition'), 'Shipping conditions', array('maximo' => 50))
            ->texto($n('T295_Payment_Term'), 'Payment terms', array('maximo' => 50))
            ->valor($n('T295_Transfer_Fe'), 'Transfer fee', 4)
            // Vazio no documento novo: entra o texto da empresa (Regras::depoisDeIncluir).
            ->areaDeTexto($n('T295_Important_Remark'), 'Important remarks');
        if ($daPo) {
            $formulario->areaDeTexto('T295_Ship_To', 'Ship to');
        }
        $formulario
            ->secao('Dados aduaneiros')
            ->texto($n('T295_Local_Desembaraco'), 'Local desembaraço', array('maximo' => 60))
            ->data($n('T295_Data_Desembaraco'), 'Data desembaraço')
            ->escolhaDaBase($n('T295_UF_Desembaraco'), 'UF desembaraço', 'D018', 'D018_UF', 'D018_UF', $ufs, true, array('largura' => 2))
            ->texto($n('T295_Orgao_Desembaraco'), 'Órgão desembaraço', array('maximo' => 100, 'largura' => 3))
            ->texto($n('T295_Codigo_Exportador'), 'Código exportador', array('maximo' => 60))
            ->texto($n('T295_Codigo_Fabricante'), 'Código do fabricante estrangeiro', array('maximo' => 60))
            ->escolha($n('T295_Flag_Transporte_DI'), 'Forma de transporte', array('' => '...') + DaDi::TRANSPORTES)
            ->escolha($n('T295_Flag_Tipo_Intermedio_DI'), 'Forma de importação', DaDi::INTERMEDIOS)
            ->cnpj($n('T295_CNPJ_Importador'), 'CNPJ importador')
            ->escolhaDaBase($n('T295_UF_Importador'), 'UF importador', 'D018', 'D018_UF', 'D018_UF', $ufs, true, array('largura' => 2))
            ->texto($n('T295_Numero_Drawback_Importacao'), 'Drawback', array('maximo' => 50))
            ->texto($n('T295_Codigo_Moeda'), 'Código ME', array('maximo' => 3, 'largura' => 2))
            ->texto($n('T295_Codigo_Incoterms'), 'Incoterms', array('maximo' => 4, 'largura' => 2))
            ->escolha($n('T295_Condicao_Mercadoria'), 'Condição da mercadoria', DaDi::CONDICOES)
            ->escolha($n('T295_Enquadramento_Material_Usado'), 'Enquadramento material', DaDi::ENQUADRAMENTOS)
            ->texto($n('T295_Operacao_Enquadramento_Material_Usado'), 'Operação enquadramento', array('maximo' => 30))
            ->existe($n('T295_C007_Id'), 'C007_Id');
        // form.php:43-46: só a alçada 4 troca o comprador.
        return ($contexto->alcada === 4 ? $formulario : $formulario->somenteLeitura($n('T295_C007_Id')))->definicao();
    }
}
