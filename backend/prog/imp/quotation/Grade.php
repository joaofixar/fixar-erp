<?php

namespace Fx\Prog\Imp\Quotation;

use Fx\Dominio\Comex\Compra;
use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Cotacoes\Grade as DasCotacoes;
use Fx\Prog\Imp\Di\Formulario as DaDi;
use Fx\Prog\Imp\Po\Grade as DaPo;

/**
 * As Quotations da empresa (imp004GridDi, src/hardness3/prog/imp/imp004/grid.php:17-264) e os produtos de todas elas
 * (grid.php:268-415). As cores da linha viram a coluna Status. Valor NFe e Custo são os do último Calcular; a coluna
 * Cálculo diz se ficaram velhos.
 */
final class Grade implements Parte
{
    private const STATUS = array('0' => 'Pendente', '1' => 'Análise', '2' => 'Negado', '3' => 'Aprovado', '4' => 'Saldo parcial', '5' => 'Finalizado');
    private const POS = "(SELECT GROUP_CONCAT(DISTINCT IF(IFNULL(T295_Ordem_Compra, '') != '', T295_Ordem_Compra, T295_Id) SEPARATOR ' ') FROM T294 JOIN T296 ON T296_T294_Id = T294_Id JOIN T295 ON T295_Id = T296_T295_Id WHERE T294_T293_Id = T293_Id)";

    public function definicao(Contexto $contexto): Definicao
    {
        return self::com($contexto, Calculo::pendentes($contexto), '');
    }

