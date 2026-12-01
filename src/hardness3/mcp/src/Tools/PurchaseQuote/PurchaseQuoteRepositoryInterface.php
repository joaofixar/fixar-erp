<?php

declare(strict_types=1);

namespace HardnessMcp\Tools\PurchaseQuote;

interface PurchaseQuoteRepositoryInterface
{
    /** @return array<string,mixed>|null */
    public function findById(int $companyId, int $quoteId): ?array;
}
