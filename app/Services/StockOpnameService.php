<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\StockOpnameResult;
use App\Models\Item;
use App\Models\StockOpname;
use App\Models\StockTransaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockOpnameService
{
    public function __construct(
        private readonly StockLedgerService $stockLedgerService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @param  array{item_id: int|string, opname_date: string, physical_stock: int|string, notes: string, idempotency_key: string}  $data
     */
    public function recordOpname(array $data, User $user): StockOpnameResult
    {
        $itemId = (int) $data['item_id'];
        $opnameDate = (string) $data['opname_date'];
        $physicalStock = (int) $data['physical_stock'];
        $notes = trim((string) $data['notes']);
        $idempotencyKey = trim((string) $data['idempotency_key']);

        try {
            $result = $this->stockLedgerService->runAtomicLock(function () use ($itemId, $opnameDate, $physicalStock, $notes, $idempotencyKey, $user): StockOpnameResult {
                $existing = StockOpname::query()
                    ->with(['item', 'transaction'])
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();

                if ($existing !== null) {
                    return new StockOpnameResult(
                        $existing,
                        $existing->transaction,
                        true,
                        (int) $existing->item->current_stock,
                    );
                }

                $itemQuery = Item::query()->whereKey($itemId);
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
                        'item_id' => 'Barang sedang nonaktif dan tidak dapat dilakukan stock opname.',
                    ]);
                }

                $systemStock = $this->stockLedgerService->computeBalanceAsOf($item->id, $opnameDate);
                $difference = $physicalStock - $systemStock;

                $newTotalStock = (int) $item->current_stock;
                if ($difference !== 0) {
                    $newTotalStock = $this->stockLedgerService->assertNoNegativeHistory(
                        $item->id,
                        $opnameDate,
                        $difference,
                        $item->unit,
                    );
                }

                $opname = StockOpname::query()->create([
                    'opname_code' => $this->generateOpnameCode($opnameDate),
                    'item_id' => $item->id,
                    'user_id' => $user->id,
                    'opname_date' => $opnameDate,
                    'system_stock' => $systemStock,
                    'physical_stock' => $physicalStock,
                    'difference' => $difference,
                    'notes' => $notes,
                    'idempotency_key' => $idempotencyKey,
                    'created_at' => now(),
                ]);

                $transaction = null;
                if ($difference !== 0) {
                    $direction = $difference > 0
                        ? StockTransaction::DIRECTION_IN
                        : StockTransaction::DIRECTION_OUT;

                    $type = $difference > 0
                        ? StockTransaction::TYPE_OPNAME_IN
                        : StockTransaction::TYPE_OPNAME_OUT;

                    $absDiff = abs($difference);

                    $transaction = StockTransaction::query()->create([
                        'transaction_code' => $this->stockLedgerService->generateTransactionCode('OPN', $opnameDate),
                        'item_id' => $item->id,
                        'user_id' => $user->id,
                        'type' => $type,
                        'direction' => $direction,
                        'quantity' => $absDiff,
                        'signed_quantity' => $difference,
                        'transaction_date' => $opnameDate,
                        'supplier_name' => null,
                        'destination' => null,
                        'notes' => sprintf('Penyesuaian Stock Opname %s: %s', $opname->opname_code, $notes),
                        'reference_transaction_id' => null,
                        'stock_opname_id' => $opname->id,
                        'idempotency_key' => 'opn-tx-'.$idempotencyKey,
                        'created_at' => now(),
                    ]);

                    $item->current_stock = $newTotalStock;
                    $item->save();
                }

                return new StockOpnameResult($opname, $transaction, false, $newTotalStock);
            });
        } catch (UniqueConstraintViolationException $e) {
            $existing = StockOpname::query()
                ->with(['item', 'transaction'])
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing !== null) {
                return new StockOpnameResult(
                    $existing,
                    $existing->transaction,
                    true,
                    (int) $existing->item->current_stock,
                );
            }

            throw $e;
        }

        if (! $result->wasDuplicate) {
            $opname = $result->opname->loadMissing('item');

            $this->auditLogService->record(
                $user,
                'stock_opname',
                sprintf(
                    'Stock Opname %s untuk %s (%s): sistem %d, fisik %d, selisih %+d %s.',
                    $opname->opname_code,
                    $opname->item->name,
                    $opname->opname_date->format('d/m/Y'),
                    $opname->system_stock,
                    $opname->physical_stock,
                    $opname->difference,
                    $opname->item->unit,
                ),
                StockOpname::class,
                $opname->id,
            );
        }

        return $result;
    }

    private function generateOpnameCode(string $date): string
    {
        $datePart = Carbon::parse($date)->format('Ymd');
        $basePrefix = "OPN-{$datePart}-";

        $lastCode = StockOpname::query()
            ->where('opname_code', 'like', $basePrefix.'%')
            ->orderByDesc('opname_code')
            ->value('opname_code');

        $nextNumber = 1;
        if (is_string($lastCode) && preg_match('/^'.preg_quote($basePrefix, '/').'(\d+)$/', $lastCode, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        do {
            $candidate = $basePrefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $exists = StockOpname::query()->where('opname_code', $candidate)->exists();
            if ($exists) {
                $nextNumber++;
            }
        } while ($exists);

        return $candidate;
    }
}
