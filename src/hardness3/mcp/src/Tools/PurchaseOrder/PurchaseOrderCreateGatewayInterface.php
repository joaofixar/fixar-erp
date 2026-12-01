<?php

declare(strict_types=1);

namespace HardnessMcp\Tools\PurchaseOrder;

use HardnessMcp\Context\ExecutionContext;

interface PurchaseOrderCreateGatewayInterface
{
    /** @param array<string,mixed> $arguments @return array{success:bool,order_id:int,items_count:int,product_total?:float,ipi_total?:float,total_amount?:float} */
    public function create(array $arguments, ExecutionContext $context): array;
}
