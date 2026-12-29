<?php

namespace Fx\Prog\Imp\Quotationoc;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Cotacoes\Grade as DasCotacoes;

/**
 * Só a OC de compra (tipo 1) da empresa que ainda tem o que receber: a rotina do banco já tira a cancelada e a encerrada.
 * O Hardness não filtrava a empresa e trazia a cancelada, só pintada de vermelho.
 */
final class Grade implements Parte
{
    /** O que falta receber por nota, menos o que já foi para uma Quotation, PO ou D.I. */
    public const DISPONIVEL = '(IFNULL(T225_Quantidade_Pendente_3(T225_Id), 0) - IFNULL(T225_Quantidade_Dividido, 0))';

    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T225')
            ->juntar('JOIN T224 ON T224_Id = T225_T224_Id')
            ->juntar('LEFT JOIN D009 ON D009_Id = T225_D009_Id')
            ->juntar('LEFT JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('LEFT JOIN D082 ON D082_Id = D049_D082_Id')
            ->onde('T224_C004_Id = ' . $contexto->empresa)
            ->onde('T224_Flag_Tipo = 1')
            ->onde("IFNULL(T225_Flag_Cancelada, 'N') != 'S'")
            ->onde(self::DISPONIVEL . ' > 0')
            ->ordenar('T224_Id DESC, T225_Id')
            ->coluna('T225_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T224_Id', 'O.C.', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T224_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('T225_Codigo_Produto', 'Código', array('estreita' => true))
            ->coluna('T225_Descricao_Produto', 'Descrição', array('titulo' => true))
            ->coluna('D082_Marca', 'Marca')
            ->coluna(self::DISPONIVEL . ' as Disponivel', 'Disponível', DasCotacoes::valor(3))
            ->coluna('T225_Quantidade_Dividir', 'Qtde a trazer', DasCotacoes::valor(2) + array('colunaEditar' => true))
            ->coluna('T225_Valor_Preco_Unitario', 'Preço unitário', DasCotacoes::valor(5))
            ->filtro('T224_Id', 'O.C.', 'numero', rapida: true)
            ->filtro('T225_Codigo_Produto', 'Código', rapida: true)
            ->filtro('T225_Descricao_Produto', 'Descrição', rapida: true)
            ->definicao();
    }
}
