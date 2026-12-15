<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Item;
use App\Models\StockTransaction;
use App\Models\User;
use App\Services\StockLedgerService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ConcurrencyStockOutTest extends TestCase
{
    public function test_two_staff_withdrawing_last_unit_simultaneously_allows_only_one(): void
    {
        $testingDir = storage_path('framework/testing');
        if (! is_dir($testingDir)) {
            mkdir($testingDir, 0777, true);
        }

        $dbPath = $testingDir.DIRECTORY_SEPARATOR.'concurrency_'.Str::random(8).'.sqlite';
        touch($dbPath);

        $originalDefault = config('database.default');
        $originalSqliteDb = config('database.connections.sqlite.database');

        try {
            config([
                'database.default' => 'sqlite',
                'database.connections.sqlite.database' => $dbPath,
            ]);
            DB::purge('sqlite');
            DB::reconnect('sqlite');

            Artisan::call('migrate:fresh', ['--force' => true]);

            $budi = new User([
                'name' => 'Budi',
                'email' => 'budi.conc@tokoatk.id',
                'password' => Hash::make('password123'),
            ]);
            $budi->role = User::ROLE_STAFF;
            $budi->is_active = true;
            $budi->save();

            $siti = new User([
                'name' => 'Siti',
                'email' => 'siti.conc@tokoatk.id',
                'password' => Hash::make('password123'),
            ]);
            $siti->role = User::ROLE_STAFF;
            $siti->is_active = true;
            $siti->save();

            $item = Item::query()->create([
                'code' => 'ATK-LAST-1',
                'name' => 'Barang Stok Terakhir',
                'unit' => 'pcs',
                'min_stock' => 2,
                'is_active' => true,
            ]);

            /** @var StockLedgerService $ledger */
            $ledger = app(StockLedgerService::class);
            $ledger->recordStockIn([
                'item_id' => $item->id,
                'transaction_date' => now()->toDateString(),
                'quantity' => 1,
                'supplier_name' => 'PT Uji Konkurensi',
                'idempotency_key' => (string) Str::uuid(),
            ], $budi);

            $this->assertSame(1, $item->fresh()->current_stock);

            // Disconnect parent SQLite handle cleanly before launching parallel child processes
            DB::disconnect('sqlite');

            $workerScript = base_path('tests/Support/concurrent_stock_out_worker.php');
            $startAt = (string) (microtime(true) + 0.50);

            $processA = new Process([
                PHP_BINARY,
                $workerScript,
                $dbPath,
                (string) $item->id,
                (string) $budi->id,
                'conc-a-'.Str::uuid(),
                $startAt,
            ], base_path());

            $processB = new Process([
                PHP_BINARY,
                $workerScript,
                $dbPath,
                (string) $item->id,
                (string) $siti->id,
                'conc-b-'.Str::uuid(),
                $startAt,
            ], base_path());

            $processA->start();
            $processB->start();

            $processA->wait();
            $processB->wait();

            $outputs = [
                trim($processA->getOutput()),
                trim($processB->getOutput()),
            ];

            $successCount = count(array_filter($outputs, fn (string $out): bool => str_starts_with($out, 'SUCCESS:')));
            $failedCount = count(array_filter($outputs, fn (string $out): bool => str_starts_with($out, 'FAILED:')));

            $this->assertSame(
                1,
                $successCount,
                'Exactly 1 concurrent stock-out must succeed. Outputs: '.implode(' | ', $outputs)
            );
            $this->assertSame(
                1,
                $failedCount,
                'Exactly 1 concurrent stock-out must be rejected. Outputs: '.implode(' | ', $outputs)
            );

            DB::reconnect('sqlite');

            $this->assertSame(0, $item->fresh()->current_stock);
            $this->assertSame(
                1,
                StockTransaction::query()->where('item_id', $item->id)->where('type', StockTransaction::TYPE_OUT)->count()
            );
        } finally {
            DB::disconnect('sqlite');
            config([
                'database.default' => $originalDefault,
                'database.connections.sqlite.database' => $originalSqliteDb,
            ]);
            DB::purge('sqlite');

            foreach ([$dbPath, $dbPath.'-wal', $dbPath.'-shm'] as $file) {
                if (file_exists($file)) {
                    @unlink($file);
                }
            }
        }
    }
}
