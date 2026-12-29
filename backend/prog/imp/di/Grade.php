<?php

namespace Fx\Prog\Imp\Di;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Cotacoes\Grade as DasCotacoes;

/**
 * As D.I. da empresa (imp003GridDi, src/hardness3/prog/imp/imp003/grid.php:17-215) e os produtos de todas elas
 * (imp003GridProdutoDI, grid.php:272-420).
 * Os totais dos itens e as notas saem de subconsulta: a D.I. com duas notas somava em dobro. O download do XML é do
 * ticket 09. As cores da linha viram as colunas Divergência e NF-e.
 */
final class Grade implements Parte
{
    private const DIVERGENCIA = "(SELECT IF(COUNT(*) > 0, 'S', 'N') FROM T055 WHERE T055_T075_Id = T075_Id AND T055_Flag_Produto_Divergencia = 'S')";

    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T075')
            ->juntar('LEFT JOIN D024 ON D024_Id = T075_D024_Id')
            ->juntar('LEFT JOIN D119 ON D119_Id = T075_D119_Id')
            ->juntar('LEFT JOIN D118 AS destino ON destino.D118_Id = T075_D118_Id')
            ->juntar('LEFT JOIN D118 AS origem ON origem.D118_Id = T075_D118_Id_Origem')
            ->juntar('LEFT JOIN C007 ON C007_Id = T075_C007_Id')
            ->onde('T075_C004_Id = ' . $contexto->empresa)
            // O legado não fixa a ordem. A mais nova primeiro.
            ->ordenar('T075_Id DESC')
            ->coluna('T075_Id', 'Id', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T075_Numero_DI', 'Número DI', array('titulo' => true, 'estreita' => true))
            ->coluna('T075_Data_Emissao_DI', 'Data DI', array('estreita' => true))
            ->coluna('T075_Ordem_Compra', 'Purchase Order', array('estreita' => true))
            ->coluna('T075_D024_Id', 'Cód.', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Fornecedor')
            ->coluna('D119_Nome', 'Despachante')
            ->coluna('origem.D118_Nome as PortoOrigem', 'Porto origem')
            ->coluna('destino.D118_Nome as PortoDestino', 'Porto destino')
            ->coluna('T075_Data_Inicio_Demurrage', 'Início demurrage', array('estreita' => true))
            ->coluna('T075_Data_Embarque', 'Data embarque', array('estreita' => true))
            ->coluna('T075_Data_Licenca_Importacao', 'Data LI', array('estreita' => true))
            ->coluna('T075_Data_Previsao', 'Previsão chegada', array('estreita' => true))
            ->coluna('T075_Data_Estoque', 'Data estoque', array('estreita' => true))
            ->coluna(Regras::NOTA . ' as Nota', 'NF-e', array('estreita' => true))
            ->coluna("(SELECT MAX(T007_Data_Emissao) FROM T007 WHERE T007_T075_Id = T075_Id AND IFNULL(T007_Flag_Cancelada, '') != 'S') as DataNota", 'Data NF-e', array('estreita' => true))
            ->coluna(self::saldo('>') . ' as Pago', 'Saldo pago', DasCotacoes::valor())
            ->coluna(self::saldo('=') . ' as Pagar', 'Saldo pagar', DasCotacoes::valor())
            ->coluna('T075_Valor_VMLE*T075_Cotacao_ME as Produtos_Real', 'Produtos R$', DasCotacoes::total())
            ->coluna('(SELECT SUM(T055_Valor_Total_Preco_Nota_Fiscal) FROM T055 WHERE T055_T075_Id = T075_Id) as ValorNota', 'Valor NFe R$', DasCotacoes::total())
            ->coluna('(SELECT SUM(T055_Valor_Total_Custo_Final) FROM T055 WHERE T055_T075_Id = T075_Id) as Custo', 'Custo R$', DasCotacoes::total())
            ->coluna('C007_Primeiro_Nome', 'Usuário')
            // grid_func-callback.php:85-94: os itens marcados sobre o total do cadastro.
            ->coluna("CONCAT((SELECT COUNT(*) FROM T161 WHERE T161_T075_Id = T075_Id AND T161_Flag_Ok = 'S'), '/', (SELECT COUNT(*) FROM D122)) as Checklist", 'Checklist', array('estreita' => true))
            ->coluna(self::DIVERGENCIA . ' as Divergencia', 'Divergência', array('estreita' => true))
            ->coluna('T075_Codigo_URF_Entrada', 'URF entrada', array('estreita' => true))
            ->coluna('T075_Codigo_URF_Despacho', 'URF despacho', array('estreita' => true))
            ->coluna('T075_Codigo_Incoterms', 'Incoterms', array('estreita' => true))
            ->coluna('T075_Condicao_Mercadoria', 'Mercadoria', array('estreita' => true))
            ->coluna('T075_Enquadramento_Material_Usado', 'Enquadramento do material usado')
            ->coluna('T075_Operacao_Enquadramento_Material_Usado', 'Operação enquadramento')
            ->coluna('T075_Orgao_Desembaraco', 'Órgão desembaraço')
            ->filtro('D024_Nome_Empresa', 'Fornecedor')
            ->filtro('T075_Numero_DI', 'Número DI')
            ->filtro('T075_Ordem_Compra', 'Purchase Order')
            ->filtro('destino.D118_Nome', 'Porto destino')
            ->filtro('T075_Data_Emissao_DI', 'Data DI', 'data')
            ->filtro('T075_Data_Inicio_Demurrage', 'Início demurrage', 'data')
            ->filtro('T075_Orgao_Desembaraco', 'Órgão desembaraço')
            ->filtroEscolha(self::DIVERGENCIA, 'Divergência', array('S' => 'Sim', 'N' => 'Não'), 'Todos')
            ->definicao();
    }

    public static function produtos(Contexto $contexto): Definicao
    {
        return Construtor::de('T055')
            ->juntar('JOIN T075 ON T075_Id = T055_T075_Id')
            ->juntar('LEFT JOIN D024 ON D024_Id = T075_D024_Id')
            ->juntar('LEFT JOIN D118 ON D118_Id = T075_D118_Id')
            ->juntar('LEFT JOIN D005 ON D005_Id = T055_D005_Id')
            ->onde('T075_C004_Id = ' . $contexto->empresa)
            ->ordenar('T075_Id DESC, T055_Id')
            // A linha abre a D.I. do item.
            ->coluna('T075_Id', 'Id D.I.', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T075_Data_Emissao_DI', 'Data DI', array('estreita' => true))
            ->coluna('T075_Numero_DI', 'Número DI', array('estreita' => true))
            ->coluna(Regras::NOTA . ' as Nota', 'NF-e', array('estreita' => true))
            ->coluna('T075_D024_Id', 'Cód.', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Fornecedor')
            ->coluna('T055_Codigo_Produto', 'Código', array('estreita' => true))
            ->coluna('T055_Descricao_Produto', 'Produto', array('titulo' => true))
            ->coluna('D005_Classificacao_Fiscal', 'NCM', array('estreita' => true))
            ->coluna('T055_Peso_Kg_Liquido_Unitario', 'Peso Kg unit', DasCotacoes::valor(6))
            ->coluna('T055_Quantidade', 'Quantidade', DasCotacoes::valor(3))
            ->coluna('T055_Valor_Custo_Unitario', 'Unitário ME', DasCotacoes::valor(7))
            ->coluna('T055_Valor_Total_Custo', 'Total ME', DasCotacoes::total())
            ->coluna('T055_Valor_Preco_Unitario_Nota_Fiscal', 'NFe unit R$', DasCotacoes::valor())
            ->coluna('T055_Valor_Custo_Final_Unitario', 'Custo unit R$', DasCotacoes::valor())
            // A história 38 pede os impostos da última importação; na lista do Hardness estão comentados (grid.php:307-314).
            ->coluna('T055_Aliquota_Imposto_Importacao', '%II', DasCotacoes::valor())
            ->coluna('T055_Aliquota_IPI', '%IPI', DasCotacoes::valor())
            ->coluna('T055_Aliquota_PIS', '%PIS', DasCotacoes::valor())
            ->coluna('T055_Aliquota_COFINS', '%COFINS', DasCotacoes::valor())
            ->coluna('T055_Aliquota_ICMS', '%ICMS', DasCotacoes::valor())
            ->coluna('T055_Peso_Kg_Liquido_Total', 'Peso Kg total', DasCotacoes::total(6))
            ->filtro('D024_Nome_Empresa', 'Fornecedor')
            ->filtro('T075_Numero_DI', 'Número DI')
            ->filtro('D118_Nome', 'Porto destino')
            ->filtro('T075_Data_Emissao_DI', 'Data DI', 'data')
            ->filtro('T055_Codigo_Produto', 'Código', rapida: true)
            ->filtro('T055_Descricao_Produto', 'Descrição', rapida: true)
            ->filtro('D005_Classificacao_Fiscal', 'NCM')
            ->filtroObrigatorio()
            ->definicao();
    }

    /** grid.php:38-39: os títulos da D.I., com ou sem data de pagamento. */
    private static function saldo(string $pagos): string
    {
        return "(SELECT SUM(T015_Valor_Duplicata) FROM T015 WHERE T015_T075_Id = T075_Id AND IFNULL(T015_Data_Pagamento, '0000-00-00') " . $pagos . " '0000-00-00'"
            . " AND IFNULL(T015_T015_Id_Agrupado, 0) <= 0 AND IFNULL(T015_Flag_Cancelada, '') != 'S')";
    }
}
