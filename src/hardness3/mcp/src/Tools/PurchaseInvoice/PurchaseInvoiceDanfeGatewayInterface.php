<?php
declare(strict_types=1);
namespace HardnessMcp\Tools\PurchaseInvoice;
use HardnessMcp\Context\ExecutionContext;
interface PurchaseInvoiceDanfeGatewayInterface { /** @return array{pdf_url:string} */ public function generate(int $invoiceId, ExecutionContext $context): array; }
