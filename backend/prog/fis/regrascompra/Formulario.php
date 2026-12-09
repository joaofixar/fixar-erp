<?php

namespace Fx\Prog\Fis\Regrascompra;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Fis\Regrasvenda\Formulario as VendaFormulario;

/**
 * A ficha da regra de compra (fis001form02Compras). O legado chama a FIS001::verificaCampoEstados também aqui,
 * mas ela lê D137_Estados_Especificos, que esta ficha não tem, e sempre aceita: a conferência das UFs não veio.
 */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D145', 'D145_Id')
            ->escolhaDaBase('D145_D006_Id', 'CFOP', 'D006', 'D006_Id', 'D006_Codigo_CFOP,D006_Descricao', 'WHERE D006_Flag_Inativo="N" AND D006_Flag_Entrada_Saida="E" order by D006_Codigo_CFOP', true)
            ->texto('D145_Empresas_Destinatario', 'Código Fornecedor', array('length' => array(30, 40)))
            ->texto('D145_Empresas_Destinatario_Ignorar', 'Código Fornecedor não usar', array('length' => array(30, 40)))
            ->texto('D145_Origem_Mercadoria', 'Origem Mercadoria(separar por vírgula)', array('length' => array(30, 40)))
            ->escolha('D145_C004_Codigo_Regime_Tributario', 'Regime Tributário', array('' => '', 1 => '1 - Simples Nacional', 2 => '2 - Simples Nacional é excesso de sublimite de receita bruta', 3 => '3 - Regime Normal'))
            ->escolha('D145_D024_Flag_Contribuinte', 'Tipo Contribuinte', array('' => '', 9 => 'Não contribuinte', 1 => 'Consumidor Final', 2 => 'Revenda', 3 => 'Produtor rural', 4 => 'Simples', 5 => 'Industria', 8 => 'Industria Triangular'))
            ->escolha('D145_Produzido_Adquirido', 'Tipo Produto', array('' => '', 'P' => 'PRODUZIDO/IMPORTADO', 'A' => 'AQUISIÇÃO NACIONAL'))
            ->texto('D145_Estados_Especificos', 'UF Específicos Destinatário(separar por vírgula)', array('length' => array(100, 100)))
            ->escolha('D145_Dentro_Fora_Estado', 'Dentro/Fora Estado', array('' => '', 'D' => 'DENTRO', 'F' => 'FORA'))
            ->escolha('D145_UF_Tem_ST', 'UF tem ST?', array('' => '', 'S' => 'SIM', 'N' => 'NÃO'))
            ->escolhaDaBase('D145_D005_Id', 'NCM', 'D005', 'D005_Id', 'D005_Classificacao_Fiscal,D005_Flag_Aplicacao,D005_Observacao', 'order by D005_Classificacao_Fiscal', true)
            ->escolha('D145_NCM_Tem_ST', 'NCM tem ST?', array('' => '', 'S' => 'SIM', 'N' => 'NÃO'))
            ->escolha('D145_Pessoa_Fisica_Juridica', 'Pessoa', array('' => '', 'PF' => 'FÍSICA', 'PJ' => 'JURÍDICA', 'PI' => 'INTERNACIONAL'))
            ->campo('D145_Flag_Cabecalho_Item', 'hidden', 'Tipo Regra', array('value' => 'I'))
            ->escolha('D145_Flag_Inativar', 'Inativar', array('N' => 'NÃO', 'S' => 'SIM'), array('value' => 'N'))
            ->escolha('D145_Flag_Preferencial_Sobre_D024_D006_Id', 'Preferencial sobre CFOP Cliente', array('N' => 'NÃO', 'S' => 'SIM'), array('value' => 'N'))
            ->areaDeTexto('D145_NCM', 'NCM(separar por vírgula)', array('length' => array(2, 35)))
            ->texto('D145_Codigo_Regime_Tributario', 'Regime Tributário(separar por vírgula)', array('length' => array(30, 40)))
            ->escolha('D145_Flag_Destino_Produto', 'Destino Produto', VendaFormulario::DESTINOS)
            ->texto('D145_D060_Ids', 'Ids Setor Produto (separar por vírgula)', array('length' => array(100, 100)))
            ->texto('D145_D003_Ids', 'Ids Grupo Produto (separar por vírgula)', array('length' => array(100, 100)))
            ->definicao();
    }
}
