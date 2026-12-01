<?php

declare(strict_types=1);

namespace HardnessMcp\Tools\PurchaseQuote;

use HardnessMcp\Context\ExecutionContext;

interface PurchaseQuotePdfGatewayInterface
{
    /** @return array{pdf_url:string} */
    public function generate(int $quoteId, ExecutionContext $context): array;
}