    /** @param list<int>|null $pendentes as Quotations com o cálculo velho */
    private static function com(Contexto $contexto, ?array $pendentes, mixed $calculo): Definicao
    {
        $velha = 'T293_Id IN (' . implode(', ', $pendentes ?: array(0)) . ')';
        $transporte = 'CASE T293_Flag_Transporte_DI';
        foreach (DaDi::TRANSPORTES as $codigo => $nome) {
            $transporte .= " WHEN '" . $codigo . "' THEN '" . $nome . "'";
        }
        return Construtor::de('T293')
            ->juntar('LEFT JOIN D024 ON D024_Id = T293_D024_Id')
            ->juntar('LEFT JOIN D030 ON D030_Id = D024_D030_Id')
            ->juntar('LEFT JOIN D044 ON D044_Id = T293_D044_Id')
            ->juntar('LEFT JOIN C007 ON C007_Id = T293_C007_Id')
            ->onde('T293_C004_Id = ' . $contexto->empresa)
            ->onde(match ($calculo) {
                'pendente' => $velha,
                'em dia' => 'NOT ' . $velha,
                default => '',
            })
            ->ordenar('T293_Id DESC')
            ->coluna('T293_Id', 'Quotation', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T293_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('T293_Data_Previsao', 'Previsão chegada', array('estreita' => true))
            ->coluna('T293_Nome_Status', 'Status', array('estreita' => true))
            ->coluna('T293_D024_Id', 'Cód.', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Fornecedor', array('titulo' => true))
            ->coluna('D030_Nome_Pais', 'País')
            ->coluna($transporte . " ELSE '-' END as Transporte", 'Forma transporte')
            ->coluna(Compra::Quotation->traduzir(DaPo::SALDO) . ' as Saldo', 'Saldo', DasCotacoes::valor())
            ->coluna('D044_Simbolo', 'Moeda', array('estreita' => true))
            ->coluna('T293_Valor_VMLE', 'Produtos ME', DasCotacoes::valor())
            ->coluna('T293_Valor_VMLE*T293_Cotacao_ME as Produtos_Real', 'Produtos R$', DasCotacoes::total())
            ->coluna(Compra::Quotation->traduzir(DaPo::NOTA) . ' as ValorNota', 'Valor NFe R$', DasCotacoes::total())
            ->coluna(Compra::Quotation->traduzir(DaPo::CUSTO) . ' as Custo', 'Custo R$', DasCotacoes::total())
            ->coluna(($pendentes === null ? "'Não conferido'" : 'IF(' . $velha . ", 'Pendente', '')") . ' as Calculo', 'Cálculo', array('estreita' => true))
            ->coluna("(SELECT T299_Valor * IF(T299_Cotacao_ME > 0, T299_Cotacao_ME, 1) FROM T299 JOIN D191 ON D191_Id = T299_D191_Id WHERE T299_T293_Id = T293_Id AND D191_Descricao_Despesa = 'FRETE INTERNACIONAL' LIMIT 1) as Frete", 'Frete R$', DasCotacoes::total())
            ->coluna('(SELECT SUM(T294_Peso_Kg_Liquido_Total) FROM T294 WHERE T294_T293_Id = T293_Id) as Peso', 'Peso total', DasCotacoes::total())
            ->coluna('C007_Primeiro_Nome', 'Comprador')
            ->coluna(self::POS . ' as Pos', 'PO')
            ->coluna('T293_Grupo', 'Grupo', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T293_Condicao_Mercadoria', 'Mercadoria', array('estreita' => true))
            ->coluna('T293_Enquadramento_Material_Usado', 'Enquadramento do material usado')
            ->coluna('T293_Operacao_Enquadramento_Material_Usado', 'Operação enquadramento')
            ->filtro('T293_Id', 'Quotation', 'numero', rapida: true)
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia', 'Fornecedor', rapida: true, coluna: 'D024_Nome_Empresa')
            ->filtro('T293_Data_Emissao', 'Emissão', 'data')
            ->filtro('C007_Primeiro_Nome', 'Comprador')
            ->filtro(self::POS, 'PO')
            ->filtro('T293_Grupo', 'Grupo', 'numero')
            ->filtroEscolha('T293_Flag_Status', 'Status', self::STATUS, 'Todos', 'T293_Nome_Status')
            ->parametro('Calculo', 'Cálculo', opcoes: array('pendente' => 'Pendente', 'em dia' => 'Em dia'), todos: 'Todos')
            ->conforme(static fn (array $valores): Definicao => self::com($contexto, $pendentes, $valores['Calculo'] ?? ''))
            ->definicao();
    }

    public static function produtos(Contexto $contexto): Definicao
    {
        return Construtor::de('T294')
            ->juntar('JOIN T293 ON T293_Id = T294_T293_Id')
            ->juntar('LEFT JOIN D024 ON D024_Id = T293_D024_Id')
            ->juntar('LEFT JOIN D044 ON D044_Id = T293_D044_Id')
            ->juntar('LEFT JOIN D118 ON D118_Id = T293_D118_Id')
            ->juntar('LEFT JOIN D009 ON D009_Id = T294_D009_Id')
            ->juntar('LEFT JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('LEFT JOIN D001 ON D001_Id = D049_D001_Id')
            ->juntar('LEFT JOIN D005 ON D005_Id = T294_D005_Id')
            ->onde('T293_C004_Id = ' . $contexto->empresa)
            ->ordenar('T293_Id DESC, T294_Id')
            // A linha abre a Quotation do item.
            ->coluna('T293_Id', 'Quotation', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T293_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('T293_Nome_Status', 'Status', array('estreita' => true))
            ->coluna('T293_D024_Id', 'Cód.', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Fornecedor')
            ->coluna('T294_Codigo_Produto', 'Código', array('estreita' => true))
            ->coluna('D001_Descricao_Produto', 'Descrição', array('titulo' => true))
            ->coluna('T294_Descricao_Produto', 'Descrição inglês')
            ->coluna('D005_Classificacao_Fiscal', 'NCM', array('estreita' => true))
            ->coluna('T294_Peso_Kg_Liquido_Unitario', 'Peso Kg unit', DasCotacoes::valor(6))
            ->coluna('T294_Quantidade', 'Quantidade', DasCotacoes::valor(3))
            ->coluna('T294_Quantidade_Saldo', 'Saldo', DasCotacoes::valor(3))
            ->coluna('D044_Simbolo', 'Moeda', array('estreita' => true))
            ->coluna('T294_Valor_Custo_Unitario', 'Unitário ME', DasCotacoes::valor(7))
            ->coluna('T294_Valor_Total_Custo', 'Total ME', DasCotacoes::total())
            ->coluna('T294_Valor_Preco_Unitario_Nota_Fiscal', 'NFe unit R$', DasCotacoes::valor())
            ->coluna('T294_Valor_Custo_Final_Unitario', 'Custo unit R$', DasCotacoes::valor())
            ->coluna('T294_Peso_Kg_Liquido_Total', 'Peso Kg total', DasCotacoes::total(6))
            ->filtro('D024_Nome_Empresa', 'Fornecedor')
            ->filtro('T293_Id', 'Quotation', 'numero')
            ->filtro('D118_Nome', 'Porto')
            ->filtro('T293_Data_Emissao', 'Emissão', 'data')
            ->filtro('T294_Codigo_Produto', 'Código', rapida: true)
            ->filtro('T294_Descricao_Produto, D001_Descricao_Produto', 'Descrição', rapida: true)
            ->filtro('D005_Classificacao_Fiscal', 'NCM')
            ->filtroObrigatorio()
            ->definicao();
    }
}
