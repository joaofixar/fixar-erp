<?php

declare(strict_types=1);

namespace HardnessMcp\Tools\Product\PartnerReference;

final class PartnerReferenceProductOutput
{
    /** @param array<int,array<string,mixed>> $products @return array<string,mixed> */
    public static function fromProducts(array $products, int $partnerCode, string $role, string $referenceCode): array
    {
        $items = [];
        foreach ($products as $product) {
            $items[] = [
                'id' => (int) $product['D001_Id'],
                'code' => (string) $product['D001_Codigo_Produto'],
                'description' => (string) $product['D001_Descricao_Produto'],
                'unit' => self::nullableString($product['D037_Unidade'] ?? null),
                'source' => 'partner_reference',
            ];
        }
        return [
            'partner_code' => $partnerCode,
            'role' => $role,
            'reference_code' => $referenceCode,
            'source' => 'partner_reference',
            'items' => $items,
            'count' => count($items),
            'selection_required' => count($items) > 1,
        ];
    }

    /** @param array<int,array<string,mixed>> $products @param string[] $referenceCodes @return array<string,mixed> */
    public static function fromBatchProducts(array $products, int $partnerCode, string $role, array $referenceCodes): array
    {
        $byReference = [];
        foreach ($products as $product) {
            $code = (string) ($product['D083_Codigo_Produto_Fornecedor'] ?? '');
            if ($code !== '') { $byReference[$code][] = $product; }
        }
        $results = [];
        foreach ($referenceCodes as $code) {
            $items = self::items($byReference[$code] ?? []);
            $count = count($items);
            $results[] = [
                'reference_code' => $code,
                'items' => $items,
                'count' => $count,
                'selection_required' => $count > 1,
                'status' => $count === 0 ? 'not_found' : ($count > 1 ? 'ambiguous' : 'found'),
            ];
        }
        return ['partner_code' => $partnerCode, 'role' => $role, 'reference_codes' => $referenceCodes, 'source' => 'partner_reference', 'results' => $results, 'count' => count($results)];
    }

    /** @param array<int,array<string,mixed>> $products @return array<int,array<string,mixed>> */
    private static function items(array $products): array
    {
        $items = [];
        foreach ($products as $product) {
            $items[] = [
                'id' => (int) $product['D001_Id'],
                'code' => (string) $product['D001_Codigo_Produto'],
                'description' => (string) $product['D001_Descricao_Produto'],
                'unit' => self::nullableString($product['D037_Unidade'] ?? null),
                'source' => 'partner_reference',
            ];
        }
        return $items;
    }

    /** @param mixed $value */
    private static function nullableString($value): ?string
    {
        return $value === null ? null : (string) $value;
    }
}
