<?php

namespace Fx\Prog\Imp\Di;

/**
 * O que o item da D.I. precisa ter para entrar no estoque, conferido na nota (IMP003.php:606-660) e na entrada
 * (IMP003.php:1167-1212). A locação guarda uma validade só.
 */
final class Locacao
{
    /**
     * @param bool $credita a nota só cobra a locação quando a CFOP credita o estoque
     * @param bool $automatica a validade diferente ganha locação nova em vez de recusar
     * @return list<string>
     */
    public static function falta(array $item, int $empresa, bool $credita = true, bool $automatica = false): array
    {
        $semProduto = (int) $item['T055_D009_Id'] <= 0 || (int) $item['D009_C004_Id'] <= 0;
        $semLocacao = (int) $item['T055_T066_Id'] <= 0 || (int) $item['T066_D004_Id'] <= 0;
        $semValidade = self::semData($item['T055A_Data_Validade']);
        return self::doItem($item, array(
            'sem produto associado.' => $semProduto,
            'o produto é de outra empresa.' => !$semProduto && (int) $item['D009_C004_Id'] !== $empresa,
            'sem locação.' => $credita && $semLocacao,
            // O saldo iria para lugar nenhum: o histórico só grava a locação do próprio produto.
            'a locação é de outro produto.' => $credita && !$semProduto && !$semLocacao && (int) $item['T066_D009_Id'] !== (int) $item['T055_D009_Id'],
            'sem a data de validade, que o produto controla.' => $semValidade && (string) $item['D001A_Flag_Validade'] === 'S',
            'a locação tem estoque com outra validade. Escolha ou cadastre outra.' => $credita && !$automatica && !$semValidade && !$semLocacao && (float) $item['T066_Quantidade_Estoque'] > 0
                && (string) $item['T066A_Data_Validade'] !== (string) $item['T055A_Data_Validade'],
        ));
    }

    /**
     * @param array<string, bool> $motivos
     * @return list<string>
     */
    public static function doItem(array $item, array $motivos): array
    {
        $qual = 'Item ' . (trim((string) $item['T055_Codigo_Produto']) ?: $item['T055_Descricao_Produto']) . ': ';
        return array_map(static fn (string $texto): string => $qual . $texto, array_keys(array_filter($motivos)));
    }

    /**
     * @param list<array<string, mixed>> $itens
     * @return list<string>
     */
    public static function repetidas(array $itens): array
    {
        $validades = array();
        foreach ($itens as $item) {
            if ((int) $item['T055_T066_Id'] > 0 && !self::semData($item['T055A_Data_Validade'])) {
                $validades[$item['T055_T066_Id']][(string) $item['T055A_Data_Validade']] = $item['T055_Codigo_Produto'];
            }
        }
        return array_values(array_map(
            static fn (array $porData): string => 'Itens ' . implode(' e ', $porData) . ': a mesma locação com validades diferentes.',
            array_filter($validades, static fn (array $porData): bool => count($porData) > 1)
        ));
    }

    /** @return list<array{0: string, 1: list<string>}> */
    public static function gravarValidade(string $locacao, string $data): array
    {
        return array(
            array('INSERT INTO T066A (T066A_T066_Id) SELECT T066_Id FROM T066 WHERE T066_Id = ? AND NOT EXISTS (SELECT 1 FROM T066A WHERE T066A_T066_Id = T066_Id)', array($locacao)),
            array('UPDATE T066A SET T066A_Data_Validade = ? WHERE T066A_T066_Id = ?', array($data, $locacao)),
        );
    }

    public static function semData(mixed $data): bool
    {
        return in_array(substr((string) $data, 0, 10), array('', '0000-00-00'), true);
    }
}
