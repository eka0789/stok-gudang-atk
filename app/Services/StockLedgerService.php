<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\StockMutationResult;
use App\Models\Item;
use App\Models\StockTransaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockLedgerService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @param  array{item_id: int|string, transaction_date: string, quantity: int|string, supplier_name: string, notes?: string|null, idempotency_key: string}  $data
     */
    public function recordStockIn(array $data, User $user): StockMutationResult
    {
        return $this->recordMutation([
            'item_id' => (int) $data['item_id'],
            'type' => StockTransaction::TYPE_IN,
            'direction' => StockTransaction::DIRECTION_IN,
            'quantity' => (int) $data['quantity'],
            'transaction_date' => (string) $data['transaction_date'],
            'supplier_name' => trim((string) $data['supplier_name']),
            'destination' => null,
            'notes' => isset($data['notes']) && trim((string) $data['notes']) !== '' ? trim((string) $data['notes']) : null,
            'reference_transaction_id' => null,
            'stock_opname_id' => null,
            'idempotency_key' => trim((string) $data['idempotency_key']),
        ], $user, 'IN', 'stock_in');
    }

    /**
     * @param  array{item_id: int|string, transaction_date: string, quantity: int|string, destination: string, notes?: string|null, idempotency_key: string}  $data
     */
    public function recordStockOut(array $data, User $user): StockMutationResult
    {
        return $this->recordMutation([
            'item_id' => (int) $data['item_id'],
            'type' => StockTransaction::TYPE_OUT,
            'direction' => StockTransaction::DIRECTION_OUT,
            'quantity' => (int) $data['quantity'],
            'transaction_date' => (string) $data['transaction_date'],
            'supplier_name' => null,
            'destination' => trim((string) $data['destination']),
            'notes' => isset($data['notes']) && trim((string) $data['notes']) !== '' ? trim((string) $data['notes']) : null,
            'reference_transaction_id' => null,
            'stock_opname_id' => null,
            'idempotency_key' => trim((string) $data['idempotency_key']),
        ], $user, 'OUT', 'stock_out');
    }

    /**
     * @param  array{reference_transaction_id: int|string, direction: string, quantity: int|string, transaction_date: string, notes: string, idempotency_key: string}  $data
     */
    public function recordCorrection(array $data, User $user): StockMutationResult
    {
        $reference = StockTransaction::query()->find((int) $data['reference_transaction_id']);

        if (! $reference) {
            throw ValidationException::withMessages([
                'reference_transaction_id' => 'Transaksi asal yang akan dikoreksi tidak ditemukan.',
            ]);
        }

        $direction = (string) $data['direction'];
        if (! in_array($direction, [StockTransaction::DIRECTION_IN, StockTransaction::DIRECTION_OUT], true)) {
            throw ValidationException::withMessages([
                'direction' => 'Arah koreksi harus berupa penambahan (+) atau pengurangan (-).',
            ]);
        }

        $type = $direction === StockTransaction::DIRECTION_IN
            ? StockTransaction::TYPE_CORRECTION_IN
            : StockTransaction::TYPE_CORRECTION_OUT;

        return $this->recordMutation([
            'item_id' => (int) $reference->item_id,
            'type' => $type,
            'direction' => $direction,
            'quantity' => (int) $data['quantity'],
            'transaction_date' => (string) $data['transaction_date'],
            'supplier_name' => null,
            'destination' => null,
            'notes' => trim((string) $data['notes']),
            'reference_transaction_id' => (int) $reference->id,
            'stock_opname_id' => null,
            'idempotency_key' => trim((string) $data['idempotency_key']),
        ], $user, 'KOR', 'stock_correction');
    }

    public function computeBalanceAsOf(int $itemId, string $date): int
    {
        return (int) StockTransaction::query()
            ->where('item_id', $itemId)
            ->whereDate('transaction_date', '<=', $date)
            ->sum('signed_quantity');
    }

    /**
     * Validates that inserting a transaction with $signedDelta on $transactionDate
     * does not cause running stock balance to go below zero on $transactionDate
     * or on any subsequent date in chronological ledger history.
     *
     * Returns the resulting latest total stock balance.
     */
    public function assertNoNegativeHistory(int $itemId, string $transactionDate, int $signedDelta, string $unit): int
    {
        $balanceUpToDate = $this->computeBalanceAsOf($itemId, $transactionDate);
        $running = $balanceUpToDate + $signedDelta;

        if ($running < 0) {
            $requestedQty = abs($signedDelta);
            $formattedDate = Carbon::parse($transactionDate)->format('d/m/Y');

            throw ValidationException::withMessages([
                'quantity' => sprintf(
                    'Stok tidak mencukupi pada tanggal %s. Saldo tersedia: %d %s, jumlah diminta: %d %s.',
                    $formattedDate,
                    $balanceUpToDate,
                    $unit,
                    $requestedQty,
                    $unit,
                ),
            ]);
        }

        $subsequentTransactions = StockTransaction::query()
            ->where('item_id', $itemId)
            ->whereDate('transaction_date', '>', $transactionDate)
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get(['id', 'transaction_code', 'transaction_date', 'signed_quantity']);

        foreach ($subsequentTransactions as $tx) {
            $running += (int) $tx->signed_quantity;

            if ($running < 0) {
                throw ValidationException::withMessages([
                    'quantity' => sprintf(
                        'Transaksi tanggal mundur ditolak karena akan menyebabkan saldo minus (%d %s) pada tanggal %s (transaksi %s).',
                        $running,
                        $unit,
                        $tx->transaction_date->format('d/m/Y'),
                        $tx->transaction_code,
                    ),
                ]);
            }
        }

        return $running;
    }

    /**
     * Executes callback inside an exclusive write lock suitable for both SQLite (BEGIN IMMEDIATE)
     * and MySQL/PostgreSQL (DB::transaction + row-level lockForUpdate).
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function runAtomicLock(callable $callback): mixed
    {
        $connection = DB::connection();

        if ($connection->getDriverName() === 'sqlite' && $connection->transactionLevel() === 0) {
            $maxAttempts = 12;

            for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
                $inManualTx = false;

                try {
                    $connection->statement('PRAGMA busy_timeout = 5000');
                    $connection->statement('BEGIN IMMEDIATE');
                    $inManualTx = true;

                    $result = $callback();

                    $connection->statement('COMMIT');

                    return $result;
                } catch (QueryException $e) {
                    if ($inManualTx) {
                        try {
                            $connection->statement('ROLLBACK');
                        } catch (\Throwable) {
                        }
                    }

                    if ($this->isSqliteBusyException($e) && $attempt < $maxAttempts) {
                        usleep(random_int(15000, 60000));

                        continue;
                    }

                    throw $e;
                } catch (\Throwable $e) {
                    if ($inManualTx) {
                        try {
                            $connection->statement('ROLLBACK');
                        } catch (\Throwable) {
                        }
                    }

                    throw $e;
                }
            }
        }

        return DB::transaction($callback, 5);
    }

    public function generateTransactionCode(string $prefix, string $date): string
    {
        $datePart = Carbon::parse($date)->format('Ymd');
        $basePrefix = "{$prefix}-{$datePart}-";

        $lastCode = StockTransaction::query()
            ->where('transaction_code', 'like', $basePrefix.'%')
            ->orderByDesc('transaction_code')
            ->value('transaction_code');

        $nextNumber = 1;

        if (is_string($lastCode) && preg_match('/^'.preg_quote($basePrefix, '/').'(\d+)$/', $lastCode, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        do {
            $candidate = $basePrefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $exists = StockTransaction::query()->where('transaction_code', $candidate)->exists();
            if ($exists) {
                $nextNumber++;
            }
        } while ($exists);

        return $candidate;
    }

    /**
     * @param  array{
     *     item_id: int,
     *     type: string,
     *     direction: string,
     *     quantity: int,
     *     transaction_date: string,
     *     supplier_name: string|null,
     *     destination: string|null,
     *     notes: string|null,
     *     reference_transaction_id: int|null,
     *     stock_opname_id: int|null,
     *     idempotency_key: string
     * }  $payload
     */
    protected function recordMutation(array $payload, User $user, string $codePrefix, string $auditAction): StockMutationResult
    {
        if ($payload['quantity'] <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Jumlah barang harus lebih dari 0.',
            ]);
        }

        try {
            $result = $this->runAtomicLock(function () use ($payload, $user, $codePrefix): StockMutationResult {
                $existing = StockTransaction::query()
                    ->with('item')
                    ->where('idempotency_key', $payload['idempotency_key'])
                    ->first();

                if ($existing !== null) {
                    return new StockMutationResult(
                        $existing,
                        true,
                        (int) $existing->item->current_stock,
                    );
                }

                $itemQuery = Item::query()->whereKey($payload['item_id']);
                if (DB::connection()->getDriverName() !== 'sqlite') {
                    $itemQuery->lockForUpdate();
                }

                $item = $itemQuery->first();
                if (! $item) {
                    throw ValidationException::withMessages([
                        'item_id' => 'Barang tidak ditemukan.',
                    ]);
                }

                if (! $item->is_active) {
                    throw ValidationException::withMessages([
                        'item_id' => 'Barang sedang nonaktif dan tidak dapat menerima transaksi baru.',
                    ]);
                }

                $signedQuantity = $payload['direction'] === StockTransaction::DIRECTION_IN
                    ? $payload['quantity']
                    : -$payload['quantity'];

                $newTotalStock = $this->assertNoNegativeHistory(
                    $item->id,
                    $payload['transaction_date'],
                    $signedQuantity,
                    $item->unit,
                );

                $transaction = StockTransaction::query()->create([
                    'transaction_code' => $this->generateTransactionCode($codePrefix, $payload['transaction_date']),
                    'item_id' => $item->id,
                    'user_id' => $user->id,
                    'type' => $payload['type'],
                    'direction' => $payload['direction'],
                    'quantity' => $payload['quantity'],
                    'signed_quantity' => $signedQuantity,
                    'transaction_date' => $payload['transaction_date'],
                    'supplier_name' => $payload['supplier_name'],
                    'destination' => $payload['destination'],
                    'notes' => $payload['notes'],
                    'reference_transaction_id' => $payload['reference_transaction_id'],
                    'stock_opname_id' => $payload['stock_opname_id'],
                    'idempotency_key' => $payload['idempotency_key'],
                    'created_at' => now(),
                ]);

                $item->current_stock = $newTotalStock;
                $item->save();

                return new StockMutationResult($transaction, false, $newTotalStock);
            });
        } catch (UniqueConstraintViolationException $e) {
            $existing = StockTransaction::query()
                ->with('item')
                ->where('idempotency_key', $payload['idempotency_key'])
                ->first();

            if ($existing !== null) {
                return new StockMutationResult(
                    $existing,
                    true,
                    (int) $existing->item->current_stock,
                );
            }

            throw $e;
        }

        if (! $result->wasDuplicate) {
            $tx = $result->transaction->loadMissing('item');

            $this->auditLogService->record(
                $user,
                $auditAction,
                sprintf(
                    '%s %s: %d %s (%s). Saldo akhir: %d %s.',
                    $tx->typeLabel(),
                    $tx->item->name,
                    $tx->quantity,
                    $tx->item->unit,
                    $tx->transaction_code,
                    $result->newCurrentStock,
                    $tx->item->unit,
                ),
                StockTransaction::class,
                $tx->id,
            );
        }

        return $result;
    }

    private function isSqliteBusyException(QueryException $e): bool
    {
        $message = mb_strtolower($e->getMessage());

        return str_contains($message, 'database is locked')
            || str_contains($message, 'database table is locked')
            || str_contains($message, 'busy');
    }
}
