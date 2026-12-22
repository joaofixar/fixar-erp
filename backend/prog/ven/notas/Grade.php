<?php

namespace Fx\Prog\Ven\Notas;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * As notas fiscais da T007 (ven003GridPrincipal, src/hardness3/prog/ven/ven003/grid.php:17-470).
 *
 * Ficam de fora até as ações migrarem (.scratch/vendas-notas): as colunas de ação (Minuta, Etiqueta,
 * Danfe, DANFE simplificado, ACP, CC-e, Cancelar, Damdfe, XML), a marcação (Impresso, MDF-e), a
 * edição na célula (vendedor, comissão, representante) e a cor da linha cancelada. As colunas que o
 * legado esconde (colunaExibir false) também ficam fora.
 */
final class Grade implements Parte
{
    /** validaTipo (grid_func-callback.php:106-122); vazio é NF. */
    private const TIPOS = array('1' => 'NF', '2' => 'ROM', '3' => 'ACP', '4' => 'CF', '5' => 'D1', '6' => 'NF-e', '7' => 'NFS-e', '8' => 'NFC-e');

    /** O filtro Tipo (grid.php:249-255). */
    private const TIPOS_DO_FILTRO = array('6' => 'NF-e', '8' => 'NFC-e', '4' => 'CF', '3' => 'ACP');

    /** O filtro CFOP Tipo (grid.php:597-605 do ven003, o mesmo do filtro da lista). */
    private const TIPOS_DE_CFOP = array('V' => 'Venda', 'C' => 'Compra', 'T' => 'Transferencia', 'O' => 'Outros', 'DV' => 'Devolução Vendas', 'DC' => 'Devolução Compras', 'TR' => 'Transporte');

