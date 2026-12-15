<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\StockTransaction;

readonly class StockMutationResult
{
    public function __construct(
        public StockTransaction $transaction,
        public bool $wasDuplicate,
        public int $newCurrentStock,
    ) {
    }
}
