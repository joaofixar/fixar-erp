<?php

declare(strict_types=1);

namespace HardnessMcp\Tools\PurchaseQuote;

use HardnessMcp\Context\ExecutionContext;

interface PurchaseQuoteCreateGatewayInterface
{
    /** @param array<string,mixed> $arguments @return array{success:bool,quote_id:int,items_count:int,product_total?:float,ipi_total?:float,total_amount?:float} */
    public function create(array $arguments, ExecutionContext $context): array;
}
