<?php
declare(strict_types=1);
namespace HardnessMcp\Tools\PurchaseInvoice;
use HardnessMcp\Context\ExecutionContext;use HardnessMcp\Legacy\LegacyExecutionContextAdapter;use HardnessMcp\Legacy\McpFrameworkBridge;use HardnessMcp\Tenant\ResolvedTenantContext;
final class LegacyPurchaseInvoiceDanfeGateway implements PurchaseInvoiceDanfeGatewayInterface
{
    private LegacyExecutionContextAdapter $adapter;private McpFrameworkBridge $bridge;private ResolvedTenantContext $tenant;
    public function __construct(LegacyExecutionContextAdapter $adapter,McpFrameworkBridge $bridge,ResolvedTenantContext $tenant){$this->adapter=$adapter;$this->bridge=$bridge;$this->tenant=$tenant;}
    public function generate(int $invoiceId,ExecutionContext $context):array{$legacy=$this->adapter->adapt($context,$this->tenant,['remote_ip'=>$context->getTrustedRemoteIp()]);return ['pdf_url'=>rtrim($this->tenant->getRootUrl(),'/').$this->bridge->executeEst004GeneratePurchaseInvoiceDanfe($legacy,$invoiceId)];}
}