    public function definicao(Contexto $contexto): Definicao
    {
        $grade = Construtor::de('T007')
            // As junções do legado (grid.php:157-177), sem as do MDF-e (T284/T276), que só servem às colunas escondidas.
            ->juntar('left join T005 on T005_Id=T007_T005_Id')
            ->juntar('left join D013 as Pedido on Pedido.D013_Id=T005_D013_Id')
            ->juntar('left join D024 on D024_Id=T007_D024_Id')
            ->juntar('left join D018 as UFCliente on UFCliente.D018_Id=D024_D018_Id')
            ->juntar('left join D006 on D006_Id=T007_D006_Id')
            ->juntar('left join C007 as Vendedor on Vendedor.C007_Id=T007_C007_Id_Vendedor_Interno')
            ->juntar('left join C007 as Externo on Externo.C007_Id=T007_C007_Id_Vendedor_Externo')
            ->juntar('left join D021 on D021_Id=T007_D021_Id')
            ->juntar('left join D022 on D022_Id=T007_D022_Id')
            ->juntar('left join D018 as UFFaturamento on UFFaturamento.D018_Id=D022_D018_Id')
            ->juntar('left join D148 on D148_Id=T007_D148_Id_Entrega')
            ->juntar('left join D018 as UFClienteEntrega on UFClienteEntrega.D018_Id=D148_D018_Id')
            ->juntar('left join T007A on T007_Id = T007A_T007_Id')
            // grid.php:177: a empresa da sessão.
            ->onde('T007_C004_Id = ' . $contexto->empresa)
            // A grade do legado não fixa a ordem. A nota mais nova primeiro.
            ->ordenar('T007_Id DESC')
            ->coluna('T007_Id', 'Id', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('if(T007_Flag_ACP!="3",LPAD(T007_Numero_Nota_Fiscal,7,"0"),T007_Numero_Nota_Fiscal) as fx_numero', 'NF-e', array('estreita' => true, 'titulo' => true))
            ->coluna(self::tipo(), 'Tipo', array('estreita' => true))
            ->coluna('T007_Serie', 'Série', array('estreita' => true))
            ->coluna('T007_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('T005_Id', 'Pedido', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T007_D024_Id', 'Código', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Razão Social')
            ->coluna('D024_Nome_Fantasia', 'Nome Fantasia')
            ->coluna('D024_Cnpj', 'CNPJ', array('estreita' => true))
            ->coluna('D024_Cpf', 'CPF', array('estreita' => true))
            ->coluna("concat(CONVERT(substr(Pedido.D013_Nome_Contato,1,10) USING utf8),' ',ifnull(Pedido.D013_DDD_Telefone_1,''),'-',ifnull(Pedido.D013_Telefone_1,'')) as Contato", 'Contato')
            ->coluna('UFCliente.D018_UF as fx_uf', 'UF', array('estreita' => true))
            ->coluna('UFClienteEntrega.D018_UF as fx_uf_entrega', 'UF Entrega', array('estreita' => true))
            ->coluna('D006_Codigo_CFOP', 'CFOP', array('estreita' => true))
            ->coluna('T007_Valor_Total_Produtos', 'Produtos', self::total())
            ->coluna('T007_Valor_Total', 'Total', self::total());
        $quatro = $contexto->alcada === 4;
        if ($quatro) {
            // colunaExibirNivel 4 (grid.php:55).
            $grade->coluna('T007_Prazos(T007_Id) as fx_prazo', 'Prazo');
        }
        $grade
            // validaCampoEmail mostra o envio do XML; aqui, a data.
            ->coluna('T007_Data_Envio_XML', 'Mail', array('estreita' => true))
            ->coluna('Vendedor.C007_Primeiro_Nome as fx_vendedor', 'Vendedor')
            ->coluna('T007_Percentual_Comissao', '%Comissão', self::valor())
            ->coluna('T007_Valor_Total_Comissao', 'Comissão', self::total())
            ->coluna('D021_Nome_Empresa', 'Representante')
            ->coluna('T007_Percentual_Comissao_Representante', '%Comissão Rep.', self::valor())
            ->coluna('T007_Valor_Comissao_Representante', 'Comissão Rep. R$', self::total())
            ->coluna('D022_Nome_Empresa', 'Transportadora');
        if ($quatro) {
            $grade
                ->coluna('T007_Valor_Total_ICMS', 'ICM', self::total())
                ->coluna('T007_Valor_ICMS_Substituicao_Retencao', 'ST', self::total())
                ->coluna('T007_Valor_Total_IPI', 'IPI', self::total())
                ->coluna('T007_Valor_Total_PIS', 'PIS', self::total())
                ->coluna('T007_Valor_Total_COFINS', 'COFINS', self::total())
                ->coluna('T007A_Valor_Total_PIS_Retido', 'PIS Ret.', self::total())
                ->coluna('T007A_Valor_Total_COFINS_Retido', 'COFINS Ret.', self::total());
        }
        $grade
            ->coluna('T007_Numero_Protocolo_Nfe', 'Protocolo NFe')
            ->coluna('T007_Numero_Protocolo_Cancelamento_Nfe', 'Prot. Cancel')
            ->coluna('T007_Chave_Acesso_Nfe', 'Chave Acesso')
            ->coluna('UFFaturamento.D018_UF as fx_uf_faturamento', 'UF Faturamento', array('estreita' => true))
            ->coluna('T007_Cliente_Endereco', 'Rua')
            ->coluna('T007_Cliente_Endereco_Numero', 'Número', array('estreita' => true))
            ->coluna('T007_Cliente_Bairro', 'Bairro')
            ->coluna('T007_Cliente_CEP', 'CEP', array('estreita' => true))
            // A reforma tributária (grid.php:130-139): o total para todos, o detalhe com a alçada 4.
            ->coluna('T007A_Valor_Total_Reforma', 'Total RT', self::total());
        if ($quatro) {
            $grade
                ->coluna('T007A_Valor_Total_CBS', 'CBS', self::total())
                ->coluna('T007A_Valor_Total_Diferimento_CBS', 'Dif. CBS', self::total())
                ->coluna('T007A_Valor_Total_IBS_UF', 'IBS UF', self::total())
                ->coluna('T007A_Valor_Total_Diferimento_IBS_UF', 'Dif. IBS UF', self::total())
                ->coluna('T007A_Valor_Total_IBS_Municipal', 'IBS Mun.', self::total())
                ->coluna('T007A_Valor_Total_Diferimento_IBS_Municipal', 'Dif. IBS Mun.', self::total())
                ->coluna('T007A_Valor_Total_IBS', 'IBS', self::total())
                ->coluna('T007A_Valor_Total_Base_CBS_IBS', 'Base CBS/IBS', self::total());
        }

        // O gridFiltro (grid.php:209-268).
        $grade
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia', 'Cliente')
            ->filtro('Pedido.D013_Nome_Contato', 'Contato')
            ->filtro('T007_Numero_Nota_Fiscal', 'Número', 'numero')
            ->filtro('T007_Data_Emissao', 'Emissão', 'data')
            ->filtro('UFCliente.D018_UF', 'UF')
            ->filtro('D006_Codigo_CFOP, D006_Descricao', 'CFOP')
            ->filtro('D024_Cnpj', 'CNPJ')
            ->filtroEscolha('D006_Flag_Entrada_Saida', 'Origem', array('E' => 'Entrada', 'S' => 'Saída'), 'Todas')
            ->filtro('Vendedor.C007_Primeiro_Nome', 'Vendedor')
            ->filtro('D021_Nome_Empresa', 'Representante')
            ->filtro('T007_Valor_Total', 'Valor', 'numero')
            ->filtroEscolha('T007_Flag_Cancelada', 'Cancelada', array('S' => 'Sim', 'N' => 'Não'), 'Todas')
            ->filtro('T007_Numero_Protocolo_Nfe', 'Protocolo')
            ->filtroEscolha('T007_Flag_ACP', 'Tipo', self::TIPOS_DO_FILTRO, 'Todos')
            ->filtroEscolha('D006_Flag_Venda_Compra_Outros', 'CFOP Tipo', self::TIPOS_DE_CFOP, 'Todos')
            ->filtro('T005_Ordem_Compra', 'OC. Cliente')
            ->filtro('D022_Nome_Empresa', 'Transportadora');
        // grid.php:18: o filtro só é obrigatório com a C031 obrigatorioFiltroTelaTransicao.
        if ($contexto->configuracao('obrigatorioFiltroTelaTransicao') === 'S') {
            $grade->filtroObrigatorio();
        }
        return $grade->definicao();
    }

    /** O tipo do documento, com "CC-e" quando a nota tem carta de correção (validaTipo, grid_func-callback.php:108-110). */
    private static function tipo(): string
    {
        $casos = '';
        foreach (self::TIPOS as $codigo => $rotulo) {
            $casos .= " WHEN '" . $codigo . "' THEN '" . $rotulo . "'";
        }
        return "CONCAT(CASE IFNULL(NULLIF(T007_Flag_ACP, ''), '1')" . $casos . " ELSE '' END,"
            . " IF(EXISTS(SELECT 1 FROM T199 WHERE T199_T007_Id = T007_Id), ' CC-e', '')) as fx_tipo";
    }

    private static function valor(): array
    {
        return array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => '2');
    }

    /** A coluna que o rodapé soma (os $totais do legado, grid.php:271-290). */
    private static function total(): array
    {
        return self::valor() + array('colunaTotal' => true);
    }
}
