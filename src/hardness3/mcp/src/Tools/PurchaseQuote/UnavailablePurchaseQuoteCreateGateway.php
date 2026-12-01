<?php

declare(strict_types=1);

namespace HardnessMcp\Tools\PurchaseQuote;

use HardnessMcp\Context\ExecutionContext;
use RuntimeException;

final class UnavailablePurchaseQuoteCreateGateway implements PurchaseQuoteCreateGatewayInterface
{
    public function create(array $arguments, ExecutionContext $context): array { throw new RuntimeException('purchase_quote_unavailable'); }
}
