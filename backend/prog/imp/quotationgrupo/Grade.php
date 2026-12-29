<?php

namespace Fx\Prog\Imp\Quotationgrupo;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Cotacoes\Grade as DasCotacoes;
use Fx\Prog\Imp\Quotation\Calculo;

/** O custo é o do último Calcular de cada Quotation; a que não foi calculada, ou mudou depois, não disputa o menor. */
final class Grade implements Parte
{
    private const MENOR = '(SELECT MIN(B.T294_Valor_Custo_Final_Unitario) FROM T294 AS B JOIN T293 AS C ON C.T293_Id = B.T294_T293_Id'
        . ' WHERE C.T293_Grupo = T293.T293_Grupo AND C.T293_C004_Id = T293.T293_C004_Id AND B.T294_Codigo_Produto = T294.T294_Codigo_Produto AND B.T294_Valor_Custo_Final_Unitario > 0 AND C.T293_Id NOT IN ';

    public function definicao(Contexto $contexto): Definicao
    {
        $pendentes = Calculo::pendentes($contexto);
        $velhas = '(' . implode(', ', $pendentes ?: array(0)) . ')';
        return Construtor::de('T294')
            ->juntar('JOIN T293 ON T293_Id = T294_T293_Id')
            ->juntar('LEFT JOIN D024 ON D024_Id = T293_D024_Id')
            ->juntar('LEFT JOIN D044 ON D044_Id = T293_D044_Id')
            ->juntar('LEFT JOIN D009 ON D009_Id = T294_D009_Id')
            ->juntar('LEFT JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('LEFT JOIN D001 ON D001_Id = D049_D001_Id')
            ->onde('T293_C004_Id = ' . $contexto->empresa)
            ->ordenar('T294_Codigo_Produto, T293_Id, T294_Id')
            ->coluna('T294_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T294_Codigo_Produto', 'Código', array('estreita' => true))
            ->coluna('D001_Descricao_Produto', 'Descrição', array('titulo' => true))
            ->coluna('T293_Id', 'Quotation', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Fornecedor')
            ->coluna('T293_Nome_Status', 'Status', array('estreita' => true))
            ->coluna('T294_Quantidade', 'Quantidade', DasCotacoes::valor(3))
            ->coluna('D044_Simbolo', 'Moeda', array('estreita' => true))
            ->coluna('T294_Valor_Custo_Unitario', 'Unitário ME', DasCotacoes::valor(7))
            ->coluna('T294_Valor_Custo_Unitario*T293_Cotacao_ME as Unitario_Real', 'Unitário R$', DasCotacoes::valor(4))
            ->coluna('T294_Valor_Custo_Final_Unitario', 'Custo unit R$', DasCotacoes::valor(4))
            ->coluna('IF(T294_Valor_Custo_Final_Unitario > 0 AND T293_Id NOT IN ' . $velhas . ' AND T294_Valor_Custo_Final_Unitario = ' . self::MENOR . $velhas . "), 'Menor', '') as Menor", 'Menor custo', array('estreita' => true))
            ->coluna(($pendentes === null ? "'Não conferido'" : 'IF(T293_Id IN ' . $velhas . ", 'Pendente', '')") . ' as Calculo', 'Cálculo', array('estreita' => true))
            ->coluna('T294_Valor_Total_Custo_Final', 'Custo total R$', DasCotacoes::valor())
            ->filtro('T294_Codigo_Produto', 'Código', rapida: true)
            ->filtro('T294_Descricao_Produto, D001_Descricao_Produto', 'Descrição', rapida: true)
            ->filtro('D024_Nome_Empresa', 'Fornecedor')
            ->definicao();
    }
}
