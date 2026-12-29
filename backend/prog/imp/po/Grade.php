<?php

namespace Fx\Prog\Imp\Po;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Cotacoes\Grade as DasCotacoes;
use Fx\Prog\Imp\Di\Formulario as DaDi;

/**
 * As POs da empresa (imp005GridDi, src/hardness3/prog/imp/imp005/grid.php:17-284) e os produtos de todas elas
 * (imp005GridProdutoDI, grid.php:290-437).
 * Os totais dos itens saem de subconsulta: a PO com item em duas D.I. somava em dobro. As cores da linha viram as
 * colunas Status e Divergência. Valor NFe e Custo são os do último Calcular; a coluna Cálculo diz se ficaram velhos.
 */
final class Grade implements Parte
{
    public const DIVERGENCIA = "(SELECT IF(COUNT(*) > 0, 'S', 'N') FROM T296 WHERE T296_T295_Id = T295_Id AND T296_Flag_Produto_Divergencia = 'S')";
    /** O que ainda pode virar D.I. (T295_Status_Pedido.sql, status 4). */
    public const SALDO = "(SELECT SUM(T296_Quantidade_Saldo) FROM T296 WHERE T296_T295_Id = T295_Id AND T296_Flag_Finalizar_Compra != 'S')";

    public const NOTA = '(SELECT SUM(T296_Valor_Total_Preco_Nota_Fiscal) FROM T296 WHERE T296_T295_Id = T295_Id)';
    public const CUSTO = '(SELECT SUM(T296_Valor_Total_Custo_Final) FROM T296 WHERE T296_T295_Id = T295_Id)';

    private const STATUS = array('0' => 'Pendente', '1' => 'Análise', '2' => 'Negado', '3' => 'Aprovado', '4' => 'Saldo parcial', '5' => 'Finalizado', '6' => 'Cancelado');
    private const DIS = "(SELECT GROUP_CONCAT(DISTINCT IF(IFNULL(T075_Numero_DI, '') != '', T075_Numero_DI, T075_Id) SEPARATOR ' ') FROM T296 JOIN T055 ON T055_T296_Id = T296_Id JOIN T075 ON T075_Id = T055_T075_Id WHERE T296_T295_Id = T295_Id)";

    public function definicao(Contexto $contexto): Definicao
    {
        return self::com($contexto, Calculo::pendentes($contexto), '');
    }

