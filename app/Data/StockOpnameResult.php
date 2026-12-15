<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\StockOpname;
use App\Models\StockTransaction;

readonly class StockOpnameResult
{
    public function __construct(
        public StockOpname $opname,
        public ?StockTransaction $transaction,
        public bool $wasDuplicate,
        public int $newCurrentStock,
    ) {
    }
}
