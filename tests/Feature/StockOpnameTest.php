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

class StockOpnameTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_opname_handles_surplus_deficit_and_exact_match(): void
    {
        $staff = User::factory()->create();
        $item = Item::query()->create([
            'code' => 'ATK-OPN-1',
            'name' => 'Pensil 2B',
            'unit' => 'lusin',
            'min_stock' => 5,
        ]);

        $this->actingAs($staff)->post('/stock-in', [
            'item_id' => $item->id,
            'transaction_date' => now()->subDays(5)->toDateString(),
            'quantity' => 20,
            'supplier_name' => 'CV Pensil',
            'idempotency_key' => (string) Str::uuid(),
        ]);

        // Surplus: physical 23 vs system 20 -> opname_in +3
        $this->actingAs($staff)->post('/stock-opname', [
            'item_id' => $item->id,
            'opname_date' => now()->subDays(3)->toDateString(),
            'physical_stock' => 23,
            'notes' => 'Ditemukan 3 lusin di rak atas',
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect('/stock-opname');

        $this->assertSame(23, $item->fresh()->current_stock);
        $this->assertDatabaseHas('stock_transactions', [
            'item_id' => $item->id,
            'type' => StockTransaction::TYPE_OPNAME_IN,
            'quantity' => 3,
        ]);

        // Deficit: physical 19 vs system 23 -> opname_out -4
        $this->actingAs($staff)->post('/stock-opname', [
            'item_id' => $item->id,
            'opname_date' => now()->subDays(2)->toDateString(),
            'physical_stock' => 19,
            'notes' => '4 lusin rusak terkena air',
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect('/stock-opname');

        $this->assertSame(19, $item->fresh()->current_stock);
        $this->assertDatabaseHas('stock_transactions', [
            'item_id' => $item->id,
            'type' => StockTransaction::TYPE_OPNAME_OUT,
            'quantity' => 4,
        ]);

        $txCountBeforeMatch = StockTransaction::query()->where('item_id', $item->id)->count();

        // Exact match: physical 19 vs system 19 -> opname saved, NO new StockTransaction
        $this->actingAs($staff)->post('/stock-opname', [
            'item_id' => $item->id,
            'opname_date' => now()->toDateString(),
            'physical_stock' => 19,
            'notes' => 'Cek ulang sesuai saldo sistem',
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect('/stock-opname');

        $this->assertSame(19, $item->fresh()->current_stock);
        $this->assertSame($txCountBeforeMatch, StockTransaction::query()->where('item_id', $item->id)->count());
        $this->assertSame(3, StockOpname::query()->where('item_id', $item->id)->count());
    }

    public function test_backdated_opname_causing_future_negative_is_rejected(): void
    {
        $staff = User::factory()->create();
        $item = Item::query()->create([
            'code' => 'ATK-OPN-2',
            'name' => 'Penghapus Karet',
            'unit' => 'box',
            'min_stock' => 4,
        ]);

        $day1 = now()->subDays(6)->toDateString();
        $day3 = now()->subDays(4)->toDateString();
        $day5 = now()->subDays(2)->toDateString();

        $this->actingAs($staff)->post('/stock-in', [
            'item_id' => $item->id,
            'transaction_date' => $day1,
            'quantity' => 10,
            'supplier_name' => 'CV ATK',
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $this->actingAs($staff)->post('/stock-out', [
            'item_id' => $item->id,
            'transaction_date' => $day5,
            'quantity' => 8,
            'destination' => 'Penjualan Toko',
            'idempotency_key' => (string) Str::uuid(),
        ]);

        // On Day 3 system stock is 10. Setting physical stock to 5 (-5) would make Day 5 = -3. Rejected!
        $response = $this->from('/stock-opname')->actingAs($staff)->post('/stock-opname', [
            'item_id' => $item->id,
            'opname_date' => $day3,
            'physical_stock' => 5,
            'notes' => 'Opname tanggal mundur bermasalah',
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $response->assertRedirect('/stock-opname');
        $response->assertSessionHasErrors('quantity');
        $this->assertSame(2, $item->fresh()->current_stock);
        $this->assertSame(0, StockOpname::query()->count());
    }

    public function test_system_stock_json_endpoint_returns_balance_as_of_date(): void
    {
        $staff = User::factory()->create();
        $item = Item::query()->create([
            'code' => 'ATK-OPN-3',
            'name' => 'Tinta Spidol',
            'unit' => 'botol',
            'min_stock' => 5,
        ]);

        $d1 = now()->subDays(5)->toDateString();
        $d2 = now()->subDays(2)->toDateString();

        $this->actingAs($staff)->post('/stock-in', [
            'item_id' => $item->id,
            'transaction_date' => $d1,
            'quantity' => 12,
            'supplier_name' => 'PT Tinta',
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $this->actingAs($staff)->post('/stock-out', [
            'item_id' => $item->id,
            'transaction_date' => $d2,
            'quantity' => 4,
            'destination' => 'Penjualan',
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $this->actingAs($staff)
            ->getJson("/stock-opname/system-stock?item_id={$item->id}&date={$d1}")
            ->assertOk()
            ->assertJson(['system_stock' => 12, 'unit' => 'botol']);

        $this->actingAs($staff)
            ->getJson("/stock-opname/system-stock?item_id={$item->id}&date={$d2}")
            ->assertOk()
            ->assertJson(['system_stock' => 8, 'unit' => 'botol']);
    }
}
