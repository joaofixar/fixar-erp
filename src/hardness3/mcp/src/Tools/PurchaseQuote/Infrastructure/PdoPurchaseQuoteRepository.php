<?php

declare(strict_types=1);

namespace HardnessMcp\Tools\PurchaseQuote\Infrastructure;

use HardnessMcp\Tools\PurchaseQuote\PurchaseQuoteRepositoryInterface;
use PDO;

final class PdoPurchaseQuoteRepository implements PurchaseQuoteRepositoryInterface
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findById(int $companyId, int $quoteId): ?array
    {
        $statement = $this->pdo->prepare('SELECT T218_Id,T218_C004_Id FROM T218 WHERE T218_Id=:quote_id AND T218_C004_Id=:company_id LIMIT 1');
        $statement->execute(['quote_id' => $quoteId, 'company_id' => $companyId]);
        $row = $statement->fetch();
        return is_array($row) ? $row : null;
    }
}
