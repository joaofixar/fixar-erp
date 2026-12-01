<?php

declare(strict_types=1);

namespace HardnessMcp\Tools\PurchaseQuote;

use HardnessMcp\Tools\Catalog\ToolModuleInterface;
use HardnessMcp\Tools\ToolInterface;

final class PurchaseQuoteToolsModule implements ToolModuleInterface
{
    private PurchaseQuoteCreateGatewayInterface $gateway;
    private ?PurchaseQuotePdfGatewayInterface $pdfGateway;
    private ?PurchaseQuoteRepositoryInterface $repository;
    public function __construct(PurchaseQuoteCreateGatewayInterface $gateway, ?PurchaseQuotePdfGatewayInterface $pdfGateway = null, ?PurchaseQuoteRepositoryInterface $repository = null) { $this->gateway = $gateway; $this->pdfGateway = $pdfGateway; $this->repository = $repository; }
    /** @return ToolInterface[] */
    public function tools(): array { $tools = [new PurchaseQuoteCreateTool($this->gateway)]; if ($this->pdfGateway !== null && $this->repository !== null) { $tools[] = new PurchaseQuotePdfLinkTool($this->repository, $this->pdfGateway); } return $tools; }
}
