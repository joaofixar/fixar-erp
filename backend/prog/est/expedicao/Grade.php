<?php

namespace Fx\Prog\Est\Expedicao;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * As listas da expedição: os pedidos da empresa numa etapa (as grades do est002, grid.php). A
 * principal é a Separação: 2 e também 1, o pedido liberado que voltou da análise de crédito em
 * Imprimir, etapa que o desktop novo não tem (docs/adr/0036).
 */
final class Grade implements Parte
{
    /** O status de cada aba (T005_Status_Pedido). */
    public const STATUS = array(
        '' => array('1', '2'),
        'conferencia' => array('10'),
        'emitir' => array('3'),
        'coleta' => array('4'),
        'notas' => array('4'),
    );

    public function definicao(Contexto $contexto): Definicao
    {
        return self::daEtapa($contexto, '');
    }

    public static function daEtapa(Contexto $contexto, string $aba): Definicao
    {
        $status = implode(', ', array_map(static fn (string $s): string => "'" . $s . "'", self::STATUS[$aba] ?? array('-1')));
        $construtor = Construtor::de('T005')
            ->juntar('left join D024 on D024_Id=T005_D024_Id')
            ->juntar('left join D020 on D020_Id=D024_D020_Id')
            ->juntar('left join D018 on D018_Id=D024_D018_Id')
            ->juntar('left join D022 on D022_Id=T005_D022_Id')
            ->juntar('left join C007 as Vendedor on Vendedor.C007_Id=T005_C007_Id_Vendedor_Interno')
            ->onde('T005_C004_Id = ' . $contexto->empresa)
            ->onde('T005_Flag_Status IN (' . $status . ')')
            // ven002/grid.php:136: o pedido agrupado em outro fica de fora.
            ->onde('(T005_T005_Id_Agrupado <= 0 OR T005_T005_Id_Agrupado IS NULL)')
            // O mais antigo primeiro: é a fila de quem separa.
            ->ordenar('T005_Id ASC');
        // A nota gerada põe o pedido em 4 antes da Sefaz responder (VEN012.php:4749). Até a
        // autorização ele fica em Notas; a coleta só vê o pedido com a nota autorizada.
        if ($aba === 'notas' || $aba === 'coleta') {
            $construtor = $construtor
                ->juntar(Transmissao::juntarNota())
                ->onde($aba === 'notas' ? 'T007_Id IS NOT NULL AND NOT (' . Transmissao::autorizada() . ')'
                    : '(T007_Id IS NULL OR ' . Transmissao::autorizada() . ')');
        }
        if ($aba === 'notas') {
            return $construtor
                ->coluna('T005_Id', 'Pedido', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
                ->coluna('T007_Numero_Nota_Fiscal', 'NF-e', array('tipo' => 'numero', 'estreita' => true))
                ->coluna('T007_Data_Emissao', 'Emissão', array('estreita' => true))
                ->coluna('D024_Nome_Fantasia', 'Cliente', array('titulo' => true))
                ->coluna("T007_Valor_Total as TotalNota", 'Valor', array('tipo' => 'numero', 'colunaCasasDecimais' => 2, 'estreita' => true))
                ->coluna(Transmissao::situacao() . ' as Situacao', 'Situação', array('estreita' => true, 'tons' => Transmissao::TONS))
                ->coluna(Transmissao::motivo() . ' as Motivo', 'Motivo')
                ->filtro('T005_Id', 'Pedido', 'numero')
                ->filtro('T007_Numero_Nota_Fiscal', 'NF-e', 'numero')
                ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia', 'Cliente')
                ->definicao();
        }
        return $construtor
            ->coluna('T005_Id', 'Pedido', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T005_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('D024_Nome_Fantasia', 'Cliente', array('titulo' => true))
            ->coluna("CONCAT_WS(' / ', D020_Nome_Cidade, D018_UF) as Cidade", 'Cidade')
            ->coluna('D022_Nome_Empresa', 'Transportadora')
            ->coluna('Vendedor.C007_Primeiro_Nome as Vendedor', 'Vendedor', array('estreita' => true))
            ->coluna('(SELECT COUNT(*) FROM T006 WHERE T006_T005_Id = T005_Id) as Itens', 'Itens', array('tipo' => 'numero', 'estreita' => true))
            ->coluna("T005_Valor_Total as Total", 'Valor total', array('tipo' => 'numero', 'colunaCasasDecimais' => 2, 'estreita' => true))
            ->coluna('T005_Nome_Status', 'Status', array('estreita' => true))
            ->filtro('T005_Id', 'Pedido', 'numero')
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia', 'Cliente')
            ->filtro('Vendedor.C007_Primeiro_Nome', 'Vendedor')
            ->filtro('T005_Data_Emissao', 'Emissão', 'data')
            ->definicao();
    }
}
