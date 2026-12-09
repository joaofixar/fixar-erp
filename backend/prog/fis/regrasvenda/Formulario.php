<?php

namespace Fx\Prog\Fis\Regrasvenda;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    /** CAD002::retornaDestinoProdutos (CAD002.php:12359-12392); a lista usa os mesmos rótulos. */
    public const DESTINOS = array('' => '', 1 => '1 - INDUSTRIALIZAÇÃO', 2 => '2 - REVENDA', 3 => '3 - CONSUMO', 4 => '4 - ESPECIAL', 5 => '5 - BONIFICAÇÃO', 6 => '6 - TROCA', 7 => '7 - DEMONSTRAÇÃO', 8 => '8 - CONSIGNAÇÃO', 9 => '9 - VENDA FUTURA', 10 => '10 - VENDA CONTA E ORDEM', 11 => '11 - VENDA PRÓ-EMPREGO', 12 => '12 - REMESSA PARA CONSERTO', 13 => '13 - REMESSA PARA INDUSTRIALIZAÇÃO', 14 => '14 - OUTRAS SAÍDAS', 15 => '15 - AMOSTRA', 16 => '16 - DOAÇÃO', 17 => '17 - VENDA DE ATIVO IMOBILIZADO', 18 => '18 - TRANSFERÊNCIA ENTRE EMPRESAS', 19 => '19 - REMESSA TRIANGULAR', 20 => '20 - REMESSA VENDA FUTURA', 21 => '21 - PRÓ-EMPREGO CONSUMO', 22 => '22 - PRÓ-EMPREGO SEM DESTAQUE', 23 => '23 - CONTA E CORDEM (TRANSFORMAÇÃO)', 24 => '24 - SUCATA', 25 => '25 - DRAWBACK', 26 => '26 - REIDI', 27 => '27 - MATERIAL PUBLICITARIO');

    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D137', 'D137_Id')
            ->escolhaDaBase('D137_D006_Id', 'CFOP', 'D006', 'D006_Id', 'D006_Codigo_CFOP,D006_Descricao', 'WHERE D006_Flag_Inativo!="S" and D006_Flag_Entrada_Saida="S" order by D006_Codigo_CFOP', true)
            ->texto('D137_Empresas', 'IDs Empresas Emitentes (separar por vírgula) (10)', array('length' => array(30, 40)))
            ->texto('D137_Empresas_Destinatario', 'Códigos Destinatários (Cliente)(separar por vírgula) (10)', array('length' => array(30, 500)))
            ->escolhaDaBase('D137_C004_Id', 'Empresa Emitente', 'C004', 'C004_Id', 'C004_Nome_Abreviado', 'order by C004_Id', true)
            ->texto('D137_Origem_Mercadoria', 'Origens Produtos (separar por vírgula)', array('length' => array(30, 40)))
            ->escolha('D137_C004_Codigo_Regime_Tributario', 'CRT Emitente', array('' => '', 1 => '1 - Simples Nacional', 2 => '2 - Simples Nacional é excesso de sublimite de receita bruta', 3 => '3 - Regime Normal'))
            ->escolha('D137_D024_Flag_Contribuinte', 'Tipo Destinatário (Cliente)', array('' => '', 9 => '0 - Não contribuinte', 1 => '1 - Consumidor Final', 2 => '2 - Revenda', 3 => '3 - Produtor rural', 4 => '4 - Simples', 5 => '5 - Industria', 8 => '8 - Industria Triangular'))
            ->escolha('D137_Produzido_Adquirido', 'Tipo Produto', array('' => '', 'PD' => 'PRODUZIDO', 'CP' => 'COMPRADO', 'MT' => 'MONTADO', 'MD' => 'MODIFICADO'))
            ->texto('D137_Estados_Especificos', 'UFs Específicas (separar por vírgula)', array('length' => array(100, 100)))
            ->escolha('D137_Dentro_Fora_Estado', 'Dentro/Fora UF', array('' => '', 'D' => 'DENTRO', 'F' => 'FORA'))
            ->escolha('D137_Flag_Valida_Regra_Endereco_Entrega', 'Valida pelo End Entrega.', array('' => '', 'S' => 'SIM'))
            ->escolha('D137_UF_Tem_ST', 'UF tem ST?', array('' => '', 'S' => 'SIM', 'N' => 'NÃO'))
            ->escolhaDaBase('D137_D005_Id', 'NCM', 'D005', 'D005_Id', 'D005_Classificacao_Fiscal,D005_Observacao', '', true)
            ->escolha('D137_NCM_Tem_ST', 'NCM tem ST?', array('' => '', 'S' => 'SIM', 'N' => 'NÃO'))
            ->escolha('D137_Flag_UF_Convenio_NCM_ST', 'Usar NCM - UF ST Venda?', array('' => '', 'S' => 'SIM', 'N' => 'NÃO'))
            ->escolha('D137_Pessoa_Fisica_Juridica', 'Pessoa Destinatário (Cliente)', array('' => '', 'PF' => 'FÍSICA', 'PJ' => 'JURÍDICA', 'PI' => 'INTERNACIONAL'))
            ->campo('D137_Flag_Cabecalho_Item', 'hidden', 'Tipo Regra', array('value' => 'I'))
            ->escolha('D137_Flag_Inativar', 'Inativar esta Regra?', array('N' => 'NÃO', 'S' => 'SIM'), array('value' => 'N'))
            ->valor('D137_Peso_Minimo', 'Peso Unitário Líquido Mínimo Kg Produto', 3, array('length' => array(5, 5)))
            ->valor('D137_Peso_Maximo', 'Peso Unitário Líquido Máximo Kg Produto', 3, array('length' => array(5, 5)))
            ->areaDeTexto('D137_NCM', 'NCMs (separar por vírgula)', array('length' => array(2, 35)))
            ->escolha('D137_Flag_Destino_Produto', 'Destino Produto', self::DESTINOS)
            ->escolha('D137_D024_Codigo_Regime_Tributario', 'CRT Destinatário (Cliente)', array('' => '', 1 => '1 - Simples Nacional', 2 => '2 - Simples Nacional é excesso de sublimite de receita bruta', 3 => '3 - Regime Normal'))
            ->escolha('D137_ST_Retido', 'ST Retido', array('' => '', 'N' => 'NÃO', 'S' => 'SIM'))
            ->escolha('D137_Flag_Tipo_IPI', 'Tipo (IPI)', array('' => '', 1 => 'PRODUZIDO', 2 => 'ADQUIRIDO'))
            ->texto('D137_D060_Ids', 'Ids Setor Produto (separar por vírgula)', array('length' => array(100, 100)))
            ->texto('D137_D003_Ids', 'Ids Grupo Produto (separar por vírgula)', array('length' => array(100, 100)))
            // src/hardness3/configuracoes/D137.php:2: restricaoIncluirUpdate de D137_D006_Id.
            ->obrigatorio('D137_D006_Id')
            ->existe('D137_D006_Id', 'D006_Id')
            ->definicao();
    }
}
