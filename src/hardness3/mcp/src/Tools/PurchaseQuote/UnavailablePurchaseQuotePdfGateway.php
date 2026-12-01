<?php

declare(strict_types=1);

namespace HardnessMcp\Tools\PurchaseQuote;

use HardnessMcp\Context\ExecutionContext;
use RuntimeException;

final class UnavailablePurchaseQuotePdfGateway implements PurchaseQuotePdfGatewayInterface
{
    public function generate(int $quoteId, ExecutionContext $context): array
    {
        throw new RuntimeException('purchase_quote_pdf_runtime_unavailable');
    }
}
