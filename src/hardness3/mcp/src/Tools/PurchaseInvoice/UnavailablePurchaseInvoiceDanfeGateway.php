<?php
declare(strict_types=1);
namespace HardnessMcp\Tools\PurchaseInvoice;
use HardnessMcp\Context\ExecutionContext;
final class UnavailablePurchaseInvoiceDanfeGateway implements PurchaseInvoiceDanfeGatewayInterface { public function generate(int $invoiceId, ExecutionContext $context): array { throw new \RuntimeException('purchase_invoice_danfe_unavailable'); } }
