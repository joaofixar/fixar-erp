<?php

namespace Fx\Prog\Fin\Boletos;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Fin\Receber\Titulos;

/**
 * Os boletos (T117) da empresa com o título (T117_T002_Id), separados pela situação: a enviar ao
 * banco na próxima remessa, no banco (já foi em remessa e o título segue aberto), pagos e cancelados.
 */
final class Grade implements Parte
{
    private const ABERTO = '(T002_Data_Recebimento IS NULL OR T002_Data_Recebimento = \'0000-00-00\')';

    public const FILAS = array(
        '' => "IFNULL(T117_Flag_Cancelado, 'N') <> 'S' AND " . self::ABERTO . " AND T002_Flag_Enviar_Banco = 'S' AND IFNULL(T002_T035_Id, 0) <= 0",
        'nobanco' => "IFNULL(T117_Flag_Cancelado, 'N') <> 'S' AND " . self::ABERTO . ' AND IFNULL(T002_T035_Id, 0) > 0',
        'pagos' => "IFNULL(T117_Flag_Cancelado, 'N') <> 'S' AND " . Titulos::RECEBIDO,
        'cancelados' => "T117_Flag_Cancelado = 'S'",
        'todos' => '1 = 1',
    );

    public const SITUACAO = "CASE WHEN T117_Flag_Cancelado = 'S' THEN 'Cancelado'"
        . ' WHEN ' . Titulos::RECEBIDO . " THEN 'Pago'"
        . " WHEN IFNULL(T002_T035_Id, 0) > 0 THEN 'No banco'"
        . " WHEN T002_Flag_Enviar_Banco = 'S' THEN 'A enviar'"
        . " ELSE 'Emitido' END";

    public const TONS = array('A enviar' => 'atencao', 'No banco' => 'info', 'Pago' => 'sucesso', 'Cancelado' => 'apagado', 'Emitido' => 'info');

    public function definicao(Contexto $contexto): Definicao
    {
        return self::daFila($contexto, '');
    }

    public static function daFila(Contexto $contexto, string $fila): Definicao
    {
        return Construtor::de('T117')
            ->juntar('left join T002 on T002_Id=T117_T002_Id')
            ->juntar('left join D024 on D024_Id=T117_D024_Id')
            ->juntar('left join D007 on D007_Id=T117_D007_Id')
            ->juntar('left join T035 on T035_Id=T002_T035_Id')
            ->onde('T117_C004_Id = ' . $contexto->empresa)
            ->onde(self::FILAS[$fila] ?? '1 = 0')
            ->ordenar($fila === 'pagos' || $fila === 'todos' ? 'T117_Id DESC' : 'T117_Data_Vencimento ASC, T117_Id ASC')
            ->coluna('T117_Id', 'Boleto', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T002_Numero_Duplicata', 'Duplicata', array('estreita' => true))
            ->coluna('D024_Nome_Fantasia', 'Cliente', array('titulo' => true))
            ->coluna('D007_Nome_Banco', 'Conta', array('estreita' => true))
            ->coluna('T117_Nosso_Numero', 'Nosso número', array('estreita' => true))
            ->coluna('T117_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('T117_Data_Vencimento', 'Vencimento', array('estreita' => true, 'vence' => true))
            ->coluna('T117_Valor_Total', 'Valor', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2, 'colunaTotal' => true))
            ->coluna('T035_Nome_Arquivo', 'Remessa', array('estreita' => true))
            ->coluna("NULLIF(T117_Data_Envio_Email, '0000-00-00 00:00:00') as Email", 'E-mail', array('estreita' => true))
            ->coluna(self::SITUACAO . ' as Situacao', 'Situação', array('estreita' => true, 'tons' => self::TONS))
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia, D024_Cnpj', 'Cliente', rapida: true, coluna: 'D024_Nome_Fantasia')
            ->filtro('T002_Numero_Duplicata', 'Duplicata', rapida: true)
            ->filtro('T117_Nosso_Numero', 'Nosso número')
            ->filtro('T117_Data_Vencimento', 'Vencimento', 'data')
            ->filtro('D007_Nome_Banco', 'Conta')
            ->definicao();
    }
}