    /** @param list<int>|null $pendentes as POs com o cálculo velho */
    private static function com(Contexto $contexto, ?array $pendentes, mixed $calculo): Definicao
    {
        $velha = 'T295_Id IN (' . implode(', ', $pendentes ?: array(0)) . ')';
        $transporte = 'CASE T295_Flag_Transporte_DI';
        foreach (DaDi::TRANSPORTES as $codigo => $nome) {
            $transporte .= " WHEN '" . $codigo . "' THEN '" . $nome . "'";
        }
        return Construtor::de('T295')
            ->juntar('LEFT JOIN D024 ON D024_Id = T295_D024_Id')
            ->juntar('LEFT JOIN D030 ON D030_Id = D024_D030_Id')
            ->juntar('LEFT JOIN D119 ON D119_Id = T295_D119_Id')
            ->juntar('LEFT JOIN D118 ON D118_Id = T295_D118_Id')
            ->juntar('LEFT JOIN C007 AS comprador ON comprador.C007_Id = T295_C007_Id')
            ->juntar('LEFT JOIN C007 AS analista ON analista.C007_Id = T295_Liberou_Alcada_C007_Id')
            ->juntar('LEFT JOIN C007 AS conferiu ON conferiu.C007_Id = T295_C007_Id_Conferiu')
            ->onde('T295_C004_Id = ' . $contexto->empresa)
            ->onde(match ($calculo) {
                'pendente' => $velha,
                'em dia' => 'NOT ' . $velha,
                default => '',
            })
            // O legado não fixa a ordem. A mais nova primeiro.
            ->ordenar('T295_Id DESC')
            ->coluna('T295_Id', 'Id', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T295_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('T295_Ordem_Compra', 'Purchase Order', array('titulo' => true, 'estreita' => true))
            ->coluna('T295_Nome_Status', 'Status', array('estreita' => true))
            ->coluna('T295_D024_Id', 'Cód.', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Fornecedor')
            ->coluna('D030_Nome_Pais', 'País')
            ->coluna($transporte . " ELSE '-' END as Transporte", 'Forma transporte')
            ->coluna('D119_Nome', 'Despachante')
            ->coluna('D118_Nome', 'Porto')
            ->coluna('T295_Data_Embarque', 'Data embarque', array('estreita' => true))
            ->coluna('T295_Data_Previsao', 'Previsão chegada', array('estreita' => true))
            ->coluna('T295_Data_Licenca_Importacao', 'Data LI', array('estreita' => true))
            ->coluna('T295_Data_Inicio_Demurrage', 'Início demurrage', array('estreita' => true))
            ->coluna('(SELECT SUM(T296_Quantidade) FROM T296 WHERE T296_T295_Id = T295_Id) as Quantidade', 'Total itens', DasCotacoes::valor())
            ->coluna(self::SALDO . ' as Saldo', 'Saldo', DasCotacoes::valor())
            ->coluna('T295_Valor_VMLE', 'Produtos ME', DasCotacoes::valor())
            ->coluna('T295_Valor_VMLE*T295_Cotacao_ME as Produtos_Real', 'Produtos R$', DasCotacoes::total())
            ->coluna(self::NOTA . ' as ValorNota', 'Valor NFe R$', DasCotacoes::total())
            ->coluna(self::CUSTO . ' as Custo', 'Custo R$', DasCotacoes::total())
            ->coluna(($pendentes === null ? "'Não conferido'" : 'IF(' . $velha . ", 'Pendente', '')") . ' as Calculo', 'Cálculo', array('estreita' => true))
            ->coluna("(SELECT T300_Valor * IF(T300_Cotacao_ME > 0, T300_Cotacao_ME, 1) FROM T300 JOIN D191 ON D191_Id = T300_D191_Id WHERE T300_T295_Id = T295_Id AND D191_Descricao_Despesa = 'FRETE INTERNACIONAL' LIMIT 1) as Frete", 'Frete R$', DasCotacoes::total())
            ->coluna('(SELECT SUM(T296_Peso_Kg_Liquido_Total) FROM T296 WHERE T296_T295_Id = T295_Id) as Peso', 'Peso total', DasCotacoes::total())
            ->coluna('comprador.C007_Primeiro_Nome as Comprador', 'Comprador')
            ->coluna('analista.C007_Primeiro_Nome as Analista', 'Analista')
            ->coluna('T295_Liberou_Alcada_Data', 'Data análise', array('estreita' => true))
            ->coluna('conferiu.C007_Primeiro_Nome as Conferencia', 'Conferência')
            ->coluna(self::DIS . ' as Dis', 'D.I.')
            ->coluna(self::DIVERGENCIA . ' as Divergencia', 'Divergência', array('estreita' => true))
            ->coluna('T295_Condicao_Mercadoria', 'Mercadoria', array('estreita' => true))
            ->coluna('T295_Enquadramento_Material_Usado', 'Enquadramento do material usado')
            ->coluna('T295_Operacao_Enquadramento_Material_Usado', 'Operação enquadramento')
            ->filtro('T295_Id', 'Id', 'numero')
            ->filtro('T295_Ordem_Compra', 'Purchase Order', rapida: true)
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia', 'Fornecedor', rapida: true, coluna: 'D024_Nome_Empresa')
            ->filtro('T295_Data_Emissao', 'Emissão', 'data')
            ->filtro('comprador.C007_Primeiro_Nome', 'Comprador')
            ->filtro(self::DIS, 'D.I.')
            ->filtroEscolha('T295_Flag_Status', 'Status', self::STATUS, 'Todos', 'T295_Nome_Status')
            ->parametro('Calculo', 'Cálculo', opcoes: array('pendente' => 'Pendente', 'em dia' => 'Em dia'), todos: 'Todos')
            ->filtroEscolha(self::DIVERGENCIA, 'Divergência', array('S' => 'Sim', 'N' => 'Não'), 'Todos')
            ->conforme(static fn (array $valores): Definicao => self::com($contexto, $pendentes, $valores['Calculo'] ?? ''))
            ->definicao();
    }

    public static function produtos(Contexto $contexto): Definicao
    {
        return Construtor::de('T296')
            ->juntar('JOIN T295 ON T295_Id = T296_T295_Id')
            ->juntar('LEFT JOIN D024 ON D024_Id = T295_D024_Id')
            ->juntar('LEFT JOIN D118 ON D118_Id = T295_D118_Id')
            ->juntar('LEFT JOIN D009 ON D009_Id = T296_D009_Id')
            ->juntar('LEFT JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('LEFT JOIN D001 ON D001_Id = D049_D001_Id')
            ->juntar('LEFT JOIN D005 ON D005_Id = T296_D005_Id')
            ->onde('T295_C004_Id = ' . $contexto->empresa)
            ->ordenar('T295_Id DESC, T296_Id')
            // A linha abre a PO do item.
            ->coluna('T295_Id', 'Id PO', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T295_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('T295_Ordem_Compra', 'Purchase Order', array('estreita' => true))
            ->coluna('T295_Nome_Status', 'Status', array('estreita' => true))
            ->coluna('T295_D024_Id', 'Cód.', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Fornecedor')
            ->coluna('T296_Codigo_Produto', 'Código', array('estreita' => true))
            ->coluna('D001_Descricao_Produto', 'Descrição', array('titulo' => true))
            ->coluna('T296_Descricao_Produto', 'Descrição inglês')
            ->coluna('D005_Classificacao_Fiscal', 'NCM', array('estreita' => true))
            ->coluna('T296_Peso_Kg_Liquido_Unitario', 'Peso Kg unit', DasCotacoes::valor(6))
            ->coluna('T296_Quantidade', 'Quantidade', DasCotacoes::valor(3))
            ->coluna('T296_Quantidade_Saldo', 'Saldo', DasCotacoes::valor(3))
            ->coluna('T296_Valor_Custo_Unitario', 'Unitário ME', DasCotacoes::valor(7))
            ->coluna('T296_Valor_Total_Custo', 'Total ME', DasCotacoes::total())
            ->coluna('T296_Valor_Preco_Unitario_Nota_Fiscal', 'NFe unit R$', DasCotacoes::valor())
            ->coluna('T296_Valor_Custo_Final_Unitario', 'Custo unit R$', DasCotacoes::valor())
            ->coluna('T296_Peso_Kg_Liquido_Total', 'Peso Kg total', DasCotacoes::total(6))
            ->filtro('D024_Nome_Empresa', 'Fornecedor')
            ->filtro('T295_Ordem_Compra', 'Purchase Order')
            ->filtro('D118_Nome', 'Porto')
            ->filtro('T295_Data_Emissao', 'Emissão', 'data')
            ->filtro('T296_Codigo_Produto', 'Código', rapida: true)
            ->filtro('T296_Descricao_Produto, D001_Descricao_Produto', 'Descrição', rapida: true)
            ->filtro('D005_Classificacao_Fiscal', 'NCM')
            ->filtroObrigatorio()
            ->definicao();
    }
}
