<?php

namespace Fx\Dominio\Fiscal\SpedFiscal;

/** Blocos H, o inventário (bloco_H.php), e K, o estoque escriturado (bloco_K.php). Os dois leem o mesmo saldo. */
final class Estoque
{
    /** Do tipo 00 ao 06, e o 10: o que é mercadoria ou insumo. */
    private const TIPOS = "D001_Flag_Tipo_Item IN ('00', '01', '02', '03', '04', '05', '06', '10')";
    private const DO_PRODUTO = 'D001_Id AS produto, D001_Codigo_Produto AS codigo, D037_Unidade AS unidade, D187_Codigo_Plano_Conta_Contabil AS conta, D009_Valor_Preco_Tabela AS preco';
    private const JUNCOES = ' INNER JOIN D049 ON D049_Id = D009_D049_Id INNER JOIN D001 ON D001_Id = D049_D001_Id LEFT JOIN D037 ON D037_Id = D001_D037_Id LEFT JOIN D001A ON D001A_D001_Id = D001_Id LEFT JOIN D187 ON D187_Id = D001A_D187_Id';

    public static function blocoH(Arquivo $arquivo): array
    {
        if ($arquivo->pedido['gerarBlocoH'] !== 'S') {
            return array('|H001|1|', '|H990|2|');
        }
        $data = ($arquivo->pedido['dataBlocoH'] ?: $arquivo->pedido['dataInventario']) ?: $arquivo->pedido['dataFinal'];
        $itens = array();
        $total = $soma = 0.0;
        foreach (array(...self::proprio($arquivo, $data), ...self::deTerceiros($arquivo, $data)) as $item) {
            // O custo manual vale só para o estoque próprio (bloco_H.php:137).
            $custo = $item['indicador'] === '0' && $arquivo->pedido['tipoCusto'] === '3' ? $item['preco'] : $item['custo'];
            $valor = (float) $item['saldo'] * (float) $custo;
            $total += $valor;
            $soma += round($valor, 2);
            $impresso = Texto::decimal($valor, 2);
            $itens[] = Texto::registro(array('H010', trim((string) $item['codigo']), $item['unidade'], Texto::decimal($item['saldo'], 3), Texto::decimal($custo, 6), $impresso, $item['indicador'], $item['participante'], '', $item['conta'], $impresso));
            self::citar($arquivo, $item);
        }
        if ($arquivo->pedido['tipoCusto'] === '1') {
            $arquivo->pendencias[] = 'O bloco H sai pelo custo médio: o Hardness oferece o da última compra, mas não o calcula.';
        }
        if (round($total - $soma, 2) != 0) {
            // O Hardness soma antes de arredondar (bloco_H.php:145); o validador soma os itens arredondados.
            $arquivo->pendencias[] = 'O total do inventário (' . Texto::decimal($total, 2) . ') difere da soma dos itens (' . Texto::decimal($soma, 2) . ').';
        }
        return array('|H001|0|', Texto::registro(array('H005', Texto::data($data), Texto::decimal($total, 2), '01')), ...$itens, ...array('|H990|' . (count($itens) + 3) . '|'));
    }

    public static function blocoK(Arquivo $arquivo): array
    {
        ['dataInicial' => $inicio, 'dataFinal' => $fim] = $arquivo->pedido;
        $data = $arquivo->pedido['dataInventario'] ?: $fim;
        $linhas = array('|K001|0|', '|K010|0|', Texto::registro(array('K100', Texto::data($inicio), Texto::data($fim))));
        $terceiros = self::deTerceiros($arquivo, $data);
        // Entram no cadastro mesmo sem o K200 (bloco_0.php:466-560).
        $arquivo->depositarios = array_fill_keys(array_filter(array_column($terceiros, 'participante')), true);
        if ($arquivo->pedido['gerarK200'] === 'S') {
            $casas = (int) (($arquivo->opcoes['CasasDecimaisBlocoK'] ?? '') === '' ? 3 : $arquivo->opcoes['CasasDecimaisBlocoK']);
            foreach (array(...self::proprio($arquivo, $data), ...$terceiros) as $item) {
                $linhas[] = Texto::registro(array('K200', Texto::data($fim), trim((string) $item['codigo']), Texto::decimal($item['saldo'], $casas), $item['indicador'], $item['participante']));
                self::citar($arquivo, $item);
            }
        }
        $linhas[] = '|K990|' . (count($linhas) + 1) . '|';
        return $linhas;
    }

