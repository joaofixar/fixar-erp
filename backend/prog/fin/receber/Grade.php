<?php

namespace Fx\Prog\Fin\Receber;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Ven\Crm\Carteira;

/**
 * As filas do Contas a Receber: os títulos da T002 (fin001/grid.php, fin001grid01) separados pela
 * situação. A principal é Em aberto, a ordem de quem cobra: o vencimento mais antigo primeiro.
 * A situação junta o que o legado mostrava em cor de linha (grid.php:375): reparcelado laranja,
 * recebido cinza, perdido vermelho, cobrança azul.
 */
final class Grade implements Parte
{
    /** O que cada fila filtra, além da empresa e do cancelado. */
    public const FILAS = array(
        '' => Titulos::ABERTO . " AND IFNULL(T002_Flag_Status, '1') <> '2'",
        'vencidos' => Titulos::ABERTO . " AND IFNULL(T002_Flag_Status, '1') <> '2' AND T002_Data_Vencimento < CURDATE()",
        'cobranca' => Titulos::ABERTO . " AND T002_Flag_Status = '3'",
        'perdidos' => Titulos::ABERTO . " AND T002_Flag_Status = '2'",
        'recebidos' => Titulos::RECEBIDO,
        'todos' => '1 = 1',
    );

    /** A fila de recebidos lê do mais recente; as abertas, do vencimento mais antigo. */
    private const ORDEM = array(
        'recebidos' => 'T002_Data_Recebimento DESC, T002_Id DESC',
        'todos' => 'T002_Data_Vencimento DESC, T002_Id DESC',
    );

    /** A etiqueta da situação: o que pede ação em vermelho e amarelo, o que fechou em verde. */
    public const TONS = array(
        'A vencer' => 'info',
        'Parcial' => 'atencao',
        'Vencido' => 'perigo',
        'Cobrança' => 'atencao',
        'Perdido' => 'perigo',
        'Recebido' => 'sucesso',
        'Reparcelado' => 'apagado',
    );

    /** A observação de cobrança que a lista mostra é a mais recente do título. */
    private const ULTIMA_COBRANCA = 'D085_Id = (SELECT MAX(D085_Id) FROM D085 WHERE D085_T002_Id = T002_Id)';

    public function definicao(Contexto $contexto): Definicao
    {
        return self::daFila($contexto, '');
    }

    public static function daFila(Contexto $contexto, string $fila): Definicao
    {
        $construtor = Construtor::de('T002')
            ->juntar('left join D024 on D024_Id=T002_D024_Id')
            ->juntar('left join D027 on D027_Id=T002_D027_Id')
            ->juntar('left join T007 on T007_Id=T002_T007_Id')
            ->juntar('left join C007 as Vendedor on Vendedor.C007_Id=T007_C007_Id_Vendedor_Interno')
            // fin001GridCobrancas (grid.php): o boleto que vale, o grupo do cliente e a última observação da agenda.
            ->juntar("left join T117 on T117_Id=T002_T117_Id and IFNULL(T117_Flag_Cancelado, 'N') <> 'S'")
            ->juntar('left join D046 on D046_Id=D024_D046_Id')
            ->juntar('left join D085 on D085_T002_Id=T002_Id and ' . self::ULTIMA_COBRANCA)
            ->onde('T002_C004_Id = ' . $contexto->empresa)
            ->onde("IFNULL(T002_Flag_Cancelada, 'N') <> 'S'")
            ->onde(self::FILAS[$fila] ?? '1 = 0')
            // O vendedor de fato só vê os títulos dos clientes da carteira dele.
            ->onde(Carteira::filtro($contexto, 'T002_D024_Id') ?? '');
        // grid.php:351: o título que virou outro (agrupado, reparcelado) só aparece com a C031 ligada.
        if ($contexto->configuracao('exibirTitulosReceberAgrupados') !== 'S') {
            $construtor->onde('(T002_T002_Id_Agrupado <= 0 OR T002_T002_Id_Agrupado IS NULL)');
        }
        return $construtor
            ->ordenar(self::ORDEM[$fila] ?? 'T002_Data_Vencimento ASC, T002_Id ASC')
            ->coluna('T002_Id', 'Título', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T002_Numero_Duplicata', 'Duplicata', array('estreita' => true))
            ->coluna('D024_Nome_Fantasia', 'Cliente', array('titulo' => true))
            ->coluna('T002_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('T002_Data_Vencimento', 'Vencimento', array('estreita' => true, 'vence' => true))
            ->coluna("NULLIF(T117_Data_Vencimento, '0000-00-00') as Boleto", 'Boleto', array('estreita' => true))
            ->coluna(Titulos::ATRASO . ' as Atraso', 'Atraso', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T002_Valor_Total', 'Total', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2, 'colunaTotal' => true))
            ->coluna('T002_Valor_Recebido', 'Recebido', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2, 'colunaTotal' => true))
            ->coluna(Titulos::SALDO . ' as Saldo', 'Saldo', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2, 'colunaTotal' => true))
            ->coluna("NULLIF(T002_Data_Recebimento, '0000-00-00') as Recebimento", 'Recebimento', array('estreita' => true))
            ->coluna('D027_Portador', 'Portador')
            ->coluna('Vendedor.C007_Primeiro_Nome as Vendedor', 'Vendedor', array('estreita' => true))
            ->coluna('T002_Data_Previsao_Recebimento', 'Previsão', array('estreita' => true, 'colunaEditar' => true))
            ->coluna("NULLIF(D085_Data, '0000-00-00') as Contato", 'Contato', array('estreita' => true))
            ->coluna("NULLIF(D085_Data_Previsao_Retorno, '0000-00-00') as Retornar", 'Retornar', array('estreita' => true))
            ->coluna('D085_Mensagem', 'Cobrança')
            ->coluna(Titulos::SITUACAO . ' as Situacao', 'Situação', array('estreita' => true, 'tons' => self::TONS))
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia, D024_Cnpj', 'Cliente', rapida: true, coluna: 'D024_Nome_Fantasia')
            ->filtro('T002_Numero_Duplicata', 'Duplicata', rapida: true)
            ->filtro('T002_Data_Vencimento', 'Vencimento', 'data')
            ->filtro('T002_Data_Emissao', 'Emissão', 'data')
            ->filtro('D027_Portador', 'Portador')
            ->filtro('Vendedor.C007_Primeiro_Nome', 'Vendedor')
            ->filtro('D085_Data_Previsao_Retorno', 'Retornar', 'data')
            ->filtro('D085_Data', 'Contato', 'data')
            ->filtro('D085_Mensagem', 'Observação')
            ->filtro('T002_Data_Previsao_Recebimento', 'Previsão', 'data')
            ->filtro('D046_Nome', 'Grupo')
            ->filtro('T117_Nosso_Numero', 'Nosso número')
            ->definicao();
    }
}
