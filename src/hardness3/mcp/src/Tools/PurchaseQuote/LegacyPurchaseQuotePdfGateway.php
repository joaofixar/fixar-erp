<?php

declare(strict_types=1);

namespace HardnessMcp\Tools\PurchaseQuote;

use HardnessMcp\Context\ExecutionContext;
use HardnessMcp\Legacy\LegacyExecutionContextAdapter;
use HardnessMcp\Legacy\McpFrameworkBridge;
use HardnessMcp\Tenant\ResolvedTenantContext;

final class LegacyPurchaseQuotePdfGateway implements PurchaseQuotePdfGatewayInterface
{
    private LegacyExecutionContextAdapter $adapter;
    private McpFrameworkBridge $bridge;
    private ResolvedTenantContext $tenant;

    public function __construct(LegacyExecutionContextAdapter $adapter, McpFrameworkBridge $bridge, ResolvedTenantContext $tenant)
    {
        $this->adapter = $adapter;
        $this->bridge = $bridge;
        $this->tenant = $tenant;
    }

    public function generate(int $quoteId, ExecutionContext $context): array
    {
        $legacy = $this->adapter->adapt($context, $this->tenant, ['remote_ip' => $context->getTrustedRemoteIp()]);
        $webPath = $this->bridge->executeEst015GeneratePurchaseQuotePdf($legacy, $quoteId);
        return ['pdf_url' => rtrim($this->tenant->getRootUrl(), '/') . $webPath];
    }
}
