<?php

namespace Fx\Dominio\Fiscal\SpedContribuicoes;

use Fx\Dominio\Fiscal\SpedFiscal\Texto;

/** Bloco A: as notas de serviço contratado e prestado com PIS ou COFINS (bloco_A.php). */
final class BlocoA
{
    public static function linhas(Arquivo $arquivo): array
    {
        $recebidas = $arquivo->ler(
            'SELECT T013_Id AS id, T013_Numero_Nota_Fiscal AS numero, T013_D024_Id AS participante, T013_Data_Emissao AS emissao, DATE(' . $arquivo->dataLancada . ') AS execucao, T013_Valor_Total AS total, T013_Valor_Total_PIS AS pis,'
            . ' T013_Valor_Total_COFINS AS cofins, T013_Valor_Desconto AS desconto, (SELECT SUM(T014_Valor_Base_PIS) FROM T014 WHERE T014_T013_Id = T013_Id) AS base_pis,'
            . ' (SELECT SUM(T014_Valor_Base_COFINS) FROM T014 WHERE T014_T013_Id = T013_Id) AS base_cofins, (SELECT COUNT(*) FROM T154 WHERE T154_T013_Id = T013_Id) AS parcelas'
            . ' FROM T013 LEFT JOIN T013A ON T013A_T013_Id = T013_Id WHERE ' . $arquivo->recebida() . " AND T013_Tipo = '10' AND (T013_Valor_Total_PIS > 0 OR T013_Valor_Total_COFINS > 0) ORDER BY T013_Id",
            $arquivo->horas(),
        );
        $emitidas = $arquivo->ler(
            'SELECT T007_Id AS id, T007_Numero_Nota_Fiscal AS numero, T007_D024_Id AS participante, T007_Data_Emissao AS emissao, T007_Data_Saida AS execucao, T007_Valor_Total AS total, T007_Valor_Total_PIS AS pis,'
            . ' T007_Valor_Total_COFINS AS cofins, T007_Valor_Desconto AS desconto, (SELECT SUM(T008_Valor_Base_PIS) FROM T008 WHERE T008_T007_Id = T007_Id) AS base_pis,'
            . ' (SELECT SUM(T008_Valor_Base_COFINS) FROM T008 WHERE T008_T007_Id = T007_Id) AS base_cofins, (SELECT COUNT(*) FROM T118 WHERE T118_T007_Id = T007_Id) AS parcelas'
            . ' FROM T007 LEFT JOIN T007A ON T007A_T007_Id = T007_Id WHERE ' . Arquivo::emitida() . " AND T007_Flag_Travar_Nota = 'S' AND T007_Flag_ACP = '7' AND (T007_Valor_Total_PIS > 0 OR T007_Valor_Total_COFINS > 0) ORDER BY T007_Id",
            $arquivo->dias(),
        );
        if ($recebidas === array() && $emitidas === array()) {
            return array('|A001|1|', '|A990|2|');
        }
        $arquivo->temDocumento = true;
        $linhas = array(
            '|A001|0|',
            '|A010|' . $arquivo->cnpj . '|',
            ...self::notas($arquivo, $recebidas, self::itens($arquivo, 'T014', 'T014_T013_Id', 'T014_Valor_Total_Custo', $recebidas), false),
            ...self::notas($arquivo, $emitidas, self::itens($arquivo, 'T008', 'T008_T007_Id', 'T008_Valor_Total_Preco_Sem_Desconto', $emitidas), true),
        );
        $linhas[] = '|A990|' . (count($linhas) + 1) . '|';
        return $linhas;
    }

    /** O A100 de cada nota, com o A170 de cada item. */
    private static function notas(Arquivo $arquivo, array $notas, array $itens, bool $prestado): array
    {
        $valor = static fn (?string $numero): string => Texto::decimal($numero, 2);
        $linhas = array();
        foreach ($notas as $nota) {
            // À vista, a prazo ou sem pagamento.
            $pagamento = match (true) {
                (int) $nota['parcelas'] > 1 => '1',
                (int) $nota['parcelas'] === 1 => '0',
                default => '9',
            };
            $linhas[] = Texto::registro(array(
                'A100', $prestado ? '1' : '0', $prestado ? '0' : '1', $nota['participante'], '00', '', '', $nota['numero'], '',
                Texto::data(substr((string) $nota['emissao'], 0, 10)), Texto::data((string) $nota['execucao']), $valor($nota['total']), $pagamento, $valor($nota['desconto']),
                $valor($nota['base_pis']), $valor($nota['pis']), $valor($nota['base_cofins']), $valor($nota['cofins']), '0', '0', '0',
            ));
            foreach ($itens[$nota['id']] ?? array() as $posicao => $item) {
                // A base e a origem do crédito só saem no serviço contratado.
                $linhas[] = Texto::registro(array(
                    'A170', (string) ($posicao + 1), $item['produto'], $item['descricao'], $valor($item['valor']), $valor($item['desconto']), $prestado ? '' : $item['credito'], $prestado ? '' : '0',
                    $item['cst_pis'], $valor($item['base_pis']), $valor($item['aliquota_pis']), $valor($item['pis']),
                    $item['cst_cofins'], $valor($item['base_cofins']), $valor($item['aliquota_cofins']), $valor($item['cofins']), $item['conta'], '',
                ));
                if ((string) $item['produto'] === '') {
                    $arquivo->pendencias[] = 'A nota de serviço ' . $nota['numero'] . ' tem item sem produto.';
                }
                if ((int) $item['conta_id'] > 0) {
                    $arquivo->contas[$item['conta_id']] = (string) $item['conta'];
                }
            }
        }
        return $linhas;
    }

    /** Os itens por nota. A conta do item vale mais que a da natureza de operação. */
    private static function itens(Arquivo $arquivo, string $tabela, string $nota, string $valor, array $notas): array
    {
        return $arquivo->porNota(
            "SELECT $nota AS nota, D001_Codigo_Produto AS produto, D001_Descricao_Produto AS descricao, $valor AS valor, {$tabela}_Valor_Total_Desconto AS desconto,"
            . " {$tabela}_Situacao_Tributaria_PIS AS cst_pis, {$tabela}_Valor_Base_PIS AS base_pis, {$tabela}_Aliquota_PIS AS aliquota_pis, {$tabela}_Valor_PIS AS pis,"
            . " {$tabela}_Situacao_Tributaria_COFINS AS cst_cofins, {$tabela}_Valor_Base_COFINS AS base_cofins, {$tabela}_Aliquota_COFINS AS aliquota_cofins, {$tabela}_Valor_COFINS AS cofins,"
            . " D006_Base_Calculo_Credito AS credito, D014_Id AS conta_id, D014_Codigo_Plano_Conta_Fiscal AS conta FROM $tabela LEFT JOIN {$tabela}A ON {$tabela}A_{$tabela}_Id = {$tabela}_Id"
            . " LEFT JOIN D009 ON D009_Id = {$tabela}_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id LEFT JOIN D006 ON D006_Id = {$tabela}_D006_Id"
            . " LEFT JOIN D014 ON D014_Id = IF({$tabela}A_D014_Id > 0, {$tabela}A_D014_Id, D006_D014_Id) WHERE $nota IN (%s) ORDER BY {$tabela}_Id",
            array_column($notas, 'id'),
        );
    }
}
