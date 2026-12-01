<?php

declare(strict_types=1);
namespace HardnessMcp\Tools\Product\Prices;

final class PreparePricesInput
{
    public static function normalize(array $a): array
    {
        if (!preg_match('/\A[A-Za-z0-9_-]{1,128}\z/', $a['request_key'] ?? '')) {
            throw new \InvalidArgumentException('invalid_request_key');
        }
        $seen = [];
        foreach ($a['items'] as &$item) {
            if (isset($seen[$item['line']])) throw new \InvalidArgumentException('duplicate_line');
            $seen[$item['line']] = true;
            $item['code'] = trim($item['code']);
            if ($item['code'] === '') throw new \InvalidArgumentException('invalid_product_code');
            ksort($item['prices']);
            $item = ['line'=>$item['line'], 'code'=>$item['code'], 'prices'=>$item['prices']];
        }
        unset($item);
        usort($a['items'], static function ($x, $y) { return $x['line'] <=> $y['line']; });
        return ['request_key'=>$a['request_key'], 'origin'=>$a['origin'], 'items'=>$a['items']];
    }

    // Canonical decimal strings only; never cast prices to float or silently round.
    public static function decimal(?string $value): ?string
    {
        if ($value === null) return null;
        if (!preg_match('/\A([0-9]{1,10})(?:\.([0-9]{1,10}))?\z/', $value, $m)) {
            throw new \InvalidArgumentException('invalid_price');
        }
        return (ltrim($m[1], '0') ?: '0') . '.' . str_pad($m[2] ?? '', 10, '0');
    }

    // D009_Valor_Preco_Tabela is DECIMAL(14,5); reject values that would be rounded.
    public static function tableValue(?string $value): ?string
    {
        if ($value === null) return null;
        if (!preg_match('/\A[0-9]{1,9}(?:\.[0-9]{1,5})?\z/', $value)) {
            throw new \InvalidArgumentException('invalid_price');
        }
        return self::decimal($value);
    }

    // Accept spreadsheet decimal conventions only at the input boundary.
    // Stored snapshots and database values continue to use canonical decimals.
    public static function inputDecimal(string $value): string
    {
        return self::decimal(self::spreadsheetDecimal($value, 10, 10));
    }

    public static function inputTableValue(string $value): string
    {
        return self::tableValue(self::spreadsheetDecimal($value, 9, 5));
    }

    private static function spreadsheetDecimal(string $value, int $integerDigits, int $fractionDigits): string
    {
        $value = trim($value);
        if ($value === '' || preg_match('/\A[0-9.,]+\z/', $value) !== 1) {
            throw new \InvalidArgumentException('invalid_price');
        }
        $lastDot = strrpos($value, '.');
        $lastComma = strrpos($value, ',');
        if ($lastDot !== false && $lastComma !== false) {
            $decimalSeparator = $lastDot > $lastComma ? '.' : ',';
            $groupSeparator = $decimalSeparator === '.' ? ',' : '.';
            $position = max($lastDot, $lastComma);
            $whole = substr($value, 0, $position);
            $fraction = substr($value, $position + 1);
            $groupPattern = '/\A[0-9]{1,3}(?:' . preg_quote($groupSeparator, '/') . '[0-9]{3})+\z/';
            if (preg_match($groupPattern, $whole) !== 1) throw new \InvalidArgumentException('invalid_price');
            $whole = str_replace($groupSeparator, '', $whole);
        } elseif ($lastDot !== false || $lastComma !== false) {
            $separator = $lastDot !== false ? '.' : ',';
            if (substr_count($value, $separator) !== 1) throw new \InvalidArgumentException('invalid_price');
            [$whole, $fraction] = explode($separator, $value, 2);
        } else {
            $whole = $value;
            $fraction = null;
        }
        if (preg_match('/\A[0-9]{1,' . $integerDigits . '}\z/', $whole) !== 1 ||
            ($fraction !== null && preg_match('/\A[0-9]{1,' . $fractionDigits . '}\z/', $fraction) !== 1)) {
            throw new \InvalidArgumentException('invalid_price');
        }
        return $whole . ($fraction === null ? '' : '.' . $fraction);
    }
}