    /** O saldo e o custo médio do último movimento até a data. Fica fora o que só tem locação de terceiros. */
    private static function proprio(Arquivo $arquivo, string $data): array
    {
        $linhas = $arquivo->ler(
            'SELECT ' . self::DO_PRODUTO . ', T001_Quantidade_Saldo AS saldo_proprio, T001_Valor_Custo_Medio_Unitario AS custo FROM D009' . self::JUNCOES
            . ' INNER JOIN T001 ON T001_Id = ' . self::ultimoMovimento('T001_Id')
            . ' WHERE D009_C004_Id = ? AND T001_Quantidade_Saldo > 0 AND ' . self::TIPOS . self::daEmpresa($arquivo)
            . " AND (NOT EXISTS (SELECT 1 FROM T066 WHERE T066_D009_Id = D009_Id) OR EXISTS (SELECT 1 FROM T066 LEFT JOIN D004 ON D004_Id = T066_D004_Id WHERE T066_D009_Id = D009_Id AND IFNULL(D004_Indicador_Propriedade, '0') = '0'))"
            . ' ORDER BY D009_Id',
            array($data, $arquivo->empresa),
        );
        return array_map(static fn (array $linha): array => array('saldo' => $linha['saldo_proprio'], 'indicador' => '0', 'participante' => '') + $linha, $linhas);
    }

    /**
     * O nosso em poder de terceiros (1) e o de terceiros em nosso poder (2), por participante: o que entrou menos
     * o que saiu, ou o contrário. No fulfillment a locação é nossa, no depósito do parceiro, e a entrada soma.
     */
    private static function deTerceiros(Arquivo $arquivo, string $data): array
    {
        $linhas = $arquivo->ler(
            'SELECT ' . self::DO_PRODUTO . ', D004_Indicador_Propriedade AS indicador, D024_Id AS participante, ' . self::ultimoMovimento('T001_Valor_Custo_Medio_Unitario') . ' AS custo,'
            . " SUM(T001_Quantidade * IF((T001_Flag_Operacao = 'E') = (D004_Indicador_Propriedade = '2' OR IFNULL(D004_Flag_Fulfillment, 'N') = 'S'), 1, -1)) AS saldo_terceiros"
            . ' FROM T001 INNER JOIN T066 ON T066_Id = T001_T066_Id INNER JOIN D004 ON D004_Id = T066_D004_Id INNER JOIN D009 ON D009_Id = T001_D009_Id' . self::JUNCOES
            . ' LEFT JOIN T013 ON T013_Id = T001_T013_Id LEFT JOIN D024 ON D024_Id = IF('
            . "(T001_Flag_Operacao = 'E' AND T001_T008_Id IS NULL) OR (D004_Indicador_Propriedade = '1' AND D004_Flag_Fulfillment = 'S'), IFNULL(T013_D024_Id_Participante, T001_D024_Id), T001_D024_Id_Cliente)"
            . " WHERE D009_C004_Id = ? AND D004_Indicador_Propriedade IN ('1', '2') AND T001_Flag_Operacao IN ('E', 'S') AND T001_Data_Lancamento <= ? AND " . self::TIPOS . self::daEmpresa($arquivo)
            . ' GROUP BY D009_Id, D024_Id, D004_Indicador_Propriedade HAVING saldo_terceiros > 0 ORDER BY D004_Indicador_Propriedade DESC, D001_Codigo_Produto, D009_Id, D024_Id',
            array($data, $arquivo->empresa, $data),
        );
        return array_map(static fn (array $linha): array => array('saldo' => $linha['saldo_terceiros']) + $linha, $linhas);
    }

    private static function ultimoMovimento(string $coluna): string
    {
        return "(SELECT ultimo.$coluna FROM T001 AS ultimo WHERE ultimo.T001_D009_Id = D009_Id AND ultimo.T001_Data_Lancamento <= ? ORDER BY ultimo.T001_Data_Lancamento DESC, ultimo.T001_Id DESC LIMIT 1)";
    }

    /** fiscal.php:35: o produto sem empresa é de todas. */
    private static function daEmpresa(Arquivo $arquivo): string
    {
        return ($arquivo->pedido['apenasProdutoEmpresa'] ?? '') === 'S' ? ' AND IFNULL(D001_C004_Id, 0) IN (0, ' . $arquivo->empresa . ')' : '';
    }

    private static function citar(Arquivo $arquivo, array $item): void
    {
        $arquivo->produtos[$item['produto']] ??= (string) $item['codigo'];
        if ((string) $item['participante'] !== '') {
            $arquivo->participantes[$item['participante']] = true;
        } elseif ($item['indicador'] !== '0') {
            $aviso = 'O produto ' . trim((string) $item['codigo']) . ' tem saldo de terceiros sem o participante.';
            if (!in_array($aviso, $arquivo->pendencias, true)) {
                $arquivo->pendencias[] = $aviso;
            }
        }
    }
}
