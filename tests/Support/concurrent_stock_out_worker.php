<?php

declare(strict_types=1);

use App\Models\User;
use App\Services\StockLedgerService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../../vendor/autoload.php';

$dbPath = $argv[1] ?? '';
$itemId = (int) ($argv[2] ?? 0);
$userId = (int) ($argv[3] ?? 0);
$idempotencyKey = $argv[4] ?? '';
$startAtMicro = (float) ($argv[5] ?? 0.0);

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

config([
    'database.default' => 'sqlite',
    'database.connections.sqlite.database' => $dbPath,
]);
DB::purge('sqlite');
DB::reconnect('sqlite');

$nowMicro = microtime(true);
if ($startAtMicro > $nowMicro) {
    usleep((int) (($startAtMicro - $nowMicro) * 1_000_000));
}

try {
    /** @var User $user */
    $user = User::query()->findOrFail($userId);

    /** @var StockLedgerService $ledger */
    $ledger = $app->make(StockLedgerService::class);

    $result = $ledger->recordStockOut([
        'item_id' => $itemId,
        'transaction_date' => now()->toDateString(),
        'quantity' => 1,
        'destination' => 'Pembeli Terakhir Bersamaan',
        'notes' => 'Uji concurrency 2 petugas',
        'idempotency_key' => $idempotencyKey,
    ], $user);

    echo 'SUCCESS:'.$result->transaction->transaction_code.PHP_EOL;
    exit(0);
} catch (ValidationException $e) {
    echo 'FAILED:'.implode(' ', $e->validator->errors()->all()).PHP_EOL;
    exit(1);
} catch (Throwable $e) {
    echo 'ERROR:'.$e->getMessage().PHP_EOL;
    exit(2);
}
