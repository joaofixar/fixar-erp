<?php

namespace Fx\Prog\Fin\Pagar;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * As filas do Contas a Pagar: os títulos da T015 (fin002/grid.php:97) separados pela situação.
 * A principal é Em aberto, na ordem de quem paga: o vencimento mais antigo primeiro. Com a C031
 * contasPagarUnificado entram as contas de todas as empresas e aparece a coluna Empresa.
 */
final class Grade implements Parte
{
    public const FILAS = array(
        '' => Titulos::ABERTO,
        'vencidos' => Titulos::ABERTO . ' AND T015_Data_Vencimento < CURDATE()',
        'hoje' => Titulos::ABERTO . ' AND T015_Data_Vencimento = CURDATE()',
        'pagos' => Titulos::PAGO,
        'todos' => '1 = 1',
    );

    private const ORDEM = array(
        'pagos' => 'T015_Data_Pagamento DESC, T015_Id DESC',
        'todos' => 'T015_Data_Vencimento DESC, T015_Id DESC',
    );

    public const TONS = array(
        'A vencer' => 'info',
        'Vence hoje' => 'atencao',
        'Parcial' => 'atencao',
        'Vencido' => 'perigo',
        'Pago' => 'sucesso',
        'Reparcelado' => 'apagado',
    );

    public function definicao(Contexto $contexto): Definicao
    {
        return self::daFila($contexto, '');
    }

    public static function daFila(Contexto $contexto, string $fila): Definicao
    {
        $unificado = $contexto->configuracao('contasPagarUnificado') === 'S';
        $construtor = Construtor::de('T015')
            ->juntar('left join D024 on D024_Id=T015_D024_Id')
            ->juntar('left join D031 on D031_Id=T015_D031_Id')
            ->juntar('left join D014 on D014_Id=T015_D014_Id')
            ->juntar('left join D073 on D073_Id=T015_D073_Id')
            ->onde(Titulos::daEmpresa($contexto))
            ->onde("IFNULL(T015_Flag_Cancelada, 'N') <> 'S'")
            ->onde(self::FILAS[$fila] ?? '1 = 0');
        // grid.php:98: o título agrupado/reparcelado só aparece com a C031 ligada.
        if ($contexto->configuracao('exibirTitulosPagarAgrupados') !== 'S') {
            $construtor->onde('(T015_T015_Id_Agrupado <= 0 OR T015_T015_Id_Agrupado IS NULL)');
        }
        if ($unificado) {
            $construtor->juntar('left join C004 on C004_Id=T015_C004_Id');
        }
        $construtor
            ->ordenar(self::ORDEM[$fila] ?? 'T015_Data_Vencimento ASC, T015_Id ASC')
            ->coluna('T015_Id', 'Título', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T015_Numero_Duplicata', 'Duplicata', array('estreita' => true))
            ->coluna('D024_Nome_Fantasia', 'Fornecedor', array('titulo' => true));
        if ($unificado) {
            $construtor->coluna('C004_Nome_Abreviado', 'Empresa', array('estreita' => true));
        }
        return $construtor
            ->coluna('T015_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('T015_Data_Vencimento', 'Vencimento', array('estreita' => true, 'vence' => true))
            ->coluna(Titulos::ATRASO . ' as Atraso', 'Atraso', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T015_Valor_Total', 'Total', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2, 'colunaTotal' => true))
            ->coluna('T015_Valor_Pago', 'Pago', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2, 'colunaTotal' => true))
            ->coluna(Titulos::SALDO . ' as Saldo', 'Saldo', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2, 'colunaTotal' => true))
            ->coluna("NULLIF(T015_Data_Pagamento, '0000-00-00') as Pagamento", 'Pagamento', array('estreita' => true))
            ->coluna('D031_Portador', 'Portador')
            ->coluna('D014_SubConta', 'Conta')
            ->coluna('D073_Nome', 'Centro de custo')
            ->coluna(Titulos::SITUACAO . ' as Situacao', 'Situação', array('estreita' => true, 'tons' => self::TONS))
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia, D024_Cnpj', 'Fornecedor')
            ->filtro('T015_Numero_Duplicata', 'Duplicata')
            ->filtro('T015_Data_Vencimento', 'Vencimento', 'data')
            ->filtro('T015_Data_Emissao', 'Emissão', 'data')
            ->filtro('D031_Portador', 'Portador')
            ->filtro('D014_SubConta', 'Conta')
            ->filtro('D073_Nome', 'Centro de custo')
            ->definicao();
    }
}
