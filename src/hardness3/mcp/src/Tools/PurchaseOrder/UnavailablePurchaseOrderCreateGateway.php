<?php

declare(strict_types=1);

namespace HardnessMcp\Tools\PurchaseOrder;

use HardnessMcp\Context\ExecutionContext;
use RuntimeException;

final class UnavailablePurchaseOrderCreateGateway implements PurchaseOrderCreateGatewayInterface
{
    public function create(array $arguments, ExecutionContext $context): array
    {
        throw new RuntimeException('purchase_order_unavailable');
    }
}
