<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Item;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class BackdateValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_backdated_stock_out_that_causes_future_negative_balance_is_rejected(): void
    {
        $staff = User::factory()->create();
        $item = Item::query()->create([
            'code' => 'ATK-BD-1',
            'name' => 'Buku Tulis 38',
            'unit' => 'pack',
            'min_stock' => 5,
        ]);

        $day1 = now()->subDays(10)->toDateString();
        $day3 = now()->subDays(8)->toDateString();
        $day5 = now()->subDays(6)->toDateString();

        // Day 1: IN 10 (balance = 10)
        $this->actingAs($staff)->post('/stock-in', [
            'item_id' => $item->id,
            'transaction_date' => $day1,
            'quantity' => 10,
            'supplier_name' => 'PT Sinar Dunia',
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();

        // Day 5: OUT 8 (balance = 2)
        $this->actingAs($staff)->post('/stock-out', [
            'item_id' => $item->id,
            'transaction_date' => $day5,
            'quantity' => 8,
            'destination' => 'Koperasi Sekolah',
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();

        // Backdated Day 3: OUT 5 -> Day 3 balance would be 5, but Day 5 would become -3! Must be REJECTED.
        $response = $this->from('/stock-out')->actingAs($staff)->post('/stock-out', [
            'item_id' => $item->id,
            'transaction_date' => $day3,
            'quantity' => 5,
            'destination' => 'Penjualan Telat Catat',
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $response->assertRedirect('/stock-out');
        $response->assertSessionHasErrors('quantity');
        $this->assertSame(2, $item->fresh()->current_stock);
        $this->assertSame(2, StockTransaction::query()->where('item_id', $item->id)->count());

        // Backdated Day 3: OUT 2 -> Day 3 balance = 8, Day 5 balance = 0. Must SUCCEED.
        $this->actingAs($staff)->post('/stock-out', [
            'item_id' => $item->id,
            'transaction_date' => $day3,
            'quantity' => 2,
            'destination' => 'Penjualan Telat Catat',
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect('/stock-out');

        $this->assertSame(0, $item->fresh()->current_stock);
        $this->assertSame(3, StockTransaction::query()->where('item_id', $item->id)->count());
    }

    public function test_backdated_stock_out_before_first_stock_in_is_rejected(): void
    {
        $staff = User::factory()->create();
        $item = Item::query()->create([
            'code' => 'ATK-BD-2',
            'name' => 'Stapler HD-10',
            'unit' => 'pcs',
            'min_stock' => 5,
        ]);

        $day5 = now()->subDays(5)->toDateString();
        $day2 = now()->subDays(8)->toDateString();

        $this->actingAs($staff)->post('/stock-in', [
            'item_id' => $item->id,
            'transaction_date' => $day5,
            'quantity' => 10,
            'supplier_name' => 'CV Sumber ATK',
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $response = $this->from('/stock-out')->actingAs($staff)->post('/stock-out', [
            'item_id' => $item->id,
            'transaction_date' => $day2,
            'quantity' => 1,
            'destination' => 'Penjualan Sebelum Ada Stok',
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $response->assertRedirect('/stock-out');
        $response->assertSessionHasErrors('quantity');
        $this->assertSame(10, $item->fresh()->current_stock);
    }
}
