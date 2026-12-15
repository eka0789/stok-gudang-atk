<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Item;
use App\Models\StockOpname;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class IdempotencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_duplicate_stock_in_submission_with_same_key_records_only_once(): void
    {
        $staff = User::factory()->create();
        $item = Item::query()->create([
            'code' => 'ATK-ID-1',
            'name' => 'Amplop Putih',
            'unit' => 'box',
            'min_stock' => 5,
        ]);

        $key = (string) Str::uuid();
        $payload = [
            'item_id' => $item->id,
            'transaction_date' => now()->toDateString(),
            'quantity' => 12,
            'supplier_name' => 'Toko Jaya',
            'idempotency_key' => $key,
        ];

        $this->actingAs($staff)->post('/stock-in', $payload)->assertRedirect('/stock-in');
        $this->actingAs($staff)->post('/stock-in', $payload)->assertRedirect('/stock-in');
        $this->actingAs($staff)->post('/stock-in', $payload)->assertRedirect('/stock-in');

        $this->assertSame(12, $item->fresh()->current_stock);
        $this->assertSame(1, StockTransaction::query()->where('idempotency_key', $key)->count());
    }

    public function test_duplicate_stock_out_submission_with_same_key_records_only_once(): void
    {
        $staff = User::factory()->create();
        $item = Item::query()->create([
            'code' => 'ATK-ID-2',
            'name' => 'Map Kancing',
            'unit' => 'pcs',
            'min_stock' => 5,
        ]);

        $this->actingAs($staff)->post('/stock-in', [
            'item_id' => $item->id,
            'transaction_date' => now()->toDateString(),
            'quantity' => 20,
            'supplier_name' => 'Toko Jaya',
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $outKey = (string) Str::uuid();
        $outPayload = [
            'item_id' => $item->id,
            'transaction_date' => now()->toDateString(),
            'quantity' => 7,
            'destination' => 'Penjualan Counter',
            'idempotency_key' => $outKey,
        ];

        $this->actingAs($staff)->post('/stock-out', $outPayload)->assertRedirect('/stock-out');
        $this->actingAs($staff)->post('/stock-out', $outPayload)->assertRedirect('/stock-out');

        $this->assertSame(13, $item->fresh()->current_stock);
        $this->assertSame(1, StockTransaction::query()->where('idempotency_key', $outKey)->count());
    }

    public function test_duplicate_correction_and_opname_submissions_record_only_once(): void
    {
        $staff = User::factory()->create();
        $item = Item::query()->create([
            'code' => 'ATK-ID-3',
            'name' => 'Lem Stick',
            'unit' => 'pcs',
            'min_stock' => 5,
        ]);

        $this->actingAs($staff)->post('/stock-in', [
            'item_id' => $item->id,
            'transaction_date' => now()->toDateString(),
            'quantity' => 10,
            'supplier_name' => 'Toko Jaya',
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $tx = StockTransaction::query()->firstOrFail();
        $corrKey = (string) Str::uuid();
        $corrPayload = [
            'reference_transaction_id' => $tx->id,
            'direction' => 'in',
            'quantity' => 2,
            'transaction_date' => now()->toDateString(),
            'notes' => 'Tambahan bonus 2 pcs dari supplier',
            'idempotency_key' => $corrKey,
        ];

        $this->actingAs($staff)->post('/transactions/correction', $corrPayload)->assertRedirect();
        $this->actingAs($staff)->post('/transactions/correction', $corrPayload)->assertRedirect();

        $this->assertSame(12, $item->fresh()->current_stock);
        $this->assertSame(1, StockTransaction::query()->where('idempotency_key', $corrKey)->count());

        $opnKey = (string) Str::uuid();
        $opnPayload = [
            'item_id' => $item->id,
            'opname_date' => now()->toDateString(),
            'physical_stock' => 9,
            'notes' => 'Opname akhir minggu',
            'idempotency_key' => $opnKey,
        ];

        $this->actingAs($staff)->post('/stock-opname', $opnPayload)->assertRedirect('/stock-opname');
        $this->actingAs($staff)->post('/stock-opname', $opnPayload)->assertRedirect('/stock-opname');

        $this->assertSame(9, $item->fresh()->current_stock);
        $this->assertSame(1, StockOpname::query()->where('idempotency_key', $opnKey)->count());
    }
}
