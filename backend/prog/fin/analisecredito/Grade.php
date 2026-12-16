<?php

namespace Fx\Prog\Fin\Analisecredito;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Ven\Crm\Analise;

/**
 * A fila do fin007 (src/hardness3/prog/fin/fin007/grid.php:22-75): os pedidos da empresa em
 * Financeiro (6), com a situação do cliente que os callbacks calculavam linha a linha
 * (grid_func-callback.php): vencido, a vencer, outros pedidos sem nota, limite e saldo do limite.
 * A coluna da curva ABC do legado não existe na base; o limite somado pelo CNPJ
 * matriz (C031 somarLimiteCnpjMatriz, N na Fixar) não migrou.
 */
final class Grade implements Parte
{
    /** Título a receber do cliente em aberto, sem cancelado nem reparcelado. */
    private const ABERTO = "FROM T002 WHERE T002_D024_Id = T005_D024_Id AND (T002_Data_Recebimento IS NULL OR T002_Data_Recebimento = '0000-00-00')"
        . " AND IFNULL(T002_Flag_Cancelada, 'N') <> 'S' AND IFNULL(T002_T002_Id_Agrupado, 0) <= 0";
    private const VENCIDO = '(SELECT IFNULL(SUM(T002_Valor_Total), 0) ' . self::ABERTO . ' AND T002_Data_Vencimento < CURDATE())';
    private const VENCER = '(SELECT IFNULL(SUM(T002_Valor_Total), 0) ' . self::ABERTO . ' AND T002_Data_Vencimento >= CURDATE())';
    /** FIN007::calculaOutrosPedidos: os outros pedidos do cliente ainda sem nota, cancelado fora. */
    private const OUTROS = '(SELECT IFNULL(SUM(Outro.T005_Valor_Total), 0) FROM T005 AS Outro'
        . ' WHERE Outro.T005_D024_Id = T005.T005_D024_Id AND Outro.T005_Id <> T005.T005_Id'
        . " AND Outro.T005_Flag_Status <> '8' AND IFNULL(Outro.T005_T005_Id_Agrupado, 0) <= 0"
        . ' AND NOT EXISTS (SELECT 1 FROM T007 WHERE T007_T005_Id = Outro.T005_Id))';

    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T005')
            ->juntar('left join D024 on D024_Id=T005_D024_Id')
            ->juntar('left join C007 as Vendedor on Vendedor.C007_Id=T005_C007_Id_Vendedor_Interno')
            ->onde(Credito::naFila($contexto))
            // O mais antigo primeiro: é uma fila.
            ->ordenar('T005_Id ASC')
            ->coluna('T005_Id', 'Pedido', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T005_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna("IF(T005_Flag_Aguardar_Liberacao = 1, 'Aguardando', '') as Aguardar", 'Aguardar', array('estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Cliente', array('titulo' => true))
            ->coluna('D024_Flag_Classe', 'Classe', array('estreita' => true))
            ->coluna(Analise::doc('T005') . ' as Doc', 'Doc', array('estreita' => true))
            ->coluna('T005_Valor_Total', 'Valor', array('tipo' => 'numero', 'colunaCasasDecimais' => 2, 'estreita' => true))
            ->coluna(self::OUTROS . ' as Outros', 'Outros pedidos', array('tipo' => 'numero', 'colunaCasasDecimais' => 2, 'colunaTotal' => false, 'estreita' => true))
            ->coluna(self::VENCIDO . ' as Vencido', 'Vencido', array('tipo' => 'numero', 'colunaCasasDecimais' => 2, 'colunaTotal' => false, 'estreita' => true))
            ->coluna(self::VENCER . ' as Vencer', 'A vencer', array('tipo' => 'numero', 'colunaCasasDecimais' => 2, 'colunaTotal' => false, 'estreita' => true))
            ->coluna('IFNULL(D024_Valor_Limite, 0) as Limite', 'Limite', array('tipo' => 'numero', 'colunaCasasDecimais' => 2, 'colunaTotal' => false, 'estreita' => true))
            // grid_func-callback.php calculaSaldoLimite: limite − (vencido + a vencer + outros + este pedido).
            ->coluna('IFNULL(D024_Valor_Limite, 0) - (' . self::VENCIDO . ' + ' . self::VENCER . ' + ' . self::OUTROS . ' + T005_Valor_Total) as Saldo', 'Saldo do limite', array('tipo' => 'numero', 'colunaCasasDecimais' => 2, 'colunaTotal' => false, 'estreita' => true))
            // FIN007::formaPagamento: vencimento (ou prazo), valor e portador de cada parcela.
            // Cada pedaço convertido: a D027 é latin1 e o FORMAT/DATE_FORMAT vêm na collation da
            // conexão, e o CONCAT recusa a mistura (Illegal mix of collations) na produção.
            ->coluna("(SELECT GROUP_CONCAT(CONCAT(CONVERT(IFNULL(DATE_FORMAT(T090_Data_Vencimento, '%d/%m/%Y'), CONCAT(T090_Prazos_Dias, ' dias')) USING utf8mb4), ' - ',"
                . " CONVERT(FORMAT(T090_Valor_Parcela, 2, 'de_DE') USING utf8mb4), ' - ', CONVERT(IFNULL(D027_Portador, '') USING utf8mb4)) ORDER BY T090_Prazos_Dias SEPARATOR ' | ')"
                . ' FROM T090 LEFT JOIN D027 ON D027_Id = T090_D027_Id WHERE T090_T005_Id = T005_Id) as Pagamento', 'Forma de pagamento')
            // O legado grava o motivo com HTML (VEN002.php:6996): a lista mostra só o texto.
            ->coluna("TRIM(REGEXP_REPLACE(T005_Motivo_Pedido_Liberacao, '<[^>]*>', ' ')) as Motivo", 'Motivo')
            ->coluna('T005_Observacao_Comercial', 'Observação comercial')
            ->coluna('D024_Observacao_Financeiro', 'Observação financeira')
            ->coluna('D024_Observacao_Administracao', 'Observação da administração')
            ->coluna('Vendedor.C007_Primeiro_Nome as Vendedor', 'Vendedor', array('estreita' => true))
            ->filtro('T005_Id', 'Pedido', 'numero')
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia', 'Cliente')
            ->filtro('Vendedor.C007_Primeiro_Nome', 'Vendedor')
            ->filtro('T005_Data_Emissao', 'Emissão', 'data')
            ->definicao();
    }
}
