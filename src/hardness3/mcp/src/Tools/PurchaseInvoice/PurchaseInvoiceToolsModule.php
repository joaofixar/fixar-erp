<?php
declare(strict_types=1);
namespace HardnessMcp\Tools\PurchaseInvoice;
use HardnessMcp\Tools\Catalog\ToolModuleInterface;use HardnessMcp\Tools\ToolInterface;
final class PurchaseInvoiceToolsModule implements ToolModuleInterface
{
    private PurchaseInvoiceRepositoryInterface $repository;private PurchaseInvoiceDanfeGatewayInterface $danfe;
    public function __construct(PurchaseInvoiceRepositoryInterface $repository,PurchaseInvoiceDanfeGatewayInterface $danfe){$this->repository=$repository;$this->danfe=$danfe;}
    /** @return ToolInterface[] */ public function tools():array{return [new PurchaseInvoiceSearchTool($this->repository),new PurchaseInvoiceGetTool($this->repository),new PurchaseInvoiceDanfeLinkTool($this->repository,$this->danfe)];}
}
