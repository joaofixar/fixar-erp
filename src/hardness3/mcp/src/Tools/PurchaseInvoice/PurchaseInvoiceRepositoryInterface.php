<?php
declare(strict_types=1);
namespace HardnessMcp\Tools\PurchaseInvoice;
interface PurchaseInvoiceRepositoryInterface
{
    /** @param array<string,mixed> $filters @return array<int,array<string,mixed>> */
    public function search(int $companyId, array $filters, int $limit): array;
    /** @return array<string,mixed>|null */
    public function findById(int $companyId, int $invoiceId): ?array;
}
