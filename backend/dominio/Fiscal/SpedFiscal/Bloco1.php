<?php

namespace Fx\Dominio\Fiscal\SpedFiscal;

/** Bloco 1: as vendas com pagamento eletrônico, por instituição e intermediador (bloco_1.php). */
final class Bloco1
{
    /** Cartão, PIX e os demais meios eletrônicos da NF-e (bloco_1.php:25). */
    public const MEIOS_ELETRONICOS = "'03', '04', '15', '16', '17', '18', '19'";

    public static function linhas(Arquivo $arquivo): array
    {
        $vendas = $arquivo->ler(
            'SELECT instituicao.D024_Id AS instituicao, intermediador.D024_Id AS intermediador,'
            . ' SUM(IFNULL(T008_Valor_Total_Preco, 0) + IFNULL(T008_Valor_Total_Despesas_Acessorias, 0) + IFNULL(T008_Valor_ICMS_Substituicao_Retencao, 0)'
            . ' + IFNULL(T008_Valor_IPI, 0) + IFNULL(T008_Valor_IPI_Devolucao, 0) + IFNULL(T008_Valor_Total_Seguro, 0) + IFNULL(T008_Valor_FCP_ST, 0)'
            . ' + IFNULL(T008_Valor_Total_Frete, 0) - IFNULL(T008_Valor_Total_Desconto, 0)'
            . " - IFNULL(IF(D006_Deduz_ICMS_Desonerado_Valor_Total = 'S', T008_Valor_ICMS_Desonerado, 0), 0)) AS total"
            . ' FROM T007 INNER JOIN T008 ON T008_T007_Id = T007_Id INNER JOIN D027 ON D027_Id = T007_D027_Id'
            . " INNER JOIN D024 AS instituicao ON instituicao.D024_Cnpj = D027_Cnpj_Instituicao_Pagamento AND D027_Cnpj_Instituicao_Pagamento != ''"
            . " INNER JOIN D024 AS intermediador ON intermediador.D024_Cnpj = D027_Cnpj_Intermediador_Transacao AND D027_Cnpj_Intermediador_Transacao != ''"
            . ' LEFT JOIN D006 ON D006_Id = T008_D006_Id'
            . ' WHERE T007_Data_Emissao >= ? AND T007_Data_Emissao <= ? AND T007_C004_Id = ?'
            . " AND T007_Flag_ACP IN ('6', '8') AND D027_Tipo_Forma_Pagamento_NFCE IN (" . self::MEIOS_ELETRONICOS . ')'
            . " AND T007_Flag_Cancelada != 'S' AND T007_Numero_Protocolo_Nfe > 0"
            . ' GROUP BY D027_Tipo_Forma_Pagamento_NFCE, instituicao.D024_Id, intermediador.D024_Id'
            . ' ORDER BY D027_Tipo_Forma_Pagamento_NFCE, instituicao.D024_Id, intermediador.D024_Id',
            array($arquivo->pedido['dataInicial'], $arquivo->pedido['dataFinal'], $arquivo->empresa),
        );
        // O Hardness escreve sempre "com dados": calcula $INV_MOV e grava o $IND_MOV do bloco K (bloco_1.php:33-38).
        $linhas = array('|1001|0|', '|1010|N|N|N|N|N|N|' . ($vendas === array() ? 'N' : 'S') . '|N|N|N|N|N|N|');
        foreach ($vendas as $venda) {
            $linhas[] = Texto::registro(array('1601', $venda['instituicao'], $venda['intermediador'], Texto::decimal($venda['total'], $arquivo->casas), '0,00', Texto::decimal(0, $arquivo->casas)));
        }
        $linhas[] = '|1990|' . (count($linhas) + 1) . '|';
        return $linhas;
    }
}
