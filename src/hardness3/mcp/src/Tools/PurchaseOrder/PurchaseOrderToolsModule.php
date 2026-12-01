<?php

declare(strict_types=1);

namespace HardnessMcp\Tools\PurchaseOrder;

use HardnessMcp\Tools\Catalog\ToolModuleInterface;
use HardnessMcp\Tools\ToolInterface;

final class PurchaseOrderToolsModule implements ToolModuleInterface
{
    private PurchaseOrderCreateGatewayInterface $gateway;

    public function __construct(PurchaseOrderCreateGatewayInterface $gateway)
    {
        $this->gateway = $gateway;
    }

    /** @return ToolInterface[] */
    public function tools(): array
    {
        return [new PurchaseOrderCreateTool($this->gateway)];
    }
}
